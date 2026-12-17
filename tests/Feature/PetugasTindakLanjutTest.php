<?php

namespace Tests\Feature;

use App\Filament\Petugas\Pages\KelolaLaporan;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\TindakLanjut;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PetugasTindakLanjutTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_petugas_can_add_a_follow_up_with_multiple_photos(): void
    {
        ['petugas' => $petugas, 'laporan' => $laporan] = $this->createPetugasAndLaporan();
        $disk = config('filesystems.default');
        Storage::fake($disk);

        Filament::setCurrentPanel('petugas');
        Filament::bootCurrentPanel();
        $this->actingAs($petugas);

        Livewire::test(KelolaLaporan::class, ['record' => $laporan->getKey()])
            ->mountTableAction('tambahTindakLanjut')
            ->set('mountedActions.0.data.foto_paths', [
                'foto-jalan' => ['foto_path' => null],
                'hasil-perbaikan' => ['foto_path' => null],
            ])
            ->set(
                'mountedActions.0.data.foto_paths.foto-jalan.foto_path',
                UploadedFile::fake()->image('bukti-jalan.jpg', 1200, 800),
            )
            ->set(
                'mountedActions.0.data.foto_paths.hasil-perbaikan.foto_path',
                UploadedFile::fake()->image('hasil-perbaikan.jpg', 1200, 800),
            )
            ->set('mountedActions.0.data.keterangan', 'Jalan telah diperbaiki.')
            ->set('mountedActions.0.data.status', 'selesai')
            ->callMountedTableAction()
            ->assertHasNoFormErrors();

        $tindakLanjut = TindakLanjut::query()->sole();

        $this->assertSame('Jalan telah diperbaiki.', $tindakLanjut->keterangan);
        $this->assertSame('selesai', $tindakLanjut->status);
        $this->assertSame($petugas->getKey(), $tindakLanjut->user_id);
        $this->assertCount(2, $tindakLanjut->fotoTindakLanjut);
        $this->assertDatabaseHas('laporans', [
            'id' => $laporan->getKey(),
            'status_laporan' => 'selesai',
        ]);

        foreach ($tindakLanjut->fotoTindakLanjut as $foto) {
            $this->assertModelExists($foto);
            Storage::disk($disk)->assertExists($foto->foto_path);
        }

        $this->assertDatabaseCount('foto_tindak_lanjuts', 2);
    }

    public function test_petugas_cannot_add_a_non_image_as_follow_up_evidence(): void
    {
        ['petugas' => $petugas, 'laporan' => $laporan] = $this->createPetugasAndLaporan();
        Storage::fake(config('filesystems.default'));

        Filament::setCurrentPanel('petugas');
        Filament::bootCurrentPanel();
        $this->actingAs($petugas);

        Livewire::test(KelolaLaporan::class, ['record' => $laporan->getKey()])
            ->mountTableAction('tambahTindakLanjut')
            ->set('mountedActions.0.data.foto_paths', [
                'bukti' => ['foto_path' => null],
            ])
            ->set(
                'mountedActions.0.data.foto_paths.bukti.foto_path',
                UploadedFile::fake()->create('bukti.txt', 1, 'text/plain'),
            )
            ->set('mountedActions.0.data.keterangan', 'Pemeriksaan lapangan.')
            ->set('mountedActions.0.data.status', 'proses')
            ->callMountedTableAction()
            ->assertHasFormErrors(['foto_paths.bukti.foto_path']);

        $this->assertDatabaseCount('tindak_lanjuts', 0);
        $this->assertDatabaseCount('foto_tindak_lanjuts', 0);
    }

    public function test_petugas_can_replace_and_remove_follow_up_photos(): void
    {
        ['petugas' => $petugas, 'laporan' => $laporan] = $this->createPetugasAndLaporan();
        $disk = config('filesystems.default');
        Storage::fake($disk);

        $tindakLanjut = $laporan->tindakLanjut()->create([
            'user_id' => $petugas->getKey(),
            'keterangan' => 'Pemeriksaan lapangan.',
            'status' => 'proses',
        ]);
        $retainedPhoto = $tindakLanjut->fotoTindakLanjut()->create([
            'foto_path' => 'tindak-lanjut/retained.jpg',
        ]);
        $removedPhoto = $tindakLanjut->fotoTindakLanjut()->create([
            'foto_path' => 'tindak-lanjut/removed.jpg',
        ]);
        Storage::disk($disk)->put($retainedPhoto->foto_path, 'retained');
        Storage::disk($disk)->put($removedPhoto->foto_path, 'removed');

        Filament::setCurrentPanel('petugas');
        Filament::bootCurrentPanel();
        $this->actingAs($petugas);

        Livewire::test(KelolaLaporan::class, ['record' => $laporan->getKey()])
            ->mountTableAction('editTindakLanjut', $tindakLanjut->getKey())
            ->set('mountedActions.0.data.fotoTindakLanjut', [
                'retained' => [
                    'id' => $retainedPhoto->getKey(),
                    'foto_path' => $retainedPhoto->foto_path,
                ],
                'new' => [
                    'foto_path' => null,
                ],
            ])
            ->set(
                'mountedActions.0.data.fotoTindakLanjut.new.foto_path',
                UploadedFile::fake()->image('tambahan.jpg', 1200, 800),
            )
            ->callMountedTableAction()
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('foto_tindak_lanjuts', 2);
        $this->assertDatabaseHas('foto_tindak_lanjuts', [
            'id' => $retainedPhoto->getKey(),
            'foto_path' => $retainedPhoto->foto_path,
        ]);
        $this->assertDatabaseMissing('foto_tindak_lanjuts', [
            'id' => $removedPhoto->getKey(),
        ]);
        Storage::disk($disk)->assertExists($retainedPhoto->foto_path);
        Storage::disk($disk)->assertMissing($removedPhoto->foto_path);

        $newPhoto = $tindakLanjut->fotoTindakLanjut()
            ->where('id', '<>', $retainedPhoto->getKey())
            ->sole();

        Storage::disk($disk)->assertExists($newPhoto->foto_path);
    }

    public function test_petugas_can_open_follow_up_photos_in_a_carousel_modal(): void
    {
        ['petugas' => $petugas, 'laporan' => $laporan] = $this->createPetugasAndLaporan();
        $disk = config('filesystems.default');
        Storage::fake($disk);

        $tindakLanjut = $laporan->tindakLanjut()->create([
            'user_id' => $petugas->getKey(),
            'keterangan' => 'Pemeriksaan lapangan.',
            'status' => 'proses',
        ]);
        $tindakLanjut->fotoTindakLanjut()->createMany([
            ['foto_path' => 'tindak-lanjut/foto-1.jpg'],
            ['foto_path' => 'tindak-lanjut/foto-2.jpg'],
        ]);
        Storage::disk($disk)->put('tindak-lanjut/foto-1.jpg', 'foto-1');
        Storage::disk($disk)->put('tindak-lanjut/foto-2.jpg', 'foto-2');

        Filament::setCurrentPanel('petugas');
        Filament::bootCurrentPanel();
        $this->actingAs($petugas);

        Livewire::test(KelolaLaporan::class, ['record' => $laporan->getKey()])
            ->assertTableActionVisible('lihatFoto', (string) $tindakLanjut->getKey())
            ->mountTableAction('lihatFoto', (string) $tindakLanjut->getKey())
            ->assertSee('Foto tindak lanjut 1')
            ->assertSee('Foto tindak lanjut 2')
            ->assertSee('Foto berikutnya');
    }

    /**
     * @return array{petugas: User, laporan: Laporan}
     */
    private function createPetugasAndLaporan(): array
    {
        $petugas = User::query()->create([
            'name' => 'Petugas SIGAP',
            'email' => 'petugas@example.com',
            'nik' => '3272000000000001',
            'no_telp' => '081200000001',
            'password' => 'password',
            'role' => 'petugas',
        ]);

        $pelapor = User::query()->create([
            'name' => 'Pelapor SIGAP',
            'email' => 'pelapor@example.com',
            'nik' => '3272000000000002',
            'no_telp' => '081200000002',
            'password' => 'password',
            'role' => 'masyarakat',
        ]);

        $kategori = KategoriLaporan::query()->create([
            'nama_kategori' => 'Infrastruktur',
        ]);

        $laporan = Laporan::query()->create([
            'user_id' => $pelapor->getKey(),
            'kategori_laporan_id' => $kategori->getKey(),
            'judul_laporan' => 'Jalan rusak',
            'deskripsi_laporan' => 'Permukaan jalan berlubang.',
            'alamat' => 'Desa Sukamaju',
            'status_laporan' => 'verifikasi',
        ]);

        return [
            'petugas' => $petugas,
            'laporan' => $laporan,
        ];
    }
}
