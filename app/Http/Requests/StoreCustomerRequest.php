<?php

namespace App\Http\Requests;

use App\Support\Cnic;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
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
            'guarantor_cnic' => Cnic::normalize($this->input('guarantor_cnic')),
            'guarantor_phone' => Phone::normalize($this->input('guarantor_phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            'khata_number' => ['required', 'string', 'max:50', Rule::unique('customers', 'khata_number')],
            'name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['required', 'digits:13'],
            'phone' => ['required', 'regex:/^03\d{9}$/'],
            'address' => ['nullable', 'string'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'shop_or_work_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'guarantor_name' => ['required', 'string', 'max:255'],
            'guarantor_father_name' => ['nullable', 'string', 'max:255'],
            'guarantor_cnic' => ['nullable', 'digits:13'],
            'guarantor_phone' => ['required', 'regex:/^03\d{9}$/'],
            'guarantor_address' => ['nullable', 'string'],
            'guarantor_occupation' => ['nullable', 'string', 'max:255'],
            'guarantor_work_address' => ['nullable', 'string', 'max:255'],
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
            'guarantor_name.required' => 'Guarantor name is required.',
            'guarantor_cnic.digits' => 'Guarantor CNIC must be 13 digits.',
            'guarantor_phone.required' => 'Guarantor phone is required.',
            'guarantor_phone.regex' => 'Guarantor phone must be a valid Pakistani mobile number, for example 03001234567.',
        ];
    }
}
