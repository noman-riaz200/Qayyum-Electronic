<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Guarantor;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        $customers = Customer::query()
            ->withSum([
                'sales as outstanding_balance' => fn ($query) => $query->whereIn('status', ['active', 'defaulted']),
            ], 'remaining_amount')
            ->orderBy('khata_number')
            ->paginate(20);

        return view('customers.index', compact('customers'));
    }

    public function create(): View
    {
        return view('customers.create', [
            'suggestedKhata' => Customer::nextKhataNumber(),
        ]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $existing = $this->findExistingCustomer($request->validated('cnic'), $request->validated('phone'));
        if ($existing) {
            return back()
                ->withInput()
                ->with('error', 'This customer already exists. A new account was not created.')
                ->with('duplicate_customer_id', $existing->id);
        }

        $customer = DB::transaction(function () use ($request) {
            $data = $request->validated();

            $customer = Customer::query()->create([
                'khata_number' => $data['khata_number'],
                'name' => $data['name'],
                'father_name' => $data['father_name'] ?? null,
                'cnic' => $data['cnic'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'occupation' => $data['occupation'] ?? null,
                'shop_or_work_address' => $data['shop_or_work_address'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $guarantor = Guarantor::query()->create([
                'customer_id' => $customer->id,
                'name' => $data['guarantor_name'],
                'father_name' => $data['guarantor_father_name'] ?? null,
                'cnic' => $data['guarantor_cnic'] ?? null,
                'phone' => $data['guarantor_phone'],
                'address' => $data['guarantor_address'] ?? null,
                'occupation' => $data['guarantor_occupation'] ?? null,
                'work_address' => $data['guarantor_work_address'] ?? null,
            ]);

            $customer->guarantors()->attach($guarantor->id);

            return $customer;
        });

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'The customer and guarantor were saved.');
    }

    public function show(Customer $customer): View
    {
        $customer->load([
            'guarantors',
            'sales' => fn ($query) => $query
                ->with(['installmentSchedules', 'purchaseReturn'])
                ->orderByDesc('sale_date')
                ->orderByDesc('id'),
            'payments' => fn ($query) => $query->with('sale')->orderByDesc('payment_date')->orderByDesc('id'),
        ]);

        $customer->sales->each(function ($sale) {
            $sale->installmentSchedules->each->setRelation('sale', $sale);
        });

        $schedules = $customer->sales->flatMap->installmentSchedules;
        $openSchedules = $schedules->filter(fn ($row) => ! $row->isFullyPaid())->sortBy('due_date');
        $nextDue = $openSchedules->first();
        $overdue = $openSchedules->filter(fn ($row) => $row->due_date->lt(now()->startOfDay()));

        $summary = [
            'products' => $customer->sales->count(),
            'active' => $customer->sales->where('status', 'active')->count(),
            'total_amount' => (int) $customer->sales->sum('total_amount'),
            'total_paid' => (int) $customer->sales->sum(fn ($sale) => $sale->paidAmount()),
            'outstanding' => $customer->totalOutstandingBalance(),
            'next_due_date' => $nextDue?->due_date,
            'next_due_amount' => $nextDue?->remainingDue() ?? 0,
        ];

        return view('customers.show', compact('customer', 'summary', 'overdue'));
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $existing = $this->findExistingCustomer(
            $request->validated('cnic'),
            $request->validated('phone'),
            $customer->id
        );

        if ($existing) {
            return back()
                ->withInput()
                ->with('error', 'This CNIC or phone number belongs to another customer.')
                ->with('duplicate_customer_id', $existing->id);
        }

        $customer->update($request->validated());
        app(ActivityLogger::class)->record(
            ActivityLog::CUSTOMER_EDITED,
            'Customer updated: '.$customer->name.' — khata '.$customer->khata_number,
            $customer
        );

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'The customer details were updated.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        if ($customer->hasOutstandingBalance()) {
            return back()->with('error', 'A customer with an outstanding balance cannot be deleted.');
        }

        $name = $customer->name;
        $khata = $customer->khata_number;
        $customer->delete();
        app(ActivityLogger::class)->record(
            ActivityLog::CUSTOMER_DELETED,
            'Customer deleted: '.$name.' — khata '.$khata,
            $customer
        );

        return redirect()
            ->route('customers.index')
            ->with('success', 'The customer account was deleted. The old record is kept.');
    }

    private function findExistingCustomer(string $cnic, string $phone, ?int $ignoreId = null): ?Customer
    {
        return Customer::query()
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->where(function ($query) use ($cnic, $phone) {
                $query->where('cnic', $cnic)->orWhere('phone', $phone);
            })
            ->first();
    }
}
