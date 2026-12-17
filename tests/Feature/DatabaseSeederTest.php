<?php

namespace Tests\Feature;

use App\Models\Aspirasi;
use App\Models\BalasanAspirasi;
use App\Models\FotoLaporan;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\TindakLanjut;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_the_requested_users_and_categories(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, User::query()->count());
        $this->assertSame(1, User::query()->where('role', 'admin')->count());
        $this->assertSame(2, User::query()->where('role', 'petugas')->count());
        $this->assertSame(7, User::query()->where('role', 'masyarakat')->count());
        $this->assertSame(5, KategoriLaporan::query()->count());
    }

    public function test_seeder_creates_reports_with_responses_photos_and_applicable_follow_ups(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(100, Laporan::query()->count());
        $this->assertSame(5, Laporan::query()->distinct()->count('status_laporan'));
        $this->assertSame(100, Laporan::query()->whereNotNull('catatan_petugas')->count());
        $this->assertSame(100, FotoLaporan::query()->count());

        $fotoPaths = FotoLaporan::query()->distinct()->orderBy('foto_path')->pluck('foto_path')->all();
        $expectedFotoPaths = [
            'WQ4Ak1MFWwo13F0QDdrMmHlDO2MNgIr2etCK4VEO.jpg',
            'nI30zwIKAKNoxoBYk0lO51CUAyX9gkEpFpQpkbzG.jpg',
        ];

        $this->assertSame($expectedFotoPaths, $fotoPaths);
        $this->assertTrue(Storage::disk('local')->exists($expectedFotoPaths[0]));
        $this->assertTrue(Storage::disk('local')->exists($expectedFotoPaths[1]));
        $this->assertSame(60, TindakLanjut::query()->count());
        $this->assertSame(20, TindakLanjut::query()->where('status', 'proses')->count());
        $this->assertSame(20, TindakLanjut::query()->where('status', 'batal')->count());
        $this->assertSame(20, TindakLanjut::query()->where('status', 'selesai')->count());
        $this->assertSame(
            60,
            TindakLanjut::query()->whereHas('user', fn ($query) => $query->where('role', 'petugas'))->count(),
        );
    }

    public function test_seeder_creates_unique_aspirations_with_petugas_replies(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(100, Aspirasi::query()->count());
        $this->assertSame(100, Aspirasi::query()->distinct()->count('judul_aspirasi'));
        $this->assertSame(100, BalasanAspirasi::query()->count());
        $this->assertSame(
            100,
            BalasanAspirasi::query()->whereHas('user', fn ($query) => $query->where('role', 'petugas'))->count(),
        );
    }

    public function test_seeder_can_run_again_without_duplicating_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, User::query()->count());
        $this->assertSame(5, KategoriLaporan::query()->count());
        $this->assertSame(100, Laporan::query()->count());
        $this->assertSame(100, FotoLaporan::query()->count());
        $this->assertSame(60, TindakLanjut::query()->count());
        $this->assertSame(100, Aspirasi::query()->count());
        $this->assertSame(100, BalasanAspirasi::query()->count());
    }

    public function test_seeder_does_not_create_default_accounts_in_production(): void
    {
        $this->app['env'] = 'production';

        app(DatabaseSeeder::class)->run();

        $this->assertDatabaseCount('users', 0);
    }
}
