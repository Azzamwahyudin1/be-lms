<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Enums\StatusAkun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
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
            'role' => ['required', 'string', Rule::enum(Role::class)],
            'nomor_induk' => ['required_if:role,murid', 'nullable', 'string', 'max:50'],
            'bidang_keahlian' => ['required_if:role,pengajar', 'nullable', 'string', 'max:150'],
            'status_akun' => ['sometimes', 'string', Rule::enum(StatusAkun::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_induk.required_if' => 'Nomor induk wajib diisi untuk akun murid.',
            'bidang_keahlian.required_if' => 'Bidang keahlian wajib diisi untuk akun pengajar.',
        ];
    }
}
