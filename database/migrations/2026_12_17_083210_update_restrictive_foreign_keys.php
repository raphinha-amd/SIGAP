<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('laporans', function (Blueprint $table): void {
            $table->dropForeign(['kategori_laporan_id']);
            $table->foreign('kategori_laporan_id')
                ->references('id')
                ->on('kategori_laporans')
                ->restrictOnDelete();
        });

        Schema::table('tindak_lanjuts', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });

        Schema::table('balasan_aspirasis', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('laporans', function (Blueprint $table): void {
            $table->dropForeign(['kategori_laporan_id']);
            $table->foreign('kategori_laporan_id')
                ->references('id')
                ->on('kategori_laporans')
                ->cascadeOnDelete();
        });

        Schema::table('tindak_lanjuts', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });

        Schema::table('balasan_aspirasis', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }
};
