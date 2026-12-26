<?php

namespace App\Services;

use App\Models\DetailJawaban;
use App\Models\Hasil;
use App\Models\Siswa;
use App\Models\Ujian;

/** Rekap nilai kelas per ujian: tabel siswa, statistik, distribusi nilai, dan analisis butir soal. */
class RekapService
{
    /**
     * @return array{ujian: Ujian, baris: array, statistik: array, distribusi: array, butir: array, matriks: array, peserta: int, jumlah_siswa: int, nilai_maksimal: float, kunci: array}
     */
    public function untukUjian(Ujian $ujian): array
    {
        $ujian->loadMissing(['kelas', 'guru', 'kelompokSoal', 'kunciJawaban']);

        $daftarSiswa = Siswa::where('kelas_id', $ujian->kelas_id)->orderBy('nama')->get();
        $hasilSelesai = Hasil::where('ujian_id', $ujian->id)
            ->where('status', Hasil::STATUS_SELESAI)
            ->get()
            ->keyBy('siswa_id');

        $maks = $ujian->skorMaksimal();
        $baris = [];
        $daftarNilai = [];

        foreach ($daftarSiswa as $i => $siswa) {
            $h = $hasilSelesai->get($siswa->id);
            $nilai = $h ? (float) $h->nilai : null;

            $baris[] = [
                'no' => $i + 1,
                'siswa_id' => $siswa->id,
                'nis' => (string) $siswa->nis,
                'nama' => $siswa->nama,
                'jk' => $siswa->jenis_kelamin,
                'hasil_id' => $h?->id,
                'benar' => $h?->jumlah_benar,
                'salah' => $h?->jumlah_salah,
                'kosong' => $h?->jumlah_kosong,
                'ganda' => $h?->jumlah_ganda,
                'nilai' => $nilai,
                'persen' => ($nilai !== null && $maks > 0) ? round($nilai / $maks * 100, 1) : null,
                'tuntas' => ($nilai !== null && $ujian->kkm !== null) ? $nilai >= (float) $ujian->kkm : null,
            ];

            if ($nilai !== null) {
                $daftarNilai[] = ['nilai' => $nilai, 'nama' => $siswa->nama];
            }
        }

        $peserta = count($daftarNilai);
        $statistik = self::hitungStatistik($daftarNilai);
        $statistik['jumlah_siswa'] = $daftarSiswa->count();
        $statistik['belum_dikoreksi'] = $daftarSiswa->count() - $peserta;

        $tuntas = null;
        if ($ujian->kkm !== null) {
            $tuntas = count(array_filter($baris, fn ($b) => $b['tuntas'] === true));
        }
        $statistik['tuntas'] = $tuntas;
        $statistik['belum_tuntas'] = $tuntas === null ? null : $peserta - $tuntas;
        $statistik['persen_tuntas'] = ($tuntas !== null && $peserta > 0) ? round($tuntas / $peserta * 100, 1) : null;

        // Detail jawaban semua hasil selesai
        $detail = $hasilSelesai->isEmpty()
            ? collect()
            : DetailJawaban::whereIn('hasil_id', $hasilSelesai->pluck('id')->all())
                ->get(['hasil_id', 'nomor_soal', 'jawaban_siswa', 'jawaban_kunci', 'status']);

        $matriks = [];
        $perNomor = [];
        foreach ($detail as $d) {
            $matriks[$d->hasil_id][$d->nomor_soal] = ['j' => $d->jawaban_siswa, 's' => $d->status];
            $perNomor[$d->nomor_soal][] = $d;
        }

        $kunci = $ujian->kunciJawaban->pluck('jawaban', 'nomor_soal')->all();

        return [
            'ujian' => $ujian,
            'baris' => $baris,
            'statistik' => $statistik,
            'distribusi' => self::hitungDistribusi(array_column($daftarNilai, 'nilai'), $maks),
            'butir' => $this->analisisButir($ujian, $perNomor, $peserta),
            'matriks' => $matriks,
            'peserta' => $peserta,
            'jumlah_siswa' => $daftarSiswa->count(),
            'nilai_maksimal' => $maks,
            'kunci' => $kunci,
        ];
    }

    /** @param array<int, array{nilai: float, nama: string}> $daftar */
    public static function hitungStatistik(array $daftar): array
    {
        if ($daftar === []) {
            return ['peserta' => 0, 'rata_rata' => null, 'median' => null, 'simpangan_baku' => null,
                'tertinggi' => null, 'tertinggi_nama' => null, 'terendah' => null, 'terendah_nama' => null];
        }

        $nilai = array_column($daftar, 'nilai');
        $n = count($nilai);
        $rata = array_sum($nilai) / $n;

        $urut = $nilai;
        sort($urut);
        $median = $n % 2 === 1 ? $urut[intdiv($n, 2)] : ($urut[$n / 2 - 1] + $urut[$n / 2]) / 2;

        $ragam = array_sum(array_map(fn ($x) => ($x - $rata) ** 2, $nilai)) / $n;

        $maks = $daftar[0];
        $min = $daftar[0];
        foreach ($daftar as $d) {
            if ($d['nilai'] > $maks['nilai']) {
                $maks = $d;
            }
            if ($d['nilai'] < $min['nilai']) {
                $min = $d;
            }
        }

        return [
            'peserta' => $n,
            'rata_rata' => round($rata, 2),
            'median' => round($median, 2),
            'simpangan_baku' => round(sqrt($ragam), 2),
            'tertinggi' => round($maks['nilai'], 2),
            'tertinggi_nama' => $maks['nama'],
            'terendah' => round($min['nilai'], 2),
            'terendah_nama' => $min['nama'],
        ];
    }

    /**
     * Distribusi nilai dalam 10 kelas persentase terhadap nilai maksimal (0-9, 10-19, ..., 90-100).
     *
     * @param  float[]  $nilai
     * @return array<int, array{label: string, jumlah: int}>
     */
    public static function hitungDistribusi(array $nilai, float $maks): array
    {
        $kelas = [];
        for ($i = 0; $i < 10; $i++) {
            $kelas[] = ['label' => ($i * 10).'-'.($i === 9 ? 100 : $i * 10 + 9), 'jumlah' => 0];
        }

        if ($maks <= 0) {
            return $kelas;
        }

        foreach ($nilai as $x) {
            $persen = $x / $maks * 100;
            $kelas[min(9, max(0, (int) floor($persen / 10)))]['jumlah']++;
        }

        return $kelas;
    }

    /** Kategori tingkat kesukaran dari persentase siswa yang menjawab benar. */
    public static function kategoriKesukaran(?float $persenBenar): string
    {
        if ($persenBenar === null) {
            return '-';
        }

        return $persenBenar >= 70 ? 'Mudah' : ($persenBenar >= 30 ? 'Sedang' : 'Sukar');
    }

    private function analisisButir(Ujian $ujian, array $perNomor, int $peserta): array
    {
        $butir = [];

        for ($nomor = 1; $nomor <= $ujian->jumlah_soal; $nomor++) {
            $baris = $perNomor[$nomor] ?? [];
            $benar = 0;
            $pengecoh = [];

            foreach ($baris as $d) {
                if ($d->status === DetailJawaban::STATUS_BENAR) {
                    $benar++;
                } elseif ($d->status === DetailJawaban::STATUS_SALAH && $d->jawaban_siswa !== null) {
                    $pengecoh[$d->jawaban_siswa] = ($pengecoh[$d->jawaban_siswa] ?? 0) + 1;
                }
            }

            arsort($pengecoh);
            $persen = $peserta > 0 ? round($benar / $peserta * 100, 1) : null;

            $kelompok = $ujian->kelompokSoal->first(fn ($k) => $nomor >= $k->nomor_awal && $nomor <= $k->nomor_akhir);

            $butir[] = [
                'nomor' => $nomor,
                'kelompok' => $kelompok ? ($kelompok->nama ?? 'Kelompok '.$kelompok->urutan) : '-',
                'poin' => round($ujian->bobotSoal($nomor), 4),
                'benar' => $benar,
                'persen_benar' => $persen,
                'kategori' => self::kategoriKesukaran($persen),
                'pengecoh' => $pengecoh === [] ? null : array_key_first($pengecoh),
                'pengecoh_jumlah' => $pengecoh === [] ? 0 : reset($pengecoh),
            ];
        }

        return $butir;
    }
}
