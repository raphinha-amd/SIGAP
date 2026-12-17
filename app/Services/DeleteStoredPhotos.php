<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeleteStoredPhotos
{
    /**
     * @param  array<int, string|null>  $paths
     */
    public function afterCommit(array $paths): void
    {
        $paths = collect($paths)
            ->filter(fn (mixed $path): bool => is_string($path) && filled($path))
            ->unique()
            ->values()
            ->all();

        if ($paths === []) {
            return;
        }

        DB::afterCommit(function () use ($paths): void {
            if (! Storage::disk(config('filesystems.default'))->delete($paths)) {
                Log::warning('Some stored photo files could not be deleted.', [
                    'paths' => $paths,
                ]);
            }
        });
    }
}
