<x-filament::section icon="heroicon-o-chat-bubble-left-right" icon-color="primary">
    <x-slot name="heading">
        Komentar Laporan
    </x-slot>

    <x-slot name="description">
        Diskusikan perkembangan laporan ini dengan warga dan petugas.
    </x-slot>

    <x-slot name="afterHeader">
        <x-filament::badge color="gray" icon="heroicon-m-chat-bubble-left-right">
            {{ $comments->count() }} komentar
        </x-filament::badge>
    </x-slot>

    <div class="space-y-6">
        {{-- @if ($canComment)
            <form wire:submit="submit" x-data="{ count: @js(mb_strlen($isi)) }" class="space-y-4">
                <label for="laporan-comment" class="sr-only">Tulis komentar</label>

                <x-filament::input.wrapper :valid="!$errors->has('isi')">
                    <div class="fi-fo-textarea">
                        <textarea id="laporan-comment" wire:model="isi" x-on:input="count = $el.value.length" rows="4" maxlength="1000"
                            required class="min-h-28 resize-y" placeholder="Tulis tanggapan atau perkembangan terbaru..."></textarea>
                    </div>
                </x-filament::input.wrapper>

                @error('isi')
                    <p role="alert"
                        class="flex items-center gap-1.5 text-sm font-medium text-danger-600 dark:text-danger-400">
                        <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4 shrink-0" />
                        {{ $message }}
                    </p>
                @enderror

                <div class="my-4 flex flex-col items-start gap-3">
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        <span x-text="count" class="font-medium text-gray-700 dark:text-gray-200"></span>
                        /1000 karakter
                    </span>

                    <x-filament::button type="submit" size="sm" icon="heroicon-m-paper-airplane"
                        wire:loading.attr="disabled">
                        Kirim komentar
                    </x-filament::button>
                </div>
            </form>
        @endif --}}
        @if ($canComment)
            <form wire:submit="submit" x-data="{ count: @js(mb_strlen($isi)) }"
                style="display: flex; flex-direction: column; gap: 0.75rem;">
                <label for="laporan-comment" class="sr-only">Tulis komentar</label>

                <x-filament::input.wrapper :valid="!$errors->has('isi')">
                    <div class="fi-fo-textarea">
                        <textarea id="laporan-comment" wire:model="isi" x-on:input="count = $el.value.length" rows="4" maxlength="1000"
                            required class="min-h-28 resize-y" placeholder="Tulis tanggapan atau perkembangan terbaru..."></textarea>
                    </div>
                </x-filament::input.wrapper>

                @error('isi')
                    <p role="alert"
                        class="flex items-center gap-1.5 text-sm font-medium text-danger-600 dark:text-danger-400">
                        <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4 shrink-0" />
                        {{ $message }}
                    </p>
                @enderror

                {{-- Penghitung karakter di atas, tombol di bawah dengan margin atas & bawah --}}
                <div
                    style="display: flex; flex-direction: column; align-items: flex-start; gap: 0.75rem; margin-top: 0.5rem; margin-bottom: 1rem;">
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        <span x-text="count" class="font-medium text-gray-700 dark:text-gray-200"></span>
                        /1000 karakter
                    </span>

                    <x-filament::button type="submit" size="sm" icon="heroicon-m-paper-airplane"
                        wire:loading.attr="disabled">
                        Kirim komentar
                    </x-filament::button>
                </div>
            </form>
        @endif

        @if ($comments->isEmpty())
            <x-filament::empty-state icon="heroicon-o-chat-bubble-bottom-center-text" icon-color="gray">
                <x-slot name="heading">
                    Belum ada komentar
                </x-slot>

                <x-slot name="description">
                    Jadilah yang pertama memberikan tanggapan atau informasi tambahan terkait laporan ini.
                </x-slot>
            </x-filament::empty-state>
        @else
            <div style="display: flex; flex-direction: column; gap: 1rem; margin-top: 1rem; margin-bottom: 1rem;">
                @foreach ($comments as $comment)
                    @php
                        $isPetugas = $comment->user->role === 'petugas';
                    @endphp

                    <div wire:key="laporan-comment-{{ $comment->getKey() }}">
                        <x-filament::section :compact="true" :secondary="!$isPetugas" :icon="$isPetugas ? 'heroicon-o-shield-check' : 'heroicon-o-user'" :icon-color="$isPetugas ? 'primary' : 'gray'">
                            <x-slot name="heading">
                                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                                    <span>{{ $comment->user->name }}</span>
                                    <x-filament::badge :color="$isPetugas ? 'primary' : 'gray'" size="sm">
                                        {{ $isPetugas ? 'Petugas' : 'Pelapor' }}
                                    </x-filament::badge>
                                </div>
                            </x-slot>

                            <x-slot name="afterHeader">
                                <time datetime="{{ $comment->created_at->toIso8601String() }}"
                                    title="{{ $comment->created_at->translatedFormat('d F Y, H:i') }}"
                                    class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $comment->created_at->diffForHumans() }}
                                </time>
                            </x-slot>

                            @if ($editingCommentId === $comment->getKey())
                                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                    <x-filament::input.wrapper :valid="!$errors->has('editIsi')">
                                        <div class="fi-fo-textarea">
                                            <textarea wire:model="editIsi" rows="3" maxlength="1000" required class="min-h-24 resize-y"></textarea>
                                        </div>
                                    </x-filament::input.wrapper>

                                    @error('editIsi')
                                        <p role="alert"
                                            class="flex items-center gap-1.5 text-sm font-medium text-danger-600 dark:text-danger-400">
                                            <x-filament::icon icon="heroicon-m-exclamation-circle"
                                                class="size-4 shrink-0" />
                                            {{ $message }}
                                        </p>
                                    @enderror

                                    <div
                                        style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 0.5rem;">
                                        <x-filament::button size="sm" icon="heroicon-m-check"
                                            wire:click="saveEdit">
                                            Simpan perubahan
                                        </x-filament::button>

                                        <x-filament::button size="sm" color="gray" wire:click="cancelEditing">
                                            Batal
                                        </x-filament::button>
                                    </div>
                                </div>
                            @else
                                <p class="whitespace-pre-line break-words text-sm leading-6 text-gray-700 dark:text-gray-300"
                                    style="margin-top: 0.25rem; margin-bottom: 0.25rem;">
                                    {{ $comment->isi }}
                                </p>
                            @endif

                            @if (
                                $editingCommentId !== $comment->getKey() &&
                                    (auth()->user()?->can('update', $comment) || auth()->user()?->can('delete', $comment)))
                                <div class="border-t border-gray-200 dark:border-gray-700"
                                    style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 1rem; padding-top: 0.75rem;">
                                    @can('update', $comment)
                                        <x-filament::button size="sm" color="gray" outlined
                                            icon="heroicon-m-pencil-square"
                                            wire:click="startEditing({{ $comment->getKey() }})">
                                            Edit
                                        </x-filament::button>
                                    @endcan

                                    @can('delete', $comment)
                                        <x-filament::button size="sm" color="danger" outlined icon="heroicon-m-trash"
                                            wire:click="deleteComment({{ $comment->getKey() }})"
                                            wire:confirm="Hapus komentar ini?">
                                            Hapus
                                        </x-filament::button>
                                    @endcan
                                </div>
                            @endif
                        </x-filament::section>
                    </div>
                @endforeach
            </div>

            @if ($hasMoreComments)
                <div class="flex justify-center">
                    <x-filament::button color="gray" size="sm" icon="heroicon-m-arrow-down" wire:click="loadMore"
                        wire:loading.attr="disabled">
                        Muat lebih banyak
                    </x-filament::button>
                </div>
            @endif
        @endif
    </div>
</x-filament::section>
