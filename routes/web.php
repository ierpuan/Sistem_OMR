<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HasilController;
use App\Http\Controllers\ImporSiswaController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KoreksiController;
use App\Http\Controllers\KunciJawabanController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\UjianController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Sistem Penilaian Siswa OMR
|--------------------------------------------------------------------------
| Tahap 1 : autentikasi, dashboard, kelola pengguna (admin)
| Tahap 2 : kelas, siswa, ujian (+ kelompok soal), kunci jawaban
| Tahap 3 : unggah LJK + integrasi layanan OMR
| Tahap 4 : hasil & laporan (PDF/Excel)
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Data master: semua pengguna login boleh MELIHAT daftar; hanya admin yang mengelola.
    Route::resource('kelas', KelasController::class)->only('index')->parameters(['kelas' => 'kelas']);
    Route::resource('siswa', SiswaController::class)->only('index')->parameters(['siswa' => 'siswa']);

    // Khusus admin
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except('show');
        Route::resource('kelas', KelasController::class)->except(['index', 'show'])->parameters(['kelas' => 'kelas']);
        Route::resource('siswa', SiswaController::class)->except(['index', 'show'])->parameters(['siswa' => 'siswa']);
        Route::get('siswa/impor', [ImporSiswaController::class, 'form'])->name('siswa.impor');
        Route::post('siswa/impor', [ImporSiswaController::class, 'proses'])->name('siswa.impor.proses');
        Route::get('siswa/impor/templat', [ImporSiswaController::class, 'templat'])->name('siswa.impor.templat');
    });

    // Ujian: admin melihat semua, guru hanya miliknya (UjianPolicy)
    Route::resource('ujian', UjianController::class)->parameters(['ujian' => 'ujian']);
    Route::get('ujian/{ujian}/kunci', [KunciJawabanController::class, 'edit'])->name('ujian.kunci.edit');
    Route::put('ujian/{ujian}/kunci', [KunciJawabanController::class, 'update'])->name('ujian.kunci.update');

    // Tahap 3: cetak LJK, koreksi (satu/massal), hasil
    Route::get('ujian/{ujian}/ljk', [KoreksiController::class, 'ljk'])->name('ujian.ljk');
    Route::get('ujian/{ujian}/koreksi', [KoreksiController::class, 'index'])->name('ujian.koreksi.index');
    Route::get('ujian/{ujian}/kamera', [KoreksiController::class, 'kamera'])->name('ujian.kamera');
    Route::post('ujian/{ujian}/kamera/pindai', [KoreksiController::class, 'pindai'])->name('ujian.kamera.pindai');
    Route::post('ujian/{ujian}/kamera/simpan', [KoreksiController::class, 'pindaiSimpan'])->name('ujian.kamera.simpan');
    Route::post('ujian/{ujian}/koreksi', [KoreksiController::class, 'store'])->name('ujian.koreksi.store');
    Route::post('ujian/{ujian}/koreksi/massal', [KoreksiController::class, 'massal'])->name('ujian.koreksi.massal');
    Route::get('hasil/{hasil}', [HasilController::class, 'show'])->name('hasil.show');
    Route::get('hasil/{hasil}/gambar/{jenis}', [HasilController::class, 'gambar'])
        ->whereIn('jenis', ['asli', 'anotasi'])
        ->name('hasil.gambar');
    Route::delete('hasil/{hasil}', [HasilController::class, 'destroy'])->name('hasil.destroy');

    // Tahap 4: koreksi manual, rekap nilai, laporan PDF/Excel
    Route::get('hasil/{hasil}/manual', [HasilController::class, 'manual'])->name('hasil.manual');
    Route::put('hasil/{hasil}/manual', [HasilController::class, 'manualUpdate'])->name('hasil.manual.update');
    Route::get('hasil/{hasil}/pdf', [HasilController::class, 'pdf'])->name('hasil.pdf');
    Route::get('ujian/{ujian}/rekap', [RekapController::class, 'show'])->name('ujian.rekap');
    Route::get('ujian/{ujian}/rekap/pdf', [RekapController::class, 'pdf'])->name('ujian.rekap.pdf');
    Route::get('ujian/{ujian}/rekap/xlsx', [RekapController::class, 'xlsx'])->name('ujian.rekap.xlsx');

    // === TAHAP 5 dst. ditambahkan di bawah ini ===
});
