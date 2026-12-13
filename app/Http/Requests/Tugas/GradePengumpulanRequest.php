<?php

namespace App\Http\Requests\Tugas;

use Illuminate\Foundation\Http\FormRequest;

class GradePengumpulanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $nilaiMaksimal = $this->route('pengumpulan')?->tugas?->nilai_maksimal ?? 100;

        return [
            'nilai' => ['required', 'numeric', 'min:0', 'max:'.$nilaiMaksimal],
        ];
    }

    public function messages(): array
    {
        $nilaiMaksimal = $this->route('pengumpulan')?->tugas?->nilai_maksimal ?? 100;

        return [
            'nilai.max' => "Nilai tidak boleh melebihi nilai maksimal tugas ({$nilaiMaksimal}).",
        ];
    }
}
