<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kunci_jawaban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor_soal');
            $table->char('jawaban', 1);                     // huruf kapital A - E
            $table->timestamps();

            $table->unique(['ujian_id', 'nomor_soal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kunci_jawaban');
    }
};
