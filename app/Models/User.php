<?php

namespace App\Models;

use App\Services\DeleteStoredPhotos;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Guarded(['id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            $user->load([
                'laporan.fotoLaporan',
                'laporan.tindakLanjut.fotoTindakLanjut',
            ]);
        });

        static::deleted(function (User $user): void {
            $photoPaths = $user->laporan
                ->flatMap(function (Laporan $laporan): array {
                    return $laporan->fotoLaporan
                        ->pluck('foto_path')
                        ->merge(
                            $laporan->tindakLanjut
                                ->flatMap(fn (TindakLanjut $tindakLanjut) => $tindakLanjut->fotoTindakLanjut->pluck('foto_path')),
                        )
                        ->all();
                })
                ->all();

            app(DeleteStoredPhotos::class)->afterCommit($photoPaths);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status_akun' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->status_akun && match ($panel->getId()) {
            'admin' => $this->role === 'admin',
            'petugas' => $this->role === 'petugas',
            'masyarakat' => $this->role === 'masyarakat',
            default => false,
        };
    }

    public function aspirasi()
    {
        return $this->hasMany(Aspirasi::class, 'user_id');
    }

    public function laporan()
    {
        return $this->hasMany(Laporan::class, 'user_id');
    }

    public function tindakLanjut()
    {
        return $this->hasMany(TindakLanjut::class, 'user_id');
    }

    public function balasanAspirasi()
    {
        return $this->hasMany(BalasanAspirasi::class, 'user_id');
    }

    public function komentarLaporan(): HasMany
    {
        return $this->hasMany(KomentarLaporan::class, 'user_id');
    }
}
