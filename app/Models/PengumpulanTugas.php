<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengumpulanTugas extends Model
{
    use HasFactory;

    protected $table = 'pengumpulan_tugas';
    protected $primaryKey = 'id_pengumpulan';

    protected $fillable = [
        'id_tugas',
        'id_murid',
        'tautan_file',
        'waktu_kumpul',
        'is_terlambat',
        'nilai',
    ];

    protected function casts(): array
    {
        return [
            'waktu_kumpul' => 'datetime',
            'is_terlambat' => 'boolean',
            'nilai' => 'decimal:2',
        ];
    }

    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class, 'id_tugas', 'id_tugas');
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_murid', 'id');
    }
}
