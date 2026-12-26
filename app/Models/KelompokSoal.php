<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KelompokSoal extends Model
{
    protected $table = 'kelompok_soal';

    protected $fillable = ['ujian_id', 'urutan', 'nama', 'nomor_awal', 'nomor_akhir', 'bobot_total'];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'nomor_awal' => 'integer',
            'nomor_akhir' => 'integer',
            'bobot_total' => 'decimal:2',
        ];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function jumlahSoal(): int
    {
        return max(0, $this->nomor_akhir - $this->nomor_awal + 1);
    }

    /** Poin tiap soal dalam kelompok = bobot_total / jumlah soal kelompok. */
    public function bobotPerSoal(): float
    {
        $jumlah = $this->jumlahSoal();

        return $jumlah > 0 ? (float) $this->bobot_total / $jumlah : 0.0;
    }
}
