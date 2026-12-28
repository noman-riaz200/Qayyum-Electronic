<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\UpdateSaleRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\DashboardService;
use App\Services\SaleService;
use App\Support\Format;
use App\Support\Phone;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function create(Request $request): View
    {
        $customers = Customer::query()
            ->with('guarantors')
            ->orderBy('khata_number')
            ->get();

        $selectedCustomer = $request->filled('customer_id')
            ? $customers->firstWhere('id', $request->integer('customer_id'))
            : null;

        $customerOptions = $customers->map(fn (Customer $customer) => [
            'id' => $customer->id,
            'guarantors' => $customer->guarantors->map(fn ($guarantor) => [
                'id' => $guarantor->id,
                'name' => $guarantor->name,
                'phone' => $guarantor->phone,
                'cnic' => Format::cnic($guarantor->cnic),
            ])->values(),
        ])->values();

        return view('sales.create', [
            'customers' => $customers,
            'customerOptions' => $customerOptions,
            'selectedCustomer' => $selectedCustomer,
            'defaultPenalty' => (int) Setting::getValue('default_penalty_percent', 20),
        ]);
    }

    public function store(StoreSaleRequest $request, SaleService $sales, ActivityLogger $activity): RedirectResponse
    {
        $sale = $sales->create($request->validated());
        $sale->load('customer');
        $activity->record(
            ActivityLog::SALE_CREATED,
            'Sale created: '.$sale->item_name.' — khata '.$sale->customer?->khata_number,
            $sale
        );

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'The sale was saved and the installment schedule was created.');
    }

    public function show(Sale $sale, DashboardService $dashboard): View
    {
        $sale->load([
            'customer',
            'guarantor',
            'installmentSchedules',
            'payments',
            'installmentScheduleChanges.user',
        ]);

        return view('sales.show', [
            'sale' => $sale,
            'canMarkDefaulted' => $dashboard->canMarkDefaulted($sale),
        ]);
    }

    public function markDefaulted(Sale $sale, DashboardService $dashboard): RedirectResponse
    {
        if (! $dashboard->canMarkDefaulted($sale)) {
            return back()->with('error', 'This sale cannot be marked defaulted yet.');
        }

        $sale->update(['status' => Sale::STATUS_DEFAULTED]);

        return back()->with('success', 'The sale was marked defaulted.');
    }

    public function edit(Sale $sale): View
    {
        $sale->load(['customer.guarantors', 'guarantor']);

        return view('sales.edit', compact('sale'));
    }

    public function update(UpdateSaleRequest $request, Sale $sale): RedirectResponse
    {
        $sale->update($request->validated());

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'The sale details were updated.');
    }

    public function agreement(Sale $sale): View
    {
        return view('sales.agreement', $this->printData($sale));
    }

    public function agreementPdf(Sale $sale): Response
    {
        $pdf = Pdf::loadView('sales.agreement-pdf', $this->printData($sale))
            ->setPaper('a4', 'portrait');

        return $pdf->download('agreement-'.$sale->id.'.pdf');
    }

    public function card(Sale $sale): View
    {
        $sale->load([
            'customer' => fn ($query) => $query->withTrashed(),
            'installmentSchedules',
            'payments',
        ]);

        return view('sales.card', [
            'sale' => $sale,
            'advancePayments' => $sale->receivedAdvancePayments(),
            'paymentAllocations' => $sale->paymentAllocationsByInstallment(),
            'installmentTotals' => $sale->installmentCardTotals(),
            'shopName' => Setting::getValue('shop_name', 'Al Qayyum Electronics'),
            'shopPhones' => Setting::getValue('shop_phones', ''),
            'shopWhatsapp' => Setting::getValue('shop_whatsapp', ''),
            'shopWhatsappUrl' => $this->whatsappUrl(Setting::getValue('shop_whatsapp', '')),
        ]);
    }

    public function cardPdf(Sale $sale): Response
    {
        $sale->load([
            'customer' => fn ($query) => $query->withTrashed(),
            'installmentSchedules',
            'payments',
        ]);

        $pdf = Pdf::loadView('sales.card-pdf', [
            'sale' => $sale,
            'advancePayments' => $sale->receivedAdvancePayments(),
            'paymentAllocations' => $sale->paymentAllocationsByInstallment(),
            'installmentTotals' => $sale->installmentCardTotals(),
            'shopName' => Setting::getValue('shop_name', 'Al Qayyum Electronics'),
            'shopPhones' => Setting::getValue('shop_phones', ''),
            'shopWhatsapp' => Setting::getValue('shop_whatsapp', ''),
            'shopWhatsappUrl' => $this->whatsappUrl(Setting::getValue('shop_whatsapp', '')),
            'fontPath' => public_path('fonts/NotoNastaliqUrdu.ttf'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('installment-card-'.$sale->id.'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private function printData(Sale $sale): array
    {
        $sale->load(['customer', 'guarantor']);

        return [
            'sale' => $sale,
            'shopName' => Setting::getValue('shop_name', 'Al Qayyum Electronics'),
            'shopAddress' => Setting::getValue('shop_address', 'Multan'),
            'shopPhones' => Setting::getValue('shop_phones', ''),
            'terms' => Setting::getValue('agreement_terms', ''),
            'fontPath' => public_path('fonts/NotoNastaliqUrdu.ttf'),
        ];
    }

    private function whatsappUrl(mixed $number): ?string
    {
        $international = Phone::international(is_string($number) ? $number : null);

        return $international ? 'https://wa.me/'.$international : null;
    }
}
