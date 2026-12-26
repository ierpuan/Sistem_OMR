<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_jawaban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hasil_id')->constrained('hasil')->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor_soal');
            $table->char('jawaban_siswa', 1)->nullable();   // NULL jika kosong atau ganda
            $table->char('jawaban_kunci', 1);               // salinan kunci saat dikoreksi
            $table->enum('status', ['benar', 'salah', 'kosong', 'ganda']);
            $table->decimal('skor', 8, 4)->default(0);      // poin yang didapat pada soal ini (0 jika tidak benar)
            $table->timestamps();

            $table->unique(['hasil_id', 'nomor_soal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_jawaban');
    }
};
