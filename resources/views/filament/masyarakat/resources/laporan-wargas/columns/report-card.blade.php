@php
    $cover = $record->fotoLaporan->first();
    $coverUrl = $cover
        ? \App\Filament\Masyarakat\Resources\LaporanWargas\LaporanWargaResource::getPhotoUrl($cover->foto_path)
        : null;

    $statusLabel = match ($record->status_laporan) {
        'menunggu' => 'Menunggu Verifikasi',
        'verifikasi' => 'Sedang Diverifikasi',
        'proses' => 'Sedang Diproses',
        'selesai' => 'Selesai',
        default => ucfirst($record->status_laporan),
    };

    $statusClass = match ($record->status_laporan) {
        'menunggu' => 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-100',
        'verifikasi' => 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-200',
        'proses' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
        'selesai' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
        default => 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-100',
    };
@endphp

<a
    href="{{ \App\Filament\Masyarakat\Resources\LaporanWargas\LaporanWargaResource::getUrl('view', ['record' => $record], panel: 'masyarakat') }}"
    aria-label="Lihat laporan: {{ $record->judul_laporan }}"
    class="group flex h-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-gray-800 dark:bg-gray-900"
>
    <div class="relative aspect-[16/9] overflow-hidden bg-gray-100 dark:bg-gray-800">
        @if ($coverUrl)
            <img
                src="{{ $coverUrl }}"
                alt="Foto laporan: {{ $record->judul_laporan }}"
                loading="lazy"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
            >
        @else
            <div class="flex h-full flex-col items-center justify-center gap-2 text-gray-500 dark:text-gray-400">
                <x-filament::icon icon="heroicon-o-photo" class="h-10 w-10" />
                <span class="text-sm font-medium">Belum ada foto</span>
            </div>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-4 p-5">
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-800 dark:bg-primary-950 dark:text-primary-200">
                {{ $record->kategoriLaporan->nama_kategori }}
            </span>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                {{ $statusLabel }}
            </span>
        </div>

        <div class="space-y-2">
            <h2 class="line-clamp-2 text-lg font-semibold leading-snug text-gray-950 transition group-hover:text-primary-700 dark:text-white dark:group-hover:text-primary-300">
                {{ $record->judul_laporan }}
            </h2>
            <p class="line-clamp-2 text-sm leading-6 text-gray-600 dark:text-gray-400">
                {{ $record->deskripsi_laporan }}
            </p>
        </div>

        <div class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-4 text-xs text-gray-600 dark:border-gray-800 dark:text-gray-400">
            <span class="inline-flex min-w-0 items-center gap-2">
                <x-filament::icon icon="heroicon-o-user" class="h-4 w-4 shrink-0" />
                <span class="truncate">{{ $record->user->name }}</span>
            </span>
            <time datetime="{{ $record->created_at->toIso8601String() }}">
                {{ $record->created_at->diffForHumans() }}
            </time>
        </div>

        <div class="inline-flex items-center gap-2 text-sm font-medium text-primary-700 dark:text-primary-300">
            <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="h-4 w-4" />
            <span>{{ $record->komentar_laporan_count }} komentar</span>
        </div>
    </div>
</a>
