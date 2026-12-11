<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kelas extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kelas';
    protected $primaryKey = 'id_kelas';

    protected $fillable = [
        'id_pengajar',
        'kode_kelas',
        'nama_kelas',
        'deskripsi',
    ];

    public function pengajar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengajar', 'id');
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(PendaftaranKelas::class, 'id_kelas', 'id_kelas');
    }

    public function murid(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'pendaftaran_kelas', 'id_kelas', 'id_murid')
            ->withPivot(['id_pendaftaran', 'tanggal_gabung', 'status_belajar'])
            ->withTimestamps();
    }

    public function materi(): HasMany
    {
        return $this->hasMany(Materi::class, 'id_kelas', 'id_kelas')
            ->orderBy('nomor_urutan');
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class, 'id_kelas', 'id_kelas');
    }
}
