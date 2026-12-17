<?php

namespace App\Models;

use App\Services\DeleteStoredPhotos;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;

#[Guarded(['id'])]
class FotoLaporan extends Model
{
    protected static function booted(): void
    {
        static::updated(function (FotoLaporan $foto): void {
            if ($foto->wasChanged('foto_path')) {
                app(DeleteStoredPhotos::class)->afterCommit([
                    $foto->getOriginal('foto_path'),
                ]);
            }
        });

        static::deleted(function (FotoLaporan $foto): void {
            app(DeleteStoredPhotos::class)->afterCommit([
                $foto->foto_path,
            ]);
        });
    }

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'laporan_id');
    }
}
