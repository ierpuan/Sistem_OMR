<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    public const JK_LAKI = 'L';
    public const JK_PEREMPUAN = 'P';

    protected $table = 'siswa';

    protected $fillable = ['kelas_id', 'nis', 'nisn', 'nama', 'jenis_kelamin'];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(Hasil::class, 'siswa_id');
    }
}
