<?php

namespace App\Filament\Masyarakat\Resources\Laporans\Pages;

use App\Filament\Masyarakat\Resources\Laporans\LaporanResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLaporan extends CreateRecord
{
    protected static string $resource = LaporanResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }
}
