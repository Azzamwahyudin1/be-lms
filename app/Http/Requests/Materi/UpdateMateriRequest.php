<?php

namespace App\Http\Requests\Materi;

use App\Enums\JenisKonten;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMateriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul_materi' => ['sometimes', 'required', 'string', 'max:200'],
            'jenis_konten' => ['sometimes', 'required', 'string', Rule::enum(JenisKonten::class)],
            'file' => ['sometimes', 'nullable', 'file', 'mimes:pdf', 'max:10240'],
            'tautan_file' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'isi_teks' => ['sometimes', 'nullable', 'string'],
            'nomor_urutan' => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $materi = $this->route('materi');
            if (! $materi) {
                return;
            }

            $targetJenis = $this->input('jenis_konten', $materi->jenis_konten->value);

            if ($targetJenis === JenisKonten::PDF->value) {
                $punyaFileLama = $materi->jenis_konten === JenisKonten::PDF && ! empty($materi->tautan_file);
                if (! $this->hasFile('file') && ! $punyaFileLama) {
                    $validator->errors()->add('file', 'File PDF wajib diunggah saat mengubah jenis konten menjadi PDF.');
                }
            }

            if ($targetJenis === JenisKonten::TAUTAN->value) {
                $tautanBaru = $this->input('tautan_file');
                $punyaTautanLama = $materi->jenis_konten === JenisKonten::TAUTAN && ! empty($materi->tautan_file);
                if (empty($tautanBaru) && ! $punyaTautanLama) {
                    $validator->errors()->add('tautan_file', 'URL tautan wajib diisi untuk jenis konten TAUTAN.');
                }
            }

            if ($targetJenis === JenisKonten::TEKS->value) {
                $teksBaru = $this->input('isi_teks');
                $punyaTeksLama = $materi->jenis_konten === JenisKonten::TEKS && ! empty($materi->isi_teks);
                if (empty($teksBaru) && ! $punyaTeksLama) {
                    $validator->errors()->add('isi_teks', 'Isi teks wajib diisi untuk jenis konten TEKS.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'File materi harus berformat PDF.',
            'file.max' => 'Ukuran file materi maksimal 10 MB.',
        ];
    }
}
