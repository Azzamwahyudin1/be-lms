<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id('id_kelas');
            $table->foreignId('id_pengajar')
                ->constrained('users', 'id')
                ->noActionOnDelete();
            $table->string('kode_kelas', 20)->unique();
            $table->string('nama_kelas', 150);
            $table->text('deskripsi')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('id_pengajar');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
