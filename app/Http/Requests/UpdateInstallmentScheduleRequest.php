<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateInstallmentScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'remaining_installment_count' => ['required', 'integer', 'min:1', 'max:120'],
            'note' => ['required', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $sale = $this->route('sale');
            $count = (int) $this->input('remaining_installment_count');

            if ($sale && $count > 0 && $count > (int) $sale->remaining_amount) {
                $validator->errors()->add(
                    'remaining_installment_count',
                    'The remaining installment count cannot exceed the remaining balance.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'remaining_installment_count.required' => 'The remaining installment count is required.',
            'remaining_installment_count.integer' => 'The remaining installment count must be a whole number.',
            'remaining_installment_count.min' => 'There must be at least 1 remaining installment.',
            'remaining_installment_count.max' => 'The remaining installment count cannot exceed 120.',
            'note.required' => 'A note explaining the schedule change is required.',
        ];
    }
}
