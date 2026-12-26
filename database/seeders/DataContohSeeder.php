<?php

namespace Database\Seeders;

use App\Models\KelompokSoal;
use App\Models\Kelas;
use App\Models\KunciJawaban;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk uji coba (opsional):
 *   php artisan db:seed --class=DataContohSeeder
 * Membutuhkan DatabaseSeeder sudah dijalankan (akun guru@sekolah.test).
 */
class DataContohSeeder extends Seeder
{
    public function run(): void
    {
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();

        $kelas = Kelas::firstOrCreate(
            ['nama_kelas' => '6A', 'tahun_ajaran' => '2026/2027'],
            ['tingkat' => 6, 'wali_kelas_id' => $guru->id]
        );

        $daftarSiswa = [
            ['2026001', 'Ahmad Fauzi', Siswa::JK_LAKI],
            ['2026002', 'Binar Kusuma', Siswa::JK_PEREMPUAN],
            ['2026003', 'Citra Lestari', Siswa::JK_PEREMPUAN],
            ['2026004', 'Dimas Pratama', Siswa::JK_LAKI],
            ['2026005', 'Eka Wulandari', Siswa::JK_PEREMPUAN],
        ];

        foreach ($daftarSiswa as [$nis, $nama, $jk]) {
            Siswa::firstOrCreate(
                ['nis' => $nis],
                ['kelas_id' => $kelas->id, 'nama' => $nama, 'jenis_kelamin' => $jk]
            );
        }

        $ujian = Ujian::firstOrCreate(
            ['user_id' => $guru->id, 'kelas_id' => $kelas->id, 'nama_ujian' => 'PTS Matematika'],
            [
                'mata_pelajaran' => 'Matematika',
                'tanggal_ujian' => now()->toDateString(),
                'jumlah_soal' => 50,
                'jumlah_pilihan' => 4,
                'kkm' => 70,
            ]
        );

        if ($ujian->wasRecentlyCreated) {
            // [urutan, nomor_awal, nomor_akhir, bobot_total] - hanya contoh
            foreach ([[1, 1, 20, 50], [2, 21, 35, 25], [3, 36, 50, 25]] as [$urutan, $awal, $akhir, $bobot]) {
                KelompokSoal::create([
                    'ujian_id' => $ujian->id,
                    'urutan' => $urutan,
                    'nama' => 'Bagian '.chr(64 + $urutan),
                    'nomor_awal' => $awal,
                    'nomor_akhir' => $akhir,
                    'bobot_total' => $bobot,
                ]);
            }

            $huruf = ['A', 'B', 'C', 'D'];
            for ($nomor = 1; $nomor <= 50; $nomor++) {
                KunciJawaban::create([
                    'ujian_id' => $ujian->id,
                    'nomor_soal' => $nomor,
                    'jawaban' => $huruf[($nomor - 1) % 4],
                ]);
            }
        }
    }
}
