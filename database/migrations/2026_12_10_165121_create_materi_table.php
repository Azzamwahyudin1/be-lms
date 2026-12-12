<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materi', function (Blueprint $table) {
            $table->id('id_materi');
            $table->foreignId('id_kelas')
                ->constrained('kelas', 'id_kelas')
                ->noActionOnDelete();
            $table->string('judul_materi', 200);
            $table->string('jenis_konten', 20)->index(); // PDF, TAUTAN, TEKS
            $table->string('tautan_file', 2048)->nullable();
            $table->text('isi_teks')->nullable();
            $table->unsignedInteger('nomor_urutan')->default(1);
            $table->timestamps();

            $table->index(['id_kelas', 'nomor_urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materi');
    }
};
