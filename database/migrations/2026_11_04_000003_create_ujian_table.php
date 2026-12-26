<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // guru pembuat
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->string('nama_ujian', 150);
            $table->string('mata_pelajaran', 100);
            $table->date('tanggal_ujian');
            $table->unsignedSmallInteger('jumlah_soal');
            $table->unsignedTinyInteger('jumlah_pilihan')->default(4); // 2 - 5 (A - E)
            $table->decimal('kkm', 6, 2)->nullable();                  // opsional, satuan sama dengan total poin
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian');
    }
};
