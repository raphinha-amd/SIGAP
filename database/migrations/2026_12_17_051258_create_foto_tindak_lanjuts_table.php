<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('foto_tindak_lanjuts')) {
            Schema::create('foto_tindak_lanjuts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tindak_lanjut_id')->constrained()->cascadeOnDelete();
                $table->string('foto_path');
                $table->timestamps();
            });
        }

        if (Schema::hasColumn('tindak_lanjuts', 'foto_path')) {
            DB::table('tindak_lanjuts')
                ->whereNotNull('foto_path')
                ->where('foto_path', '<>', '')
                ->orderBy('id')
                ->chunkById(500, function ($tindakLanjuts): void {
                    $timestamp = now();

                    DB::table('foto_tindak_lanjuts')->insert(
                        $tindakLanjuts->map(fn (object $tindakLanjut): array => [
                            'tindak_lanjut_id' => $tindakLanjut->id,
                            'foto_path' => $tindakLanjut->foto_path,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ])->all(),
                    );
                });

            Schema::table('tindak_lanjuts', function (Blueprint $table): void {
                $table->dropColumn('foto_path');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tindak_lanjuts', function (Blueprint $table): void {
            $table->string('foto_path')->nullable();
        });

        DB::table('foto_tindak_lanjuts')
            ->orderBy('id')
            ->chunkById(500, function ($fotos): void {
                foreach ($fotos as $foto) {
                    DB::table('tindak_lanjuts')
                        ->where('id', $foto->tindak_lanjut_id)
                        ->whereNull('foto_path')
                        ->update(['foto_path' => $foto->foto_path]);
                }
            });

        Schema::dropIfExists('foto_tindak_lanjuts');
    }
};
