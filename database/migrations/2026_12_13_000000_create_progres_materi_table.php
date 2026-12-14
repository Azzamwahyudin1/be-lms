<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progres_materi', function (Blueprint $table) {
            $table->id('id_progres');
            $table->foreignId('id_materi')
                ->constrained('materi', 'id_materi')
                ->cascadeOnDelete();
            $table->foreignId('id_murid')
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();

            $table->unique(['id_materi', 'id_murid'], 'progres_materi_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progres_materi');
    }
};
