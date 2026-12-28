<?php

namespace App\Http\Requests;

use App\Support\Cnic;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'new_guarantor_cnic' => Cnic::normalize($this->input('new_guarantor_cnic')),
            'new_guarantor_phone' => Phone::normalize($this->input('new_guarantor_phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'guarantor_id' => ['nullable'],
            'sale_date' => ['required', 'date'],
            'item_name' => ['required', 'string', 'max:255'],
            'engine_chassis_number' => ['nullable', 'string', 'max:255'],
            'total_amount' => ['required', 'integer', 'min:1'],
            'advance_amount' => ['required', 'integer', 'min:0', 'lte:total_amount'],
            'number_of_installments' => ['required', 'integer', 'min:1'],
            'installment_amount' => ['required', 'integer', 'min:0'],
            'first_due_date' => ['required', 'date', 'after_or_equal:sale_date'],
            'late_penalty_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
            'new_guarantor_name' => ['required_if:guarantor_id,new', 'nullable', 'string', 'max:255'],
            'new_guarantor_father_name' => ['nullable', 'string', 'max:255'],
            'new_guarantor_cnic' => ['nullable', 'digits:13'],
            'new_guarantor_phone' => ['required_if:guarantor_id,new', 'nullable', 'regex:/^03\d{9}$/'],
            'new_guarantor_address' => ['nullable', 'string'],
            'new_guarantor_occupation' => ['nullable', 'string', 'max:255'],
            'new_guarantor_work_address' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $guarantorId = $this->input('guarantor_id');
            if ($guarantorId && $guarantorId !== 'new') {
                $belongs = Rule::exists('customer_guarantor', 'guarantor_id')
                    ->where('customer_id', $this->input('customer_id'));
                $check = validator(['guarantor_id' => $guarantorId], ['guarantor_id' => [$belongs]]);
                if ($check->fails()) {
                    $validator->errors()->add('guarantor_id', 'This guarantor is not linked to this customer.');
                }
            }

            $remaining = (int) $this->input('total_amount') - (int) $this->input('advance_amount');
            $count = (int) $this->input('number_of_installments');
            $installment = (int) $this->input('installment_amount');

            if ($remaining > 0 && $count > 0 && $installment > 0) {
                $last = $remaining - ($installment * ($count - 1));
                if ($last < 1) {
                    $validator->errors()->add('installment_amount', 'The installment amount is too high and would leave no last installment.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Select a customer.',
            'item_name.required' => 'Item name is required.',
            'total_amount.required' => 'Total amount is required.',
            'total_amount.integer' => 'All amounts must be whole numbers.',
            'advance_amount.lte' => 'Advance cannot be more than the total amount.',
            'advance_amount.integer' => 'All amounts must be whole numbers.',
            'number_of_installments.min' => 'There must be at least 1 installment.',
            'installment_amount.integer' => 'All amounts must be whole numbers.',
            'first_due_date.after_or_equal' => 'The first installment date cannot be before the sale date.',
            'new_guarantor_name.required_if' => 'New guarantor name is required.',
            'new_guarantor_phone.required_if' => 'New guarantor phone is required.',
            'new_guarantor_phone.regex' => 'Guarantor phone must be a valid Pakistani mobile number.',
        ];
    }
}
