<?php

namespace App\Http\Requests\Kelas;

use App\Enums\StatusBelajar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusBelajarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status_belajar' => ['required', 'string', Rule::enum(StatusBelajar::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'status_belajar.enum' => 'Status belajar harus bernilai belum_dimulai, berlangsung, atau selesai.',
        ];
    }
}
