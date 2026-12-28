<?php

namespace App\Http\Requests;

use App\Support\Cnic;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cnic' => Cnic::normalize($this->input('cnic')),
            'phone' => Phone::normalize($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        $customerId = $this->route('customer')?->id;

        return [
            'khata_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('customers', 'khata_number')->ignore($customerId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['required', 'digits:13'],
            'phone' => ['required', 'regex:/^03\d{9}$/'],
            'address' => ['nullable', 'string'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'shop_or_work_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'khata_number.required' => 'Khata number is required.',
            'khata_number.unique' => 'This khata number already exists.',
            'name.required' => 'Customer name is required.',
            'cnic.required' => 'CNIC is required.',
            'cnic.digits' => 'CNIC must be 13 digits.',
            'phone.required' => 'Phone number is required.',
            'phone.regex' => 'Phone must be a valid Pakistani mobile number, for example 03001234567.',
        ];
    }
}
