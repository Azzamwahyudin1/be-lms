<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'nama_lengkap' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'nomor_induk' => ['sometimes', 'nullable', 'string', 'max:50'],
            'bidang_keahlian' => ['sometimes', 'nullable', 'string', 'max:150'],
            'current_password' => [
                'required_with:password',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! Hash::check((string) $value, $this->user()->password_hash)) {
                        $fail('Password saat ini tidak sesuai.');
                    }
                },
            ],
            'password' => ['sometimes', 'nullable', 'string', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required_with' => 'Password saat ini wajib diisi untuk mengganti password baru.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
        ];
    }
}
