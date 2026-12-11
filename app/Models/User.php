<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\StatusAkun;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nama_lengkap',
        'email',
        'password_hash',
        'role',
        'nomor_induk',
        'bidang_keahlian',
        'status_akun',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'role' => Role::class,
            'status_akun' => StatusAkun::class,
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::ADMIN;
    }

    public function isPengajar(): bool
    {
        return $this->role === Role::PENGAJAR;
    }

    public function isMurid(): bool
    {
        return $this->role === Role::MURID;
    }

    public function isAktif(): bool
    {
        return $this->status_akun === StatusAkun::AKTIF;
    }

    // Relasi Pengajar -> Kelas yang dibuat
    public function kelasDiampu(): HasMany
    {
        return $this->hasMany(Kelas::class, 'id_pengajar', 'id');
    }

    // Relasi Murid -> Data pendaftaran kelas
    public function pendaftaranKelas(): HasMany
    {
        return $this->hasMany(PendaftaranKelas::class, 'id_murid', 'id');
    }

    // Relasi Murid -> Daftar kelas yang diikuti (N:M)
    public function kelasDiikuti(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'pendaftaran_kelas', 'id_murid', 'id_kelas')
            ->withPivot(['id_pendaftaran', 'tanggal_gabung', 'status_belajar'])
            ->withTimestamps();
    }

    // Relasi Murid -> Daftar pengumpulan tugas
    public function pengumpulanTugas(): HasMany
    {
        return $this->hasMany(PengumpulanTugas::class, 'id_murid', 'id');
    }
}
