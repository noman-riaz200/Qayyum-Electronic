<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guarantor_id' => ['nullable', 'exists:guarantors,id'],
            'item_name' => ['required', 'string', 'max:255'],
            'engine_chassis_number' => ['nullable', 'string', 'max:255'],
            'late_penalty_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $guarantorId = $this->input('guarantor_id');
            $sale = $this->route('sale');
            if ($guarantorId && $sale) {
                $belongs = Rule::exists('customer_guarantor', 'guarantor_id')
                    ->where('customer_id', $sale->customer_id);
                $check = validator(['guarantor_id' => $guarantorId], ['guarantor_id' => [$belongs]]);
                if ($check->fails()) {
                    $validator->errors()->add('guarantor_id', 'This guarantor is not linked to this customer.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'item_name.required' => 'Item name is required.',
        ];
    }
}
