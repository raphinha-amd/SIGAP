<?php

namespace App\Policies;

use App\Models\KomentarLaporan;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class KomentarLaporanPolicy
{
    public function create(User $user, Laporan $laporan): bool
    {
        return $user->status_akun
            && in_array($user->role, ['masyarakat', 'petugas'], true)
            && Gate::forUser($user)->allows('view', $laporan);
    }

    public function update(User $user, KomentarLaporan $komentarLaporan): bool
    {
        return $user->status_akun
            && $user->role === 'masyarakat'
            && (int) $komentarLaporan->user_id === (int) $user->getKey();
    }

    public function delete(User $user, KomentarLaporan $komentarLaporan): bool
    {
        if (! $user->status_akun) {
            return false;
        }

        return $user->role === 'petugas'
            || (
                $user->role === 'masyarakat'
                && (int) $komentarLaporan->user_id === (int) $user->getKey()
            );
    }
}
