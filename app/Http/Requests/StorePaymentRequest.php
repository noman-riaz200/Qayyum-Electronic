<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sale_id' => ['required', 'exists:sales,id'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'amount_paid' => ['required', 'integer', 'min:1'],
            'payment_type' => ['required', Rule::in([
                Payment::TYPE_INSTALLMENT,
                Payment::TYPE_PENALTY,
                Payment::TYPE_OTHER,
            ])],
            'payment_method' => ['required', Rule::in(array_keys(Payment::methodLabels()))],
            'transaction_id' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $method = $this->input('payment_method');
            $transactionId = trim((string) $this->input('transaction_id'));

            if ($method !== Payment::METHOD_CASH
                && $method !== Payment::METHOD_OTHER
                && $transactionId === '') {
                $validator->errors()->add(
                    'transaction_id',
                    'Transaction ID / Reference Number is required for this payment method.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'sale_id.required' => 'Select a sale.',
            'payment_date.required' => 'Payment date is required.',
            'payment_date.before_or_equal' => 'Payment date cannot be after today.',
            'amount_paid.required' => 'Amount is required.',
            'amount_paid.min' => 'Amount must be greater than zero.',
            'amount_paid.integer' => 'Amount must be a whole number.',
            'payment_type.required' => 'Select a payment type.',
            'payment_method.required' => 'Select a payment method.',
            'payment_method.in' => 'Select a valid payment method.',
        ];
    }
}
