<?php

namespace App\Http\Requests;

use App\Support\Cnic;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGuarantorRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['nullable', 'digits:13'],
            'phone' => ['required', 'regex:/^03\d{9}$/'],
            'address' => ['nullable', 'string'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'work_address' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Guarantor name is required.',
            'cnic.digits' => 'CNIC must be 13 digits.',
            'phone.required' => 'Guarantor phone is required.',
            'phone.regex' => 'Phone must be a valid Pakistani mobile number, for example 03001234567.',
        ];
    }
}
