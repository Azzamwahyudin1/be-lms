<?php

namespace App\Http\Requests\Materi;

use App\Enums\JenisKonten;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMateriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul_materi' => ['required', 'string', 'max:200'],
            'jenis_konten' => ['required', 'string', Rule::enum(JenisKonten::class)],
            'file' => ['required_if:jenis_konten,PDF', 'nullable', 'file', 'mimes:pdf', 'max:10240'],
            'tautan_file' => ['required_if:jenis_konten,TAUTAN', 'nullable', 'url', 'max:2048'],
            'isi_teks' => ['required_if:jenis_konten,TEKS', 'nullable', 'string'],
            'nomor_urutan' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_konten.enum' => 'Jenis konten harus bernilai PDF, TAUTAN, atau TEKS.',
            'file.required_if' => 'File PDF wajib diunggah untuk materi berjenis PDF.',
            'file.mimes' => 'File materi harus berformat PDF.',
            'file.max' => 'Ukuran file materi maksimal 10 MB.',
            'tautan_file.required_if' => 'URL tautan wajib diisi untuk materi berjenis TAUTAN.',
            'tautan_file.url' => 'Format tautan harus berupa URL yang valid (contoh: https://...).',
            'isi_teks.required_if' => 'Isi teks wajib diisi untuk materi berjenis TEKS.',
        ];
    }
}
