<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailJawaban extends Model
{
    public const STATUS_BENAR = 'benar';
    public const STATUS_SALAH = 'salah';
    public const STATUS_KOSONG = 'kosong';
    public const STATUS_GANDA = 'ganda';

    protected $table = 'detail_jawaban';

    protected $fillable = ['hasil_id', 'nomor_soal', 'jawaban_siswa', 'jawaban_kunci', 'status', 'skor'];

    protected function casts(): array
    {
        return [
            'nomor_soal' => 'integer',
            'skor' => 'decimal:4',
        ];
    }

    public function hasil(): BelongsTo
    {
        return $this->belongsTo(Hasil::class, 'hasil_id');
    }
}
