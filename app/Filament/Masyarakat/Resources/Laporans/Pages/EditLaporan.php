<?php

namespace App\Filament\Masyarakat\Resources\Laporans\Pages;

use App\Filament\Masyarakat\Resources\Laporans\LaporanResource;
use App\Models\Laporan;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Gate;

class EditLaporan extends EditRecord
{
    protected static string $resource = LaporanResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['user_id']);

        return $data;
    }

    protected function beforeSave(): void
    {
        Gate::authorize('update', $this->getRecord()->refresh());
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->authorize('delete')
                ->using(function (Laporan $record): ?bool {
                    $record->refresh();
                    Gate::authorize('delete', $record);

                    return $record->delete();
                }),
            Action::make('back')
                ->label('Kembali ke tabel')
                ->url(LaporanResource::getUrl('index')),

        ];
    }
}
