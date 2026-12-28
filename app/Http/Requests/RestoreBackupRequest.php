<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RestoreBackupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'backup_file' => ['required', 'file', 'extensions:sql', 'max:51200'],
            'confirm_first' => ['accepted'],
            'confirm_second' => ['accepted'],
            'password' => ['required', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'backup_file.required' => 'Select a backup file.',
            'backup_file.extensions' => 'Only a .sql backup file is accepted.',
            'backup_file.max' => 'The backup file is too large.',
            'confirm_first.accepted' => 'The first confirmation is required.',
            'confirm_second.accepted' => 'The second confirmation is required.',
            'password.required' => 'Login password is required.',
            'password.current_password' => 'Login password is incorrect.',
        ];
    }
}
