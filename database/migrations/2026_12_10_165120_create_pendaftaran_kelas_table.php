<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftaran_kelas', function (Blueprint $table) {
            $table->id('id_pendaftaran');
            $table->foreignId('id_murid')
                ->constrained('users', 'id')
                ->noActionOnDelete();
            $table->foreignId('id_kelas')
                ->constrained('kelas', 'id_kelas')
                ->noActionOnDelete();
            $table->timestamp('tanggal_gabung')->useCurrent();
            $table->string('status_belajar', 20)->default('belum_dimulai')->index(); // belum_dimulai, berlangsung, selesai
            $table->timestamps();

            $table->unique(['id_murid', 'id_kelas'], 'pendaftaran_kelas_murid_kelas_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_kelas');
    }
};
