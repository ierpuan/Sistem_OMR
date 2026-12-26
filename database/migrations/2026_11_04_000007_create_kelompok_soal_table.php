<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelompok_soal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->unsignedTinyInteger('urutan');              // 1, 2, 3, ...
            $table->string('nama', 100)->nullable();            // contoh: "Bagian A"
            $table->unsignedSmallInteger('nomor_awal');         // nomor soal pertama kelompok
            $table->unsignedSmallInteger('nomor_akhir');        // nomor soal terakhir kelompok
            $table->decimal('bobot_total', 6, 2);               // TOTAL poin kelompok (dibagi rata ke tiap soal)
            $table->timestamps();

            $table->unique(['ujian_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelompok_soal');
    }
};
