<div class="space-y-5">
    <div>
        <h3 class="text-lg font-semibold text-gray-950 dark:text-white">Komentar Laporan</h3>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Diskusikan laporan ini dengan warga dan petugas.
        </p>
    </div>

    @if ($canComment)
        <form wire:submit="submit" class="space-y-3">
            <label for="laporan-comment" class="sr-only">Tulis komentar</label>
            <textarea
                id="laporan-comment"
                wire:model="isi"
                rows="3"
                maxlength="1000"
                required
                class="w-full rounded-xl border-gray-300 bg-white text-gray-950 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                placeholder="Tulis komentar (maksimal 1000 karakter)..."
            ></textarea>
            @error('isi')
                <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-o-paper-airplane">
                    Kirim komentar
                </x-filament::button>
            </div>
        </form>
    @endif

    @if ($comments->isEmpty())
        <p class="rounded-xl border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-600 dark:border-gray-700 dark:text-gray-400">
            Belum ada komentar pada laporan ini.
        </p>
    @else
        <div class="space-y-4">
            @foreach ($comments as $comment)
                <article wire:key="laporan-comment-{{ $comment->getKey() }}" class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-start gap-3">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-50 text-sm font-semibold text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                            {{ collect(explode(' ', trim($comment->user->name)))->filter()->take(2)->map(fn (string $part): string => mb_substr($part, 0, 1))->implode('') }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium text-gray-950 dark:text-white">{{ $comment->user->name }}</span>
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    {{ $comment->user->role === 'petugas' ? 'Petugas' : 'Pelapor' }}
                                </span>
                                <time datetime="{{ $comment->created_at->toIso8601String() }}" class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $comment->created_at->diffForHumans() }}
                                </time>
                            </div>

                            @if ($editingCommentId === $comment->getKey())
                                <div class="mt-3 space-y-3">
                                    <textarea
                                        wire:model="editIsi"
                                        rows="3"
                                        maxlength="1000"
                                        required
                                        class="w-full rounded-xl border-gray-300 bg-white text-gray-950 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                    ></textarea>
                                    @error('editIsi')
                                        <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                    @enderror
                                    <div class="flex flex-wrap gap-2">
                                        <x-filament::button size="sm" wire:click="saveEdit">
                                            Simpan
                                        </x-filament::button>
                                        <x-filament::button size="sm" color="gray" wire:click="cancelEditing">
                                            Batal
                                        </x-filament::button>
                                    </div>
                                </div>
                            @else
                                <p class="mt-2 whitespace-pre-line break-words text-sm text-gray-700 dark:text-gray-300">{{ $comment->isi }}</p>
                            @endif

                            @if (auth()->user()?->can('update', $comment) || auth()->user()?->can('delete', $comment))
                                <div class="mt-3 flex flex-wrap gap-3">
                                    @can('update', $comment)
                                        <button type="button" wire:click="startEditing({{ $comment->getKey() }})" class="text-sm font-medium text-primary-700 hover:text-primary-600 dark:text-primary-400">
                                            Edit
                                        </button>
                                    @endcan
                                    @can('delete', $comment)
                                        <button type="button" wire:click="deleteComment({{ $comment->getKey() }})" wire:confirm="Hapus komentar ini?" class="text-sm font-medium text-danger-700 hover:text-danger-600 dark:text-danger-400">
                                            Hapus
                                        </button>
                                    @endcan
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($hasMoreComments)
            <div class="flex justify-center">
                <x-filament::button color="gray" wire:click="loadMore">
                    Muat lebih banyak
                </x-filament::button>
            </div>
        @endif
    @endif
</div>
