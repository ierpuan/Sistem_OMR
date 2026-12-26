<?php

namespace App\Services;

use App\Exceptions\OmrException;
use App\Models\DetailJawaban;
use App\Models\Hasil;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Orkestrasi koreksi: simpan foto -> baca lewat layanan OMR -> nilai berbobot -> simpan hasil.
 * Aturan penilaian (lihat INSTALASI.md): ganda dihitung tidak benar; nilai = jumlah poin soal benar
 * (Ujian::hitungNilai); jumlah_benar + salah + kosong + ganda = jumlah_soal.
 */
class PenilaianService
{
    public function __construct(private readonly OmrService $omr)
    {
    }

    /** Prasyarat ujian siap dikoreksi. Mengembalikan daftar pesan galat (kosong = siap). */
    public function galatPrasyarat(Ujian $ujian): array
    {
        $ujian->loadMissing(['kelompokSoal', 'kunciJawaban']);

        $galat = $ujian->validasiKelompok();

        if ($ujian->kunciJawaban->count() !== $ujian->jumlah_soal) {
            $galat[] = 'Kunci jawaban belum lengkap.';
        }

        return $galat;
    }

    /**
     * Daftar huruf kunci berurutan (indeks 0 = nomor 1), atau null bila kunci belum lengkap.
     *
     * @return string[]|null
     */
    public function daftarKunci(Ujian $ujian): ?array
    {
        $ujian->loadMissing('kunciJawaban');

        $perNomor = $ujian->kunciJawaban->pluck('jawaban', 'nomor_soal');
        $daftar = [];

        for ($nomor = 1; $nomor <= $ujian->jumlah_soal; $nomor++) {
            if (! isset($perNomor[$nomor])) {
                return null;
            }
            $daftar[] = $perNomor[$nomor];
        }

        return $daftar;
    }

    /**
     * Hitung nilai dari bacaan OMR tanpa menyimpan apa pun (dipakai koreksi dan pratinjau kamera).
     *
     * @param  string[]  $daftarKunci  indeks 0 = nomor 1
     * @param  array  $bacaan  respons layanan OMR; memakai kunci "jawaban" (nomor, jawaban, status)
     * @return array{baris: array<int, array>, hitung: array<string,int>, nomor_benar: int[], nilai: float, nilai_maksimal: float}
     */
    public function nilaiDariBacaan(Ujian $ujian, array $daftarKunci, array $bacaan): array
    {
        $ujian->loadMissing('kelompokSoal');

        $bacaPerNomor = collect($bacaan['jawaban'] ?? [])->keyBy('nomor');
        $baris = [];
        $nomorBenar = [];
        $hitung = [
            DetailJawaban::STATUS_BENAR => 0,
            DetailJawaban::STATUS_SALAH => 0,
            DetailJawaban::STATUS_KOSONG => 0,
            DetailJawaban::STATUS_GANDA => 0,
        ];

        foreach ($daftarKunci as $indeks => $kunci) {
            $nomor = $indeks + 1;
            $b = $bacaPerNomor->get($nomor, []);
            $statusOmr = $b['status'] ?? 'kosong';
            $jawaban = $b['jawaban'] ?? null;

            if ($statusOmr === 'ganda') {
                $status = DetailJawaban::STATUS_GANDA;
                $jawaban = null;
            } elseif ($statusOmr === 'terjawab' && $jawaban !== null) {
                $status = $jawaban === $kunci ? DetailJawaban::STATUS_BENAR : DetailJawaban::STATUS_SALAH;
            } else {
                $status = DetailJawaban::STATUS_KOSONG;
                $jawaban = null;
            }

            $skor = 0.0;
            if ($status === DetailJawaban::STATUS_BENAR) {
                $nomorBenar[] = $nomor;
                $skor = round($ujian->bobotSoal($nomor), 4);
            }
            $hitung[$status]++;

            $baris[] = [
                'nomor_soal' => $nomor,
                'jawaban_siswa' => $jawaban,
                'jawaban_kunci' => $kunci,
                'status' => $status,
                'skor' => $skor,
            ];
        }

        return [
            'baris' => $baris,
            'hitung' => $hitung,
            'nomor_benar' => $nomorBenar,
            'nilai' => $ujian->hitungNilai($nomorBenar),
            'nilai_maksimal' => $ujian->skorMaksimal(),
        ];
    }

    /**
     * Koreksi satu lembar. Selalu mengembalikan Hasil: status "selesai" bila berhasil,
     * atau "gagal" (alasan pada kolom catatan) bila lembar tidak dapat dibaca.
     */
    public function koreksi(Ujian $ujian, Siswa $siswa, string $isiFile, string $ekstensi, User $guru): Hasil
    {
        $ujian->loadMissing(['kelompokSoal', 'kunciJawaban']);

        $ekstensi = strtolower($ekstensi) === 'png' ? 'png' : 'jpg';
        $disk = Storage::disk(config('omr.disk'));

        // Timpa hasil lama (unik per ujian + siswa): hapus berkas dan detail sebelumnya.
        $lama = Hasil::where('ujian_id', $ujian->id)->where('siswa_id', $siswa->id)->first();
        if ($lama) {
            $this->hapusBerkas($lama);
        }

        $path = "lembar/{$ujian->id}/{$siswa->id}.{$ekstensi}";
        $disk->put($path, $isiFile);

        $hasil = Hasil::updateOrCreate(
            ['ujian_id' => $ujian->id, 'siswa_id' => $siswa->id],
            [
                'user_id' => $guru->id,
                'file_lembar' => $path,
                'jumlah_benar' => 0,
                'jumlah_salah' => 0,
                'jumlah_kosong' => 0,
                'jumlah_ganda' => 0,
                'nilai' => 0,
                'nilai_maksimal' => 0,
                'status' => Hasil::STATUS_DIPROSES,
                'catatan' => null,
                'dikoreksi_pada' => null,
            ]
        );
        DetailJawaban::where('hasil_id', $hasil->id)->delete();

        $daftarKunci = $this->daftarKunci($ujian);
        if ($daftarKunci === null) {
            return $this->tandaiGagal($hasil, 'Kunci jawaban belum lengkap.');
        }

        try {
            $bacaan = $this->omr->baca($isiFile, "{$siswa->id}.{$ekstensi}", $ujian, $daftarKunci);
        } catch (OmrException $e) {
            return $this->tandaiGagal($hasil, $e->getMessage());
        }

        $nilai = $this->nilaiDariBacaan($ujian, $daftarKunci, $bacaan);

        DB::transaction(function () use ($hasil, $bacaan, $nilai) {
            $sekarang = now();

            DetailJawaban::insert(array_map(fn (array $b) => $b + [
                'hasil_id' => $hasil->id,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ], $nilai['baris']));

            $catatan = $bacaan['peringatan'] ?? [];
            $ragu = $bacaan['ringkasan']['ragu'] ?? [];
            if ($ragu !== []) {
                $catatan[] = 'Soal yang meragukan (periksa pada gambar): '.implode(', ', $ragu).'.';
            }

            $hasil->update([
                'jumlah_benar' => $nilai['hitung'][DetailJawaban::STATUS_BENAR],
                'jumlah_salah' => $nilai['hitung'][DetailJawaban::STATUS_SALAH],
                'jumlah_kosong' => $nilai['hitung'][DetailJawaban::STATUS_KOSONG],
                'jumlah_ganda' => $nilai['hitung'][DetailJawaban::STATUS_GANDA],
                'nilai' => $nilai['nilai'],
                'nilai_maksimal' => $nilai['nilai_maksimal'],
                'status' => Hasil::STATUS_SELESAI,
                'catatan' => $catatan === [] ? null : implode("\n", $catatan),
                'dikoreksi_pada' => $sekarang,
            ]);
        });

        // Gambar anotasi (opsional)
        $anotasi = $bacaan['gambar_anotasi'] ?? null;
        if ($anotasi && ($pathAnotasi = $hasil->pathAnotasi())) {
            $biner = base64_decode($anotasi, true);
            if ($biner !== false) {
                $disk->put($pathAnotasi, $biner);
            }
        }

        return $hasil->refresh();
    }

    /**
     * Koreksi manual: ubah jawaban per soal lalu hitung ulang nilai dengan aturan yang sama.
     *
     * @param  array<int|string, string>  $pilihan  [nomor => huruf | '' (kosong) | '*' (ganda)]
     * @return int[]  nomor soal yang berubah (kosong = tidak ada perubahan, tidak ada yang disimpan)
     */
    public function koreksiManual(Hasil $hasil, array $pilihan, User $pengubah): array
    {
        $ujian = $hasil->ujian;
        $ujian->loadMissing(['kelompokSoal', 'kunciJawaban']);

        $daftarKunci = $this->daftarKunci($ujian);
        if ($daftarKunci === null) {
            throw new \RuntimeException('Kunci jawaban belum lengkap.');
        }

        $lama = DetailJawaban::where('hasil_id', $hasil->id)->get()->keyBy('nomor_soal');
        $bacaan = ['jawaban' => []];
        $diubah = [];

        foreach ($daftarKunci as $indeks => $kunci) {
            $nomor = $indeks + 1;
            $v = (string) ($pilihan[$nomor] ?? '');

            if ($v === '*') {
                $bacaan['jawaban'][] = ['nomor' => $nomor, 'jawaban' => null, 'status' => 'ganda'];
            } elseif ($v === '') {
                $bacaan['jawaban'][] = ['nomor' => $nomor, 'jawaban' => null, 'status' => 'kosong'];
            } else {
                $bacaan['jawaban'][] = ['nomor' => $nomor, 'jawaban' => $v, 'status' => 'terjawab'];
            }

            $baris = $lama->get($nomor);
            $sebelumnya = $baris ? ($baris->status === DetailJawaban::STATUS_GANDA ? '*' : (string) ($baris->jawaban_siswa ?? '')) : '';
            if ($sebelumnya !== $v) {
                $diubah[] = $nomor;
            }
        }

        if ($diubah === []) {
            return [];
        }

        $nilai = $this->nilaiDariBacaan($ujian, $daftarKunci, $bacaan);

        DB::transaction(function () use ($hasil, $nilai, $diubah, $pengubah) {
            $sekarang = now();

            DetailJawaban::where('hasil_id', $hasil->id)->delete();
            DetailJawaban::insert(array_map(fn (array $b) => $b + [
                'hasil_id' => $hasil->id,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ], $nilai['baris']));

            $hasil->update([
                'jumlah_benar' => $nilai['hitung'][DetailJawaban::STATUS_BENAR],
                'jumlah_salah' => $nilai['hitung'][DetailJawaban::STATUS_SALAH],
                'jumlah_kosong' => $nilai['hitung'][DetailJawaban::STATUS_KOSONG],
                'jumlah_ganda' => $nilai['hitung'][DetailJawaban::STATUS_GANDA],
                'nilai' => $nilai['nilai'],
                'nilai_maksimal' => $nilai['nilai_maksimal'],
                'status' => Hasil::STATUS_SELESAI,
                'catatan' => 'Dikoreksi manual oleh '.$pengubah->name.' ('.$sekarang->format('d/m/Y H:i').'). Soal diubah: '.implode(', ', $diubah).'.',
                'dikoreksi_pada' => $sekarang,
            ]);
        });

        return $diubah;
    }

    /** Hapus hasil beserta berkas gambarnya (detail terhapus otomatis lewat cascade). */
    public function hapus(Hasil $hasil): void
    {
        $this->hapusBerkas($hasil);
        $hasil->delete();
    }

    private function hapusBerkas(Hasil $hasil): void
    {
        $disk = Storage::disk(config('omr.disk'));

        foreach ([$hasil->file_lembar, $hasil->pathAnotasi()] as $path) {
            if ($path && $disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }

    private function tandaiGagal(Hasil $hasil, string $pesan): Hasil
    {
        $hasil->update(['status' => Hasil::STATUS_GAGAL, 'catatan' => $pesan]);

        return $hasil->refresh();
    }
}
