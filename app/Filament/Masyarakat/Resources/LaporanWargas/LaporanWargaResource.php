<?php

namespace App\Filament\Masyarakat\Resources\LaporanWargas;

use App\Filament\Masyarakat\Resources\LaporanWargas\Pages\ManageLaporanWargas;
use App\Filament\Masyarakat\Resources\LaporanWargas\Pages\ViewLaporanWarga;
use App\Models\Laporan;
use BackedEnum;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class LaporanWargaResource extends Resource
{
    protected static ?string $model = Laporan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Laporan Warga';

    protected static ?string $modelLabel = 'laporan warga';

    protected static ?string $pluralModelLabel = 'laporan warga';

    protected static ?string $recordTitleAttribute = 'judul_laporan';

    protected static ?string $slug = 'laporan-warga';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('laporans.status_laporan', '!=', 'tolak')
            ->with([
                'user:id,name',
                'kategoriLaporan:id,nama_kategori',
                'fotoLaporan:id,laporan_id,foto_path',
                'tindakLanjut:id,laporan_id,status,keterangan,created_at',
                'tindakLanjut.fotoTindakLanjut:id,tindak_lanjut_id,foto_path',
            ])
            ->withCount('komentarLaporan')
            ->orderByDesc('laporans.created_at')
            ->orderByDesc('laporans.id');
    }

    public static function getPhotoUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $disk = Storage::disk(config('filesystems.default'));

        if (! $disk->exists($path)) {
            return null;
        }

        if ($disk->getVisibility($path) === 'private') {
            return $disk->temporaryUrl(
                $path,
                now()->addMinutes(config('filament.temporary_file_url_expiry_minutes', 30))->endOfHour(),
            );
        }

        return $disk->url($path);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make([
                    'default' => 1,
                    'lg' => 3,
                ])->schema([
                    Grid::make(1)
                        ->schema([
                            Section::make('Galeri Foto')
                                ->schema([
                                    TextEntry::make('fotoLaporanEmpty')
                                        ->label('')
                                        ->state('Belum ada foto pada laporan ini.')
                                        ->visible(fn (Laporan $record): bool => $record->fotoLaporan->isEmpty()),
                                    RepeatableEntry::make('fotoLaporan')
                                        ->label('')
                                        ->schema([
                                            ImageEntry::make('foto_path')
                                                ->label('')
                                                ->imageWidth('100%')
                                                ->imageHeight(240),
                                        ])
                                        ->grid([
                                            'default' => 1,
                                            'sm' => 2,
                                        ])
                                        ->contained(false),
                                ]),
                            Section::make('Deskripsi Laporan')
                                ->schema([
                                    TextEntry::make('judul_laporan')
                                        ->label('Judul')
                                        ->weight('bold')
                                        ->size('lg'),
                                    TextEntry::make('deskripsi_laporan')
                                        ->label('Deskripsi')
                                        ->prose()
                                        ->columnSpanFull(),
                                ]),
                            Section::make('Komentar')
                                ->schema([
                                    ViewEntry::make('id')
                                        ->hiddenLabel()
                                        ->view('filament.shared.entries.laporan-comments')
                                        ->columnSpanFull(),
                                ]),
                        ])
                        ->columnSpan([
                            'default' => 1,
                            'lg' => 2,
                        ]),
                    Grid::make(1)
                        ->schema([
                            Section::make('Informasi Laporan')
                                ->schema([
                                    TextEntry::make('status_laporan')
                                        ->label('Status')
                                        ->badge()
                                        ->formatStateUsing(fn (?string $state): string => match ($state) {
                                            'menunggu' => 'Menunggu Verifikasi',
                                            'verifikasi' => 'Sedang Diverifikasi',
                                            'proses' => 'Sedang Diproses',
                                            'tolak' => 'Ditolak',
                                            'selesai' => 'Selesai',
                                            default => ucfirst($state ?? '-'),
                                        })
                                        ->color(fn (?string $state): string => match ($state) {
                                            'menunggu' => 'gray',
                                            'verifikasi' => 'info',
                                            'proses' => 'warning',
                                            'tolak' => 'danger',
                                            'selesai' => 'success',
                                            default => 'gray',
                                        }),
                                    TextEntry::make('kategoriLaporan.nama_kategori')
                                        ->label('Kategori')
                                        ->badge()
                                        ->color('info'),
                                    TextEntry::make('user.name')
                                        ->label('Pelapor')
                                        ->icon('heroicon-o-user'),
                                    TextEntry::make('alamat')
                                        ->label('Lokasi')
                                        ->icon('heroicon-o-map-pin')
                                        ->columnSpanFull(),
                                ]),
                            Section::make('Riwayat Tindak Lanjut')
                                ->schema([
                                    TextEntry::make('tindakLanjutEmpty')
                                        ->label('')
                                        ->state('Belum ada tindak lanjut.')
                                        ->visible(fn (Laporan $record): bool => $record->tindakLanjut->isEmpty()),
                                    RepeatableEntry::make('tindakLanjut')
                                        ->label('')
                                        ->schema([
                                            TextEntry::make('status')
                                                ->label('Status')
                                                ->badge()
                                                ->formatStateUsing(fn (?string $state): string => match ($state) {
                                                    'proses' => 'Sedang Diproses',
                                                    'selesai' => 'Selesai',
                                                    'batal' => 'Dibatalkan',
                                                    default => ucfirst($state ?? '-'),
                                                })
                                                ->color(fn (?string $state): string => match ($state) {
                                                    'proses' => 'warning',
                                                    'selesai' => 'success',
                                                    'batal' => 'danger',
                                                    default => 'gray',
                                                }),
                                            TextEntry::make('created_at')
                                                ->label('Waktu')
                                                ->since(),
                                            TextEntry::make('keterangan')
                                                ->label('Keterangan')
                                                ->prose(),
                                            RepeatableEntry::make('fotoTindakLanjut')
                                                ->label('Foto Tindak Lanjut')
                                                ->schema([
                                                    ImageEntry::make('foto_path')
                                                        ->label('')
                                                        ->imageWidth('100%')
                                                        ->imageHeight(160),
                                                ])
                                                ->grid([
                                                    'default' => 1,
                                                    'sm' => 2,
                                                ])
                                                ->contained(false)
                                                ->visible(fn ($record): bool => $record->fotoTindakLanjut->isNotEmpty()),
                                        ])
                                        ->columns(1),
                                ]),
                        ])
                        ->columnSpan([
                            'default' => 1,
                            'lg' => 1,
                        ]),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ViewColumn::make('judul_laporan')
                    ->label('')
                    ->view('filament.masyarakat.resources.laporan-wargas.columns.report-card')
                    ->searchable(['judul_laporan', 'alamat']),
            ])
            ->filters([
                SelectFilter::make('kategori_laporan_id')
                    ->label('Kategori')
                    ->relationship('kategoriLaporan', 'nama_kategori')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status_laporan')
                    ->label('Status')
                    ->options([
                        'menunggu' => 'Menunggu Verifikasi',
                        'verifikasi' => 'Sedang Diverifikasi',
                        'proses' => 'Sedang Diproses',
                        'selesai' => 'Selesai',
                    ])
                    ->searchable(),
                SelectFilter::make('urutan')
                    ->label('Urutkan')
                    ->options([
                        'terbaru' => 'Terbaru',
                        'komentar' => 'Paling banyak dikomentari',
                    ])
                    ->default('terbaru')
                    ->query(function (Builder $query, array $data): void {
                        $query->reorder()
                            ->orderByDesc(
                                ($data['value'] ?? 'terbaru') === 'komentar'
                                    ? 'komentar_laporan_count'
                                    : 'laporans.created_at',
                            )
                            ->orderByDesc('laporans.id');
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->searchPlaceholder('Cari judul atau lokasi...')
            ->contentGrid([
                'default' => 1,
                'md' => 2,
                'lg' => 3,
            ])
            ->paginated([12])
            ->emptyStateHeading('Belum Ada Laporan Warga')
            ->emptyStateDescription('Laporan warga yang dapat dilihat akan muncul di sini.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLaporanWargas::route('/'),
            'view' => ViewLaporanWarga::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
