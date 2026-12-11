<?php

namespace App\Http\Requests\Kelas;

use App\Enums\Role;
use App\Enums\StatusAkun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'nama_kelas' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
        ];

        // Admin boleh menunjuk pengajar tertentu saat membuat kelas
        if ($this->user()?->isAdmin()) {
            $rules['id_pengajar'] = [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', Role::PENGAJAR->value)
                    ->where('status_akun', StatusAkun::AKTIF->value),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'id_pengajar.required' => 'Admin wajib memilih pengajar pengampu kelas.',
            'id_pengajar.exists' => 'Pengajar tidak ditemukan atau status akunnya tidak aktif.',
        ];
    }
}
