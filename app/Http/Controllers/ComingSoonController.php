<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComingSoonController extends Controller
{
    public function sale(Request $request): View
    {
        $customer = $request->filled('customer_id')
            ? Customer::query()->find($request->integer('customer_id'))
            : null;

        return view('coming-soon', [
            'title' => 'New Sale',
            'customer' => $customer,
        ]);
    }

    public function payment(Request $request): View
    {
        $customer = $request->filled('customer_id')
            ? Customer::query()->find($request->integer('customer_id'))
            : null;

        return view('coming-soon', [
            'title' => 'Collect Payment',
            'customer' => $customer,
        ]);
    }
}
