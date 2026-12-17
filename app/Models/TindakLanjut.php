<?php

namespace App\Models;

use App\Services\DeleteStoredPhotos;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class TindakLanjut extends Model
{
    protected static function booted(): void
    {
        static::deleting(function (TindakLanjut $tindakLanjut): void {
            $tindakLanjut->load('fotoTindakLanjut');
        });

        static::deleted(function (TindakLanjut $tindakLanjut): void {
            app(DeleteStoredPhotos::class)->afterCommit(
                $tindakLanjut->fotoTindakLanjut
                    ->pluck('foto_path')
                    ->all(),
            );
        });
    }

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'laporan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function fotoTindakLanjut(): HasMany
    {
        return $this->hasMany(FotoTindakLanjut::class, 'tindak_lanjut_id');
    }
}
