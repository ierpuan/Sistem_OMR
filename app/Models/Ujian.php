<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ujian extends Model
{
    protected $table = 'ujian';

    protected $fillable = [
        'user_id',
        'kelas_id',
        'nama_ujian',
        'mata_pelajaran',
        'tanggal_ujian',
        'jumlah_soal',
        'jumlah_pilihan',
        'kkm',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_ujian' => 'date',
            'jumlah_soal' => 'integer',
            'jumlah_pilihan' => 'integer',
            'kkm' => 'decimal:2',
        ];
    }

    /** Guru pembuat ujian. */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function kunciJawaban(): HasMany
    {
        return $this->hasMany(KunciJawaban::class, 'ujian_id')->orderBy('nomor_soal');
    }

    /** Kelompok soal beserta bobotnya (ditentukan guru), terurut. */
    public function kelompokSoal(): HasMany
    {
        return $this->hasMany(KelompokSoal::class, 'ujian_id')->orderBy('urutan');
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(Hasil::class, 'ujian_id');
    }

    /** Daftar huruf pilihan sesuai jumlah_pilihan, contoh 4 => ['A','B','C','D']. */
    public function daftarPilihan(): array
    {
        return array_map('chr', range(65, 64 + $this->jumlah_pilihan));
    }

    /** Total poin maksimal = jumlah bobot_total semua kelompok soal. */
    public function skorMaksimal(): float
    {
        return round((float) $this->kelompokSoal->sum('bobot_total'), 2);
    }

    /** Poin untuk satu nomor soal (0 jika nomor tidak masuk kelompok mana pun). */
    public function bobotSoal(int $nomorSoal): float
    {
        $kelompok = $this->kelompokSoal->first(
            fn (KelompokSoal $k) => $nomorSoal >= $k->nomor_awal && $nomorSoal <= $k->nomor_akhir
        );

        return $kelompok ? $kelompok->bobotPerSoal() : 0.0;
    }

    /**
     * Nilai berbobot = jumlah poin dari soal-soal yang dijawab benar.
     *
     * @param  iterable<int>  $nomorBenar  daftar nomor soal yang benar
     */
    public function hitungNilai(iterable $nomorBenar): float
    {
        $total = 0.0;

        foreach ($nomorBenar as $nomor) {
            $total += $this->bobotSoal((int) $nomor);
        }

        return round($total, 2);
    }

    /** Apakah kunci jawaban sudah lengkap (satu jawaban untuk tiap nomor soal)? */
    public function kunciLengkap(): bool
    {
        return $this->kunciJawaban()->count() === $this->jumlah_soal;
    }

    /**
     * Cek kelompok soal yang tersimpan. Mengembalikan daftar pesan galat (kosong = valid).
     *
     * @return string[]
     */
    public function validasiKelompok(): array
    {
        $baris = $this->kelompokSoal
            ->map(fn (KelompokSoal $k) => [
                'nomor_awal' => $k->nomor_awal,
                'nomor_akhir' => $k->nomor_akhir,
            ])
            ->all();

        return self::galatKelompok($baris, $this->jumlah_soal);
    }

    /**
     * Aturan kelompok soal: berurutan, tanpa celah dan tanpa tumpang tindih,
     * serta mencakup nomor 1 sampai $jumlahSoal.
     *
     * @param  array<int, array{nomor_awal: int|string, nomor_akhir: int|string}>  $baris
     * @return string[]
     */
    public static function galatKelompok(array $baris, int $jumlahSoal): array
    {
        if ($baris === []) {
            return ['Kelompok soal belum diatur.'];
        }

        $baris = array_values($baris);
        usort($baris, fn ($a, $b) => (int) $a['nomor_awal'] <=> (int) $b['nomor_awal']);

        $galat = [];
        $harapan = 1;

        foreach ($baris as $i => $b) {
            $no = $i + 1;
            $awal = (int) $b['nomor_awal'];
            $akhir = (int) $b['nomor_akhir'];

            if ($akhir < $awal) {
                $galat[] = "Kelompok {$no}: nomor akhir ({$akhir}) lebih kecil dari nomor awal ({$awal}).";
            }

            if ($awal < $harapan) {
                $galat[] = "Kelompok {$no} tumpang tindih dengan kelompok lain (mulai dari nomor {$awal}, seharusnya {$harapan}).";
            } elseif ($awal > $harapan) {
                $galat[] = 'Nomor soal '.self::rentang($harapan, $awal - 1).' belum masuk kelompok mana pun.';
            }

            $harapan = max($awal, $akhir) + 1;
        }

        $terakhir = $harapan - 1;

        if ($terakhir < $jumlahSoal) {
            $galat[] = 'Nomor soal '.self::rentang($terakhir + 1, $jumlahSoal).' belum masuk kelompok mana pun.';
        } elseif ($terakhir > $jumlahSoal) {
            $galat[] = "Nomor soal pada kelompok melebihi jumlah soal ({$jumlahSoal}).";
        }

        return $galat;
    }

    private static function rentang(int $dari, int $sampai): string
    {
        return $dari === $sampai ? (string) $dari : "{$dari} sampai {$sampai}";
    }
}
