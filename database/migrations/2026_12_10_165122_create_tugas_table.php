<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas', function (Blueprint $table) {
            $table->id('id_tugas');
            $table->foreignId('id_kelas')
                ->constrained('kelas', 'id_kelas')
                ->noActionOnDelete();
            $table->string('judul_tugas', 200);
            $table->text('instruksi');
            $table->timestamp('tenggat_waktu')->index();
            $table->decimal('nilai_maksimal', 6, 2)->default(100.00);
            $table->softDeletes();
            $table->timestamps();

            $table->index('id_kelas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas');
    }
};
