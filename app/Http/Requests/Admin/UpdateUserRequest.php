<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $userId = $user instanceof User ? $user->id : $user;

        return [
            'nama_lengkap' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => ['sometimes', 'nullable', 'string', 'confirmed', Password::defaults()],
            'role' => ['sometimes', 'required', 'string', Rule::enum(Role::class)],
            'nomor_induk' => ['sometimes', 'nullable', 'string', 'max:50'],
            'bidang_keahlian' => ['sometimes', 'nullable', 'string', 'max:150'],
            'status_akun' => ['sometimes', 'string', Rule::enum(StatusAkun::class)],
        ];
    }
}
