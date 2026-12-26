<?php

namespace App\Policies;

use App\Models\Ujian;
use App\Models\User;

/**
 * Admin boleh semua; guru hanya boleh mengakses ujian miliknya sendiri.
 * Policy ditemukan otomatis oleh Laravel (App\Models\Ujian -> App\Policies\UjianPolicy).
 */
class UjianPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, Ujian $ujian): bool
    {
        return $this->milikSendiri($user, $ujian);
    }

    public function update(User $user, Ujian $ujian): bool
    {
        return $this->milikSendiri($user, $ujian);
    }

    public function delete(User $user, Ujian $ujian): bool
    {
        return $this->milikSendiri($user, $ujian);
    }

    private function milikSendiri(User $user, Ujian $ujian): bool
    {
        return (int) $user->id === (int) $ujian->user_id;
    }
}
