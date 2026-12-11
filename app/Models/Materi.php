<?php

namespace App\Models;

use App\Enums\JenisKonten;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Materi extends Model
{
    use HasFactory;

    protected $table = 'materi';
    protected $primaryKey = 'id_materi';

    protected $fillable = [
        'id_kelas',
        'judul_materi',
        'jenis_konten',
        'tautan_file',
        'isi_teks',
        'nomor_urutan',
    ];

    protected function casts(): array
    {
        return [
            'jenis_konten' => JenisKonten::class,
            'nomor_urutan' => 'integer',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }
}
