<?php

namespace App\Models;

use App\Services\DeleteStoredPhotos;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id'])]
class FotoTindakLanjut extends Model
{
    protected static function booted(): void
    {
        static::updated(function (FotoTindakLanjut $foto): void {
            if ($foto->wasChanged('foto_path')) {
                app(DeleteStoredPhotos::class)->afterCommit([
                    $foto->getOriginal('foto_path'),
                ]);
            }
        });

        static::deleted(function (FotoTindakLanjut $foto): void {
            app(DeleteStoredPhotos::class)->afterCommit([
                $foto->foto_path,
            ]);
        });
    }

    public function tindakLanjut(): BelongsTo
    {
        return $this->belongsTo(TindakLanjut::class, 'tindak_lanjut_id');
    }
}
