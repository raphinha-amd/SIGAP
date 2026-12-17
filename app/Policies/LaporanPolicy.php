<?php

namespace App\Policies;

use App\Models\Laporan;
use App\Models\User;

class LaporanPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'petugas', 'masyarakat'], true);
    }

    public function view(User $user, Laporan $laporan): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        if ($user->role !== 'masyarakat') {
            return false;
        }

        return $this->owns($user, $laporan) || $laporan->status_laporan !== 'tolak';
    }

    public function create(User $user): bool
    {
        return $user->role === 'masyarakat';
    }

    public function update(User $user, Laporan $laporan): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        if ($user->role !== 'masyarakat') {
            return false;
        }

        return $this->owns($user, $laporan) && $laporan->status_laporan === 'menunggu';
    }

    public function delete(User $user, Laporan $laporan): bool
    {
        return $this->update($user, $laporan);
    }

    public function deleteAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'petugas', 'masyarakat'], true);
    }

    private function isStaff(User $user): bool
    {
        return in_array($user->role, ['admin', 'petugas'], true);
    }

    private function owns(User $user, Laporan $laporan): bool
    {
        return $user->role === 'masyarakat'
            && (int) $laporan->user_id === (int) $user->getKey();
    }
}
