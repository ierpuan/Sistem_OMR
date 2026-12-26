<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_GURU = 'guru';
    public const ROLES = [self::ROLE_ADMIN, self::ROLE_GURU];

    protected $table = 'users';

    protected $fillable = ['name', 'email', 'nip', 'role', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isGuru(): bool
    {
        return $this->role === self::ROLE_GURU;
    }

    /** Kelas yang diwalikan oleh pengguna ini. */
    public function kelasWali(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    /** Ujian yang dibuat oleh pengguna ini. */
    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class, 'user_id');
    }

    /** Hasil koreksi yang diunggah oleh pengguna ini. */
    public function hasil(): HasMany
    {
        return $this->hasMany(Hasil::class, 'user_id');
    }
}
