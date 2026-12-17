<?php

namespace Tests\Feature;

use App\Filament\Petugas\Resources\KategoriLaporans\Pages\ManageKategoriLaporans;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Aspirasi;
use App\Models\BalasanAspirasi;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeletionIntegrityNotificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_delete_failure_displays_a_notification_for_single_delete(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $this->createReplyFrom($petugas);

        $this->bootPanelAs('admin', $admin);

        Livewire::test(ManageUsers::class)
            ->mountTableAction('delete', (string) $petugas->getKey())
            ->callMountedTableAction()
            ->assertNotified('Pengguna tidak dapat dihapus');

        $this->assertModelExists($petugas);
    }

    public function test_user_bulk_delete_failure_displays_a_notification(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $this->createReplyFrom($petugas);

        $this->bootPanelAs('admin', $admin);

        Livewire::test(ManageUsers::class)
            ->mountTableBulkAction('delete', [$petugas->getKey()])
            ->callMountedTableBulkAction()
            ->assertNotified('Sebagian pengguna tidak dapat dihapus');

        $this->assertModelExists($petugas);
    }

    public function test_category_delete_failure_displays_a_notification_for_single_delete(): void
    {
        $petugas = $this->createUser('petugas');
        $category = $this->createCategoryWithReport();

        $this->bootPanelAs('petugas', $petugas);

        Livewire::test(ManageKategoriLaporans::class)
            ->mountTableAction('delete', (string) $category->getKey())
            ->callMountedTableAction()
            ->assertNotified('Kategori tidak dapat dihapus');

        $this->assertModelExists($category);
    }

    public function test_category_bulk_delete_failure_displays_a_notification(): void
    {
        $petugas = $this->createUser('petugas');
        $category = $this->createCategoryWithReport();

        $this->bootPanelAs('petugas', $petugas);

        Livewire::test(ManageKategoriLaporans::class)
            ->mountTableBulkAction('delete', [$category->getKey()])
            ->callMountedTableBulkAction()
            ->assertNotified('Sebagian kategori tidak dapat dihapus');

        $this->assertModelExists($category);
    }

    private function bootPanelAs(string $panelId, User $user): void
    {
        Filament::setCurrentPanel($panelId);
        Filament::bootCurrentPanel();
        $this->actingAs($user);
    }

    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    private function createReplyFrom(User $petugas): BalasanAspirasi
    {
        $owner = $this->createUser('masyarakat');
        $aspirasi = Aspirasi::query()->create([
            'user_id' => $owner->getKey(),
            'judul_aspirasi' => 'Aspirasi warga',
            'isi_aspirasi' => 'Mohon perbaikan fasilitas umum.',
        ]);

        return BalasanAspirasi::query()->create([
            'aspirasi_id' => $aspirasi->getKey(),
            'user_id' => $petugas->getKey(),
            'isi_balasan' => 'Aspirasi sedang ditindaklanjuti.',
        ]);
    }

    private function createCategoryWithReport(): KategoriLaporan
    {
        $owner = $this->createUser('masyarakat');
        $category = KategoriLaporan::query()->create([
            'nama_kategori' => fake()->unique()->word(),
        ]);

        Laporan::query()->create([
            'user_id' => $owner->getKey(),
            'kategori_laporan_id' => $category->getKey(),
            'judul_laporan' => 'Jalan rusak',
            'deskripsi_laporan' => 'Permukaan jalan berlubang.',
            'alamat' => 'Desa Sukamaju',
        ]);

        return $category;
    }
}
