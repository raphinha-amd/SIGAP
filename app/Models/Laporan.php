<?php

namespace App\Models;

use App\Services\DeleteStoredPhotos;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class Laporan extends Model
{
    protected static function booted(): void
    {
        static::deleting(function (Laporan $laporan): void {
            $laporan->load([
                'fotoLaporan',
                'tindakLanjut.fotoTindakLanjut',
            ]);
        });

        static::deleted(function (Laporan $laporan): void {
            $photoPaths = $laporan->fotoLaporan
                ->pluck('foto_path')
                ->merge(
                    $laporan->tindakLanjut
                        ->flatMap(fn (TindakLanjut $tindakLanjut) => $tindakLanjut->fotoTindakLanjut->pluck('foto_path')),
                )
                ->all();

            app(DeleteStoredPhotos::class)->afterCommit($photoPaths);
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tindakLanjut()
    {
        return $this->hasMany(TindakLanjut::class, 'laporan_id');
    }

    public function fotoLaporan()
    {
        return $this->hasMany(FotoLaporan::class, 'laporan_id');
    }

    public function kategoriLaporan()
    {
        return $this->belongsTo(KategoriLaporan::class, 'kategori_laporan_id');
    }

    public function komentarLaporan(): HasMany
    {
        return $this->hasMany(KomentarLaporan::class, 'laporan_id');
    }
}
