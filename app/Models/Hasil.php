<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hasil extends Model
{
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_GAGAL = 'gagal';

    protected $table = 'hasil';

    protected $fillable = [
        'ujian_id',
        'siswa_id',
        'user_id',
        'file_lembar',
        'jumlah_benar',
        'jumlah_salah',
        'jumlah_kosong',
        'jumlah_ganda',
        'nilai',
        'nilai_maksimal',
        'status',
        'catatan',
        'dikoreksi_pada',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_benar' => 'integer',
            'jumlah_salah' => 'integer',
            'jumlah_kosong' => 'integer',
            'jumlah_ganda' => 'integer',
            'nilai' => 'decimal:2',
            'nilai_maksimal' => 'decimal:2',
            'dikoreksi_pada' => 'datetime',
        ];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    /** Guru yang mengunggah/mengoreksi. */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Nomor soal yang ditandai "ragu" oleh pembacaan OMR (diambil dari catatan).
     *
     * @return int[]
     */
    public function soalRagu(): array
    {
        if (! $this->catatan || ! preg_match('/meragukan[^:]*:\s*([0-9,\s]+)\./u', $this->catatan, $m)) {
            return [];
        }

        return array_values(array_filter(array_map(fn ($n) => (int) trim($n), explode(',', $m[1]))));
    }

    /** Path gambar anotasi (diturunkan dari file_lembar): lembar/{ujian}/{siswa}_anotasi.jpg */
    public function pathAnotasi(): ?string
    {
        return $this->file_lembar
            ? preg_replace('/\.[^.\/]+$/', '_anotasi.jpg', $this->file_lembar)
            : null;
    }

    /**
     * Tuntas jika nilai >= KKM ujian. Mengembalikan null bila ujian tidak memiliki KKM.
     * Pastikan relasi "ujian" sudah dimuat.
     */
    public function tuntas(): ?bool
    {
        $kkm = $this->ujian->kkm;

        return $kkm === null ? null : (float) $this->nilai >= (float) $kkm;
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailJawaban::class, 'hasil_id')->orderBy('nomor_soal');
    }
}
