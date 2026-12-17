<?php

namespace App\Filament\Masyarakat\Resources\LaporanWargas\Pages;

use App\Filament\Masyarakat\Resources\LaporanWargas\LaporanWargaResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewLaporanWarga extends ViewRecord
{
    protected static string $resource = LaporanWargaResource::class;

    public function getTitle(): string
    {
        return 'Detail Laporan Warga';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kembali')
                ->label('Kembali ke Laporan Warga')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(LaporanWargaResource::getUrl('index', panel: 'masyarakat')),
        ];
    }
}
