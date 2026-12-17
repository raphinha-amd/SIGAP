<?php

namespace App\Filament\Masyarakat\Resources\LaporanWargas\Pages;

use App\Filament\Masyarakat\Resources\LaporanWargas\LaporanWargaResource;
use Filament\Resources\Pages\ManageRecords;

class ManageLaporanWargas extends ManageRecords
{
    protected static string $resource = LaporanWargaResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
