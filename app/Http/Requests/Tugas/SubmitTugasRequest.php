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
                'nullable',
                'file',
                'mimes:pdf,doc,docx,zip,rar,png,jpg,jpeg',
                'max:10240',
                'required_without:tautan_file',
            ],
            'tautan_file' => [
                'nullable',
                'string',
                'url',
                'max:2048',
                'required_without:file',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required_without' => 'Unggah file jawaban atau isi tautan pekerjaan.',
            'file.mimes' => 'Format file harus berupa PDF, DOC, DOCX, ZIP, RAR, PNG, JPG, atau JPEG.',
            'file.max' => 'Ukuran file pengumpulan tugas maksimal 10 MB.',
            'tautan_file.required_without' => 'Unggah file jawaban atau isi tautan pekerjaan.',
            'tautan_file.url' => 'Tautan pekerjaan harus berupa URL yang valid (contoh: https://...).',
            'tautan_file.max' => 'Tautan pekerjaan maksimal 2048 karakter.',
        ];
    }
}
