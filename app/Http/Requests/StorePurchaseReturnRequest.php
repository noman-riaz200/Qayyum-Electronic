<?php

namespace App\Http\Requests;

use App\Models\PurchaseReturn;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'return_date' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['required', 'string', 'max:1000'],
            'refund_status' => ['required', Rule::in([
                PurchaseReturn::REFUND_PENDING,
                PurchaseReturn::REFUND_PAID,
                PurchaseReturn::REFUND_NOT_APPLICABLE,
            ])],
        ];
    }

    public function messages(): array
    {
        return [
            'return_date.required' => 'Return date is required.',
            'return_date.before_or_equal' => 'Return date cannot be after today.',
            'reason.required' => 'Return reason is required.',
            'refund_status.required' => 'Select the refund status.',
        ];
    }
}
