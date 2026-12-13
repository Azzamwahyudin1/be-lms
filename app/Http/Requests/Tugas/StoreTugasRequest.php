<?php

namespace App\Http\Requests\Tugas;

use Illuminate\Foundation\Http\FormRequest;

class StoreTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul_tugas' => ['required', 'string', 'max:200'],
            'instruksi' => ['required', 'string'],
            'tenggat_waktu' => ['required', 'date'],
            'nilai_maksimal' => ['sometimes', 'numeric', 'min:1', 'max:1000'],
        ];
    }
}
