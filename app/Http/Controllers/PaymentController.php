<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReversePaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\InstallmentSchedule;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\PaymentService;
use App\Services\ReceiptNumberService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $payments = Payment::query()
            ->with(['customer', 'sale'])
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $total = (int) Payment::query()
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->whereNull('reversed_at')
            ->where('payment_type', '!=', Payment::TYPE_REVERSAL)
            ->sum('amount_paid');

        return view('payments.index', compact('payments', 'from', 'to', 'total'));
    }

    public function create(Request $request, PaymentService $payments, ReceiptNumberService $receipts): View
    {
        $customers = Customer::query()->orderBy('khata_number')->get();
        $customer = null;
        $sale = null;
        $activeSales = collect();

        if ($request->filled('sale_id')) {
            $sale = Sale::query()->with(['customer', 'installmentSchedules'])->find($request->integer('sale_id'));
            $customer = $sale?->customer;
        } elseif ($request->filled('customer_id')) {
            $customer = Customer::query()->find($request->integer('customer_id'));
        }

        if ($customer) {
            $activeSales = $customer->sales()
                ->whereIn('status', [Sale::STATUS_ACTIVE, Sale::STATUS_DEFAULTED])
                ->where('remaining_amount', '>', 0)
                ->orderByDesc('sale_date')
                ->get();

            if (! $sale) {
                $sale = $activeSales->first();
            }

            if ($sale) {
                $sale->load('installmentSchedules');
            }
        }

        $nextInstallment = $sale?->installmentSchedules
            ->first(fn (InstallmentSchedule $row) => ! $row->isFullyPaid());

        $overdue = $sale?->installmentSchedules
            ->filter(fn (InstallmentSchedule $row) => $row->due_date->lt(now()->startOfDay()) && ! $row->isFullyPaid())
            ?? collect();

        $defaultAmount = $nextInstallment?->remainingDue() ?: ($sale?->remaining_amount ?? 0);

        return view('payments.create', [
            'customers' => $customers,
            'customer' => $customer,
            'sale' => $sale,
            'activeSales' => $activeSales,
            'nextInstallment' => $nextInstallment,
            'overdue' => $overdue,
            'defaultAmount' => $defaultAmount,
            'suggestedPenalty' => $sale ? $payments->suggestedPenalty($sale) : 0,
            'nextReceipt' => $receipts->peek(),
            'paymentMethods' => Payment::methodLabels(),
        ]);
    }

    public function store(StorePaymentRequest $request, PaymentService $payments, ActivityLogger $activity): RedirectResponse
    {
        $payment = $payments->take($request->validated());
        $activity->record(
            ActivityLog::PAYMENT_TAKEN,
            'Payment received: '.$payment->receipt_number.' — Rs. '.$payment->amount_paid,
            $payment
        );

        return redirect()
            ->route('payments.receipt', $payment)
            ->with('success', 'The payment was saved.');
    }

    public function receipt(Payment $payment): View
    {
        return view('payments.receipt', $this->receiptData($payment));
    }

    public function receiptPdf(Payment $payment): Response
    {
        $pdf = Pdf::loadView('payments.receipt-pdf', $this->receiptData($payment))
            ->setPaper([0, 0, 226.77, 600], 'portrait');

        return $pdf->download('receipt-'.$payment->receipt_number.'.pdf');
    }

    public function saleHistory(Sale $sale): View
    {
        $sale->load(['customer', 'payments' => fn ($query) => $query->orderByDesc('payment_date')->orderByDesc('id')]);

        return view('payments.sale-history', compact('sale'));
    }

    public function reverse(ReversePaymentRequest $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $payments->reverse($payment, $request->validated('reason'));
        app(ActivityLogger::class)->record(
            ActivityLog::PAYMENT_REVERSED,
            'Payment reversed: '.$payment->receipt_number,
            $payment
        );

        return redirect()
            ->route('sales.payments', $payment->sale_id)
            ->with('success', 'The payment was reversed. The balance and schedule were corrected.');
    }

    /**
     * @return array<string, mixed>
     */
    private function receiptData(Payment $payment): array
    {
        $payment->load([
            'customer' => fn ($query) => $query->withTrashed(),
            'sale.installmentSchedules',
        ]);
        $next = $payment->sale->installmentSchedules->first(fn (InstallmentSchedule $row) => ! $row->isFullyPaid());

        return [
            'payment' => $payment,
            'shopName' => Setting::getValue('shop_name', 'Al Qayyum Electronics'),
            'shopWhatsapp' => Setting::getValue('shop_whatsapp', ''),
            'nextInstallment' => $next,
            'fontPath' => public_path('fonts/NotoNastaliqUrdu.ttf'),
        ];
    }
}
