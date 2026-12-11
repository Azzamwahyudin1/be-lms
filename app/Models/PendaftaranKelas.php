<?php

namespace App\Models;

use App\Enums\StatusBelajar;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendaftaranKelas extends Model
{
    use HasFactory;

    protected $table = 'pendaftaran_kelas';
    protected $primaryKey = 'id_pendaftaran';

    protected $fillable = [
        'id_murid',
        'id_kelas',
        'tanggal_gabung',
        'status_belajar',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_gabung' => 'datetime',
            'status_belajar' => StatusBelajar::class,
        ];
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_murid', 'id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }
}
