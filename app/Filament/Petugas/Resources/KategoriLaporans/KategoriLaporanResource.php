<?php

namespace App\Filament\Petugas\Resources\KategoriLaporans;

use App\Filament\Petugas\Resources\KategoriLaporans\Pages\ManageKategoriLaporans;
use App\Models\KategoriLaporan;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class KategoriLaporanResource extends Resource
{
    protected static ?string $model = KategoriLaporan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'KategoriLaporan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama_kategori')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('KategoriLaporan')
            ->columns([
                TextColumn::make('nama_kategori')
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->failureNotificationTitle('Kategori tidak dapat dihapus')
                    ->failureNotificationBody('Kategori masih digunakan oleh satu atau lebih laporan.')
                    ->using(function (KategoriLaporan $record): ?bool {
                        try {
                            return DB::transaction(fn (): ?bool => $record->delete());
                        } catch (QueryException) {
                            return false;
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->failureNotificationTitle('Sebagian kategori tidak dapat dihapus')
                        ->failureNotificationBody('Kategori yang masih digunakan oleh laporan tidak dihapus. Hapus atau ubah kategori laporan terlebih dahulu.'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageKategoriLaporans::route('/'),
        ];
    }
}
