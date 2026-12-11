<?php

namespace App\Http\Requests\Kelas;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_kelas' => ['sometimes', 'required', 'string', 'max:150'],
            'deskripsi' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
