<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgresMateri extends Model
{
    use HasFactory;

    protected $table = 'progres_materi';
    protected $primaryKey = 'id_progres';

    protected $fillable = [
        'id_materi',
        'id_murid',
        'selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'selesai_pada' => 'datetime',
        ];
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class, 'id_materi', 'id_materi');
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_murid', 'id');
    }
}
