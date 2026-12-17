<?php

namespace Tests\Feature;

use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoCleanupTest extends TestCase
{
    use DatabaseMigrations;

    public function test_deleting_a_report_removes_photos_deleted_by_database_cascade(): void
    {
        $disk = config('filesystems.default');
        Storage::fake($disk);

        $owner = $this->createUser('masyarakat');
        $petugas = $this->createUser('petugas');
        $laporan = $this->createLaporan($owner);
        $laporan->fotoLaporan()->create([
            'foto_path' => 'laporan/bukti.jpg',
        ]);
        $tindakLanjut = $laporan->tindakLanjut()->create([
            'user_id' => $petugas->getKey(),
            'status' => 'proses',
            'keterangan' => 'Pemeriksaan lapangan.',
        ]);
        $tindakLanjut->fotoTindakLanjut()->create([
            'foto_path' => 'tindak-lanjut/bukti.jpg',
        ]);
        Storage::disk($disk)->put('laporan/bukti.jpg', 'laporan');
        Storage::disk($disk)->put('tindak-lanjut/bukti.jpg', 'tindak lanjut');

        DB::transaction(fn (): ?bool => $laporan->delete());

        Storage::disk($disk)->assertMissing('laporan/bukti.jpg');
        Storage::disk($disk)->assertMissing('tindak-lanjut/bukti.jpg');
        $this->assertDatabaseMissing('foto_laporans', ['laporan_id' => $laporan->getKey()]);
        $this->assertDatabaseMissing('foto_tindak_lanjuts', ['tindak_lanjut_id' => $tindakLanjut->getKey()]);
    }

    public function test_deleting_a_follow_up_or_photo_removes_its_file(): void
    {
        $disk = config('filesystems.default');
        Storage::fake($disk);

        $owner = $this->createUser('masyarakat');
        $petugas = $this->createUser('petugas');
        $laporan = $this->createLaporan($owner);
        $tindakLanjut = $laporan->tindakLanjut()->create([
            'user_id' => $petugas->getKey(),
            'status' => 'proses',
            'keterangan' => 'Pemeriksaan lapangan.',
        ]);
        $fotoLaporan = $laporan->fotoLaporan()->create([
            'foto_path' => 'laporan/dihapus.jpg',
        ]);
        $fotoTindakLanjut = $tindakLanjut->fotoTindakLanjut()->create([
            'foto_path' => 'tindak-lanjut/dihapus.jpg',
        ]);
        $directFotoTindakLanjut = $tindakLanjut->fotoTindakLanjut()->create([
            'foto_path' => 'tindak-lanjut/dihapus-langsung.jpg',
        ]);
        Storage::disk($disk)->put($fotoLaporan->foto_path, 'laporan');
        Storage::disk($disk)->put($fotoTindakLanjut->foto_path, 'tindak lanjut');
        Storage::disk($disk)->put($directFotoTindakLanjut->foto_path, 'tindak lanjut');

        DB::transaction(function () use ($fotoLaporan, $directFotoTindakLanjut, $tindakLanjut): void {
            $fotoLaporan->delete();
            $directFotoTindakLanjut->delete();
            $tindakLanjut->delete();
        });

        Storage::disk($disk)->assertMissing('laporan/dihapus.jpg');
        Storage::disk($disk)->assertMissing('tindak-lanjut/dihapus.jpg');
        Storage::disk($disk)->assertMissing('tindak-lanjut/dihapus-langsung.jpg');
    }

    public function test_replacing_a_photo_removes_the_previous_file(): void
    {
        $disk = config('filesystems.default');
        Storage::fake($disk);

        $owner = $this->createUser('masyarakat');
        $laporan = $this->createLaporan($owner);
        $foto = $laporan->fotoLaporan()->create([
            'foto_path' => 'laporan/lama.jpg',
        ]);
        Storage::disk($disk)->put('laporan/lama.jpg', 'lama');
        Storage::disk($disk)->put('laporan/baru.jpg', 'baru');

        DB::transaction(fn (): bool => $foto->update([
            'foto_path' => 'laporan/baru.jpg',
        ]));

        Storage::disk($disk)->assertMissing('laporan/lama.jpg');
        Storage::disk($disk)->assertExists('laporan/baru.jpg');
    }

    public function test_deleting_a_user_removes_photos_from_cascaded_reports(): void
    {
        $disk = config('filesystems.default');
        Storage::fake($disk);

        $owner = $this->createUser('masyarakat');
        $laporan = $this->createLaporan($owner);
        $laporan->fotoLaporan()->create([
            'foto_path' => 'laporan/pemilik-dihapus.jpg',
        ]);
        Storage::disk($disk)->put('laporan/pemilik-dihapus.jpg', 'foto');

        DB::transaction(fn (): ?bool => $owner->delete());

        Storage::disk($disk)->assertMissing('laporan/pemilik-dihapus.jpg');
    }

    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'nik' => fake()->unique()->numerify('327200000000####'),
            'no_telp' => fake()->unique()->numerify('08120000####'),
        ]);
    }

    private function createLaporan(User $owner): Laporan
    {
        $kategori = KategoriLaporan::query()->create([
            'nama_kategori' => fake()->unique()->word(),
        ]);

        return Laporan::query()->create([
            'user_id' => $owner->getKey(),
            'kategori_laporan_id' => $kategori->getKey(),
            'judul_laporan' => 'Jalan rusak',
            'deskripsi_laporan' => 'Permukaan jalan berlubang.',
            'alamat' => 'Desa Sukamaju',
        ]);
    }
}
