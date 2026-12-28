<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGuarantorRequest;
use App\Http\Requests\UpdateGuarantorRequest;
use App\Models\Customer;
use App\Models\Guarantor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GuarantorController extends Controller
{
    public function create(Customer $customer): View
    {
        return view('guarantors.create', compact('customer'));
    }

    public function store(StoreGuarantorRequest $request, Customer $customer): RedirectResponse
    {
        $guarantor = Guarantor::query()->create([
            'customer_id' => $customer->id,
            ...$request->validated(),
        ]);

        $customer->guarantors()->syncWithoutDetaching([$guarantor->id]);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'The new guarantor was saved.');
    }

    public function edit(Guarantor $guarantor): View
    {
        $guarantor->load('customers');

        return view('guarantors.edit', compact('guarantor'));
    }

    public function update(UpdateGuarantorRequest $request, Guarantor $guarantor): RedirectResponse
    {
        $guarantor->update($request->validated());

        $customer = $guarantor->customers()->first() ?? $guarantor->customer;

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'The guarantor details were updated.');
    }
}
