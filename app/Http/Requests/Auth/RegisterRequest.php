<?php

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'role' => ['required', 'string', Rule::in([Role::PENGAJAR->value, Role::MURID->value])],
            'nomor_induk' => ['required_if:role,murid', 'nullable', 'string', 'max:50'],
            'bidang_keahlian' => ['required_if:role,pengajar', 'nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.in' => 'Role hanya boleh diisi pengajar atau murid.',
            'nomor_induk.required_if' => 'Nomor induk wajib diisi untuk pendaftaran murid.',
            'bidang_keahlian.required_if' => 'Bidang keahlian wajib diisi untuk pendaftaran pengajar.',
        ];
    }
}
