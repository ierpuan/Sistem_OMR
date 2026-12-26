<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = ['nama_kelas', 'tingkat', 'tahun_ajaran', 'wali_kelas_id'];

    protected function casts(): array
    {
        return [
            'tingkat' => 'integer',
        ];
    }

    /** Contoh: "6A (2026/2027)" */
    protected function label(): Attribute
    {
        return Attribute::get(fn () => "{$this->nama_kelas} ({$this->tahun_ajaran})");
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_kelas_id');
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'kelas_id');
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class, 'kelas_id');
    }
}
