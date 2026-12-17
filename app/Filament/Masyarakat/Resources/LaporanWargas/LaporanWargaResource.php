<?php

namespace App\Filament\Masyarakat\Resources\LaporanWargas;

use App\Filament\Masyarakat\Resources\LaporanWargas\Pages\ManageLaporanWargas;
use App\Filament\Masyarakat\Resources\LaporanWargas\Pages\ViewLaporanWarga;
use App\Models\Laporan;
use App\Models\TindakLanjut;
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
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Grid as TableGrid;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class LaporanWargaResource extends Resource
{
    private const STATUS_LABELS = [
        'menunggu' => 'Menunggu Verifikasi',
        'verifikasi' => 'Sedang Diverifikasi',
        'proses' => 'Sedang Diproses',
        'tolak' => 'Ditolak',
        'selesai' => 'Selesai',
    ];

    private const STATUS_COLORS = [
        'menunggu' => 'gray',
        'verifikasi' => 'info',
        'proses' => 'warning',
        'tolak' => 'danger',
        'selesai' => 'success',
    ];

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

    private static function getPhotoPath(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $disk = Storage::disk(config('filesystems.default'));

        return $disk->exists($path) ? $path : null;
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
                Section::make('Informasi Laporan')
                    ->description('Ringkasan laporan dan identitas pelapor.')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->schema([
                        TextEntry::make('judul_laporan')
                            ->hiddenLabel()
                            ->weight('bold')
                            ->size('lg')
                            ->columnSpanFull(),
                        Grid::make([
                            'default' => 1,
                            'sm' => 2,
                            'lg' => 4,
                        ])->schema([
                            TextEntry::make('status_laporan')
                                ->label('Status')
                                ->badge()
                                ->size('lg')
                                ->formatStateUsing(fn (?string $state): string => self::formatStatus($state))
                                ->color(fn (?string $state): string => self::statusColor($state)),
                            TextEntry::make('kategoriLaporan.nama_kategori')
                                ->label('Kategori')
                                ->badge()
                                ->color('info')
                                ->placeholder('-'),
                            TextEntry::make('user.name')
                                ->label('Pelapor')
                                ->icon('heroicon-o-user')
                                ->placeholder('-'),
                            TextEntry::make('created_at')
                                ->label('Tanggal Pengajuan')
                                ->dateTime('d M Y, H:i')
                                ->icon('heroicon-o-calendar')
                                ->placeholder('-'),
                        ]),
                        TextEntry::make('alamat')
                            ->label('Lokasi Kejadian')
                            ->icon('heroicon-o-map-pin')
                            ->iconColor('danger')
                            ->placeholder('Lokasi tidak dicantumkan.')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                Section::make('Deskripsi Laporan')
                    ->description('Uraian permasalahan yang disampaikan warga.')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        TextEntry::make('deskripsi_laporan')
                            ->hiddenLabel()
                            ->prose()
                            ->placeholder('Tidak ada deskripsi laporan.')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                Section::make('Galeri Foto')
                    ->description('Dokumentasi yang dilampirkan pada laporan.')
                    ->icon('heroicon-o-camera')
                    ->schema([
                        TextEntry::make('fotoLaporanEmpty')
                            ->hiddenLabel()
                            ->state('Belum ada foto pada laporan ini.')
                            ->visible(fn (Laporan $record): bool => $record->fotoLaporan->isEmpty()),
                        RepeatableEntry::make('fotoLaporan')
                            ->hiddenLabel()
                            ->schema([
                                ImageEntry::make('foto_path')
                                    ->hiddenLabel()
                                    ->imageWidth('100%')
                                    ->imageHeight(240)
                                    ->alt('Foto laporan'),
                            ])
                            ->grid([
                                'default' => 1,
                                'sm' => 2,
                                'lg' => 3,
                            ])
                            ->contained(false),
                    ])
                    ->collapsible()
                    ->columnSpanFull(),
                Section::make('Riwayat Tindak Lanjut')
                    ->description('Perkembangan penanganan laporan oleh petugas.')
                    ->icon('heroicon-o-clock')
                    ->schema([
                        TextEntry::make('tindakLanjutEmpty')
                            ->hiddenLabel()
                            ->state('Belum ada tindak lanjut.')
                            ->visible(fn (Laporan $record): bool => $record->tindakLanjut->isEmpty()),
                        RepeatableEntry::make('tindakLanjut')
                            ->hiddenLabel()
                            ->schema([
                                Grid::make([
                                    'default' => 1,
                                    'sm' => 2,
                                ])->schema([
                                    TextEntry::make('status')
                                        ->label('Status Penanganan')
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
                                        ->label('Waktu Pembaruan')
                                        ->dateTime('d M Y, H:i')
                                        ->icon('heroicon-o-calendar-days')
                                        ->color('gray'),
                                ]),
                                TextEntry::make('keterangan')
                                    ->label('Keterangan')
                                    ->prose()
                                    ->placeholder('Tidak ada keterangan.')
                                    ->columnSpanFull(),
                                RepeatableEntry::make('fotoTindakLanjut')
                                    ->label('Foto Tindak Lanjut')
                                    ->schema([
                                        ImageEntry::make('foto_path')
                                            ->hiddenLabel()
                                            ->imageWidth('100%')
                                            ->imageHeight(180)
                                            ->alt('Foto tindak lanjut'),
                                    ])
                                    ->grid([
                                        'default' => 1,
                                        'sm' => 2,
                                        'lg' => 3,
                                    ])
                                    ->contained(false)
                                    ->visible(fn (TindakLanjut $record): bool => $record->fotoTindakLanjut->isNotEmpty())
                                    ->columnSpanFull(),
                            ])
                            ->contained(true)
                            ->columns(1),
                    ])
                    ->collapsible()
                    ->columnSpanFull(),
                Section::make('Komentar')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->schema([
                        ViewEntry::make('id')
                            ->hiddenLabel()
                            ->view('filament.shared.entries.laporan-comments')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TableGrid::make([
                    'default' => 1,
                ])->schema([
                    ImageColumn::make('cover_photo')
                        ->label('')
                        ->getStateUsing(fn (Laporan $record): ?string => self::getPhotoPath($record->fotoLaporan->first()?->foto_path))
                        ->disk(config('filesystems.default'))
                        ->visibility(fn (?string $state): string => filled($state)
                            ? Storage::disk(config('filesystems.default'))->getVisibility($state)
                            : 'public')
                        ->alt(fn (Laporan $record): string => 'Foto laporan: '.$record->judul_laporan)
                        ->imageHeight(180)
                        ->placeholder('Belum ada foto'),
                    Stack::make([
                        TableGrid::make([
                            'default' => 2,
                        ])->schema([
                            TextColumn::make('kategoriLaporan.nama_kategori')
                                ->label('Kategori')
                                ->badge()
                                ->color('info'),
                            TextColumn::make('status_laporan')
                                ->label('Status')
                                ->badge()
                                ->formatStateUsing(fn (?string $state): string => self::formatStatus($state))
                                ->color(fn (?string $state): string => self::statusColor($state)),
                        ]),
                        TextColumn::make('judul_laporan')
                            ->label('')
                            ->weight('bold')
                            ->size('lg')
                            ->limit(70)
                            ->searchable(),
                        TextColumn::make('deskripsi_laporan')
                            ->label('')
                            ->limit(120)
                            ->color('gray'),
                        TextColumn::make('alamat')
                            ->label('Lokasi')
                            ->icon('heroicon-o-map-pin')
                            ->limit(45)
                            ->searchable(),
                        TableGrid::make([
                            'default' => 1,
                            'sm' => 2,
                        ])->schema([
                            TextColumn::make('user.name')
                                ->label('Pelapor')
                                ->icon('heroicon-o-user')
                                ->color('gray'),
                            TextColumn::make('created_at')
                                ->label('Tanggal')
                                ->since()
                                ->icon('heroicon-o-clock')
                                ->color('gray'),
                            TextColumn::make('komentar_laporan_count')
                                ->label('Komentar')
                                ->icon('heroicon-o-chat-bubble-left-right')
                                ->color('gray'),
                        ]),
                    ])->space(3),
                ]),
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
                    ->query(fn (Builder $query): Builder => $query),
            ])
            ->modifyQueryUsing(function (Builder $query, ManageLaporanWargas $livewire): Builder {
                if (($livewire->getTableFilterState('urutan')['value'] ?? null) === 'komentar') {
                    $query->reorder()
                        ->orderByDesc('komentar_laporan_count')
                        ->orderByDesc('laporans.id');
                }

                return $query;
            })
            ->filtersLayout(FiltersLayout::AboveContent)
            ->searchPlaceholder('Cari judul atau lokasi...')
            ->contentGrid([
                'default' => 1,
                'md' => 2,
                'lg' => 3,
            ])
            ->recordUrl(fn (Laporan $record): string => self::getUrl('view', [
                'record' => $record,
            ], panel: 'masyarakat'))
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

    private static function formatStatus(?string $status): string
    {
        return self::STATUS_LABELS[$status ?? ''] ?? ucfirst($status ?? '-');
    }

    private static function statusColor(?string $status): string
    {
        return self::STATUS_COLORS[$status ?? ''] ?? 'gray';
    }
}
