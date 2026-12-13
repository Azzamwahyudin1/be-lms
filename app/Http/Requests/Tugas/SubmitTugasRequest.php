<?php

namespace App\Http\Requests\Tugas;

use Illuminate\Foundation\Http\FormRequest;

class SubmitTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:pdf,doc,docx,zip,rar,png,jpg,jpeg',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'File jawaban tugas wajib diunggah.',
            'file.mimes' => 'Format file harus berupa PDF, DOC, DOCX, ZIP, RAR, PNG, JPG, atau JPEG.',
            'file.max' => 'Ukuran file pengumpulan tugas maksimal 10 MB.',
        ];
    }
}
