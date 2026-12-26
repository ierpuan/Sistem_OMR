<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // guru yang mengunggah/mengoreksi
            $table->string('file_lembar')->nullable();      // path file LJK pada disk "public"
            $table->unsignedSmallInteger('jumlah_benar')->default(0);
            $table->unsignedSmallInteger('jumlah_salah')->default(0);
            $table->unsignedSmallInteger('jumlah_kosong')->default(0);
            $table->unsignedSmallInteger('jumlah_ganda')->default(0);
            $table->decimal('nilai', 7, 2)->default(0);           // total poin yang diperoleh (berbobot)
            $table->decimal('nilai_maksimal', 7, 2)->default(0);  // total poin maksimal saat dikoreksi (snapshot)
            $table->enum('status', ['diproses', 'selesai', 'gagal'])->default('diproses');
            $table->text('catatan')->nullable();
            $table->timestamp('dikoreksi_pada')->nullable();
            $table->timestamps();

            // satu siswa hanya punya satu hasil per ujian (unggah ulang = timpa)
            $table->unique(['ujian_id', 'siswa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil');
    }
};
