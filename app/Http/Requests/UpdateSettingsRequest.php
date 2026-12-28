<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $number = $this->input('shop_whatsapp');

        // Text that is not written like a phone number stays as typed, so validation rejects it.
        if (is_string($number) && preg_match('/^[\d\s()+\-]+$/', $number) === 1) {
            $this->merge(['shop_whatsapp' => Phone::normalize(preg_replace('/^\s*00/', '', $number))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'shop_name' => ['required', 'string', 'max:120'],
            'shop_address' => ['required', 'string', 'max:255'],
            'shop_phones' => ['required', 'string', 'max:120'],
            'shop_whatsapp' => ['nullable', 'string', 'regex:/^03\d{9}$/'],
            'receipt_prefix' => ['required', 'string', 'max:12'],
            'default_penalty_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'agreement_terms' => ['required', 'string'],
            'whatsapp_message' => ['required', 'string'],
            'shop_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'shop_name.required' => 'Shop name is required.',
            'shop_address.required' => 'Shop address is required.',
            'shop_phones.required' => 'Phone number is required.',
            'shop_whatsapp.regex' => 'WhatsApp number must be a valid Pakistani mobile number, for example 03001234567 or +923001234567.',
            'receipt_prefix.required' => 'Receipt prefix is required.',
            'default_penalty_percent.required' => 'Penalty percent is required.',
            'agreement_terms.required' => 'Agreement terms are required.',
            'whatsapp_message.required' => 'WhatsApp message is required.',
            'shop_logo.image' => 'The logo must be an image.',
            'shop_logo.mimes' => 'The logo must be jpg, png, or webp.',
            'shop_logo.max' => 'The logo cannot be larger than 2 megabytes.',
        ];
    }
}
