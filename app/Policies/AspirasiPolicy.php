<?php

namespace App\Policies;

use App\Models\Aspirasi;
use App\Models\User;

class AspirasiPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'petugas', 'masyarakat'], true);
    }

    public function view(User $user, Aspirasi $aspirasi): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        if ($user->role !== 'masyarakat') {
            return false;
        }

        return $this->owns($user, $aspirasi);
    }

    public function create(User $user): bool
    {
        return $user->role === 'masyarakat';
    }

    public function update(User $user, Aspirasi $aspirasi): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        if ($user->role !== 'masyarakat') {
            return false;
        }

        return $this->owns($user, $aspirasi)
            && $aspirasi->created_at !== null
            && now()->lt($aspirasi->created_at->copy()->addMinutes(Aspirasi::EDIT_DELETE_WINDOW_MINUTES));
    }

    public function delete(User $user, Aspirasi $aspirasi): bool
    {
        return $this->update($user, $aspirasi);
    }

    public function deleteAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'petugas', 'masyarakat'], true);
    }

    private function isStaff(User $user): bool
    {
        return in_array($user->role, ['admin', 'petugas'], true);
    }

    private function owns(User $user, Aspirasi $aspirasi): bool
    {
        return $user->role === 'masyarakat'
            && (int) $aspirasi->user_id === (int) $user->getKey();
    }
}
