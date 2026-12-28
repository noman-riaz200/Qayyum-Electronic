<?php

namespace App\Http\Requests;

use App\Models\PurchaseReturn;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRefundStatusRequest extends FormRequest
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
            'refund_status' => ['required', Rule::in([
                PurchaseReturn::REFUND_PENDING,
                PurchaseReturn::REFUND_PAID,
            ])],
        ];
    }

    public function messages(): array
    {
        return [
            'refund_status.required' => 'Select the refund status.',
            'refund_status.in' => 'Select Refund Pending or Refund Paid.',
        ];
    }
}
