<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumpulan_tugas', function (Blueprint $table) {
            $table->id('id_pengumpulan');
            $table->foreignId('id_tugas')
                ->constrained('tugas', 'id_tugas')
                ->noActionOnDelete();
            $table->foreignId('id_murid')
                ->constrained('users', 'id')
                ->noActionOnDelete();
            $table->string('tautan_file', 2048);
            $table->timestamp('waktu_kumpul')->useCurrent();
            $table->boolean('is_terlambat')->default(false)->index();
            $table->decimal('nilai', 6, 2)->nullable();
            $table->timestamps();

            $table->unique(['id_tugas', 'id_murid'], 'pengumpulan_tugas_tugas_murid_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumpulan_tugas');
    }
};
