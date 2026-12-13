<?php

namespace App\Http\Requests\Tugas;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul_tugas' => ['sometimes', 'required', 'string', 'max:200'],
            'instruksi' => ['sometimes', 'required', 'string'],
            'tenggat_waktu' => ['sometimes', 'required', 'date'],
            'nilai_maksimal' => ['sometimes', 'numeric', 'min:1', 'max:1000'],
        ];
    }
}
