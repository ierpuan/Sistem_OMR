<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KunciJawaban extends Model
{
    protected $table = 'kunci_jawaban';

    protected $fillable = ['ujian_id', 'nomor_soal', 'jawaban'];

    protected function casts(): array
    {
        return [
            'nomor_soal' => 'integer',
        ];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }
}
