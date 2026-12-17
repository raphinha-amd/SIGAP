<?php

namespace Tests\Feature;

use App\Filament\Masyarakat\Resources\Aspirasis\AspirasiResource;
use App\Filament\Masyarakat\Resources\Aspirasis\Pages\ManageAspirasis;
use App\Filament\Masyarakat\Resources\Laporans\LaporanResource;
use App\Filament\Masyarakat\Resources\Laporans\Pages\CreateLaporan;
use App\Filament\Masyarakat\Resources\Laporans\Pages\EditLaporan;
use App\Models\Aspirasi;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class MasyarakatResourceAuthorizationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_masyarakat_cannot_open_another_users_report(): void
    {
        $owner = $this->createUser('Pemilik');
        $otherUser = $this->createUser('Warga lain');
        $laporan = $this->createLaporan($owner);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();

        $this->actingAs($otherUser)
            ->get(LaporanResource::getUrl('view', ['record' => $laporan->getKey()], panel: 'masyarakat'))
            ->assertNotFound();

        $this->get(LaporanResource::getUrl('edit', ['record' => $laporan->getKey()], panel: 'masyarakat'))
            ->assertNotFound();

        $this->assertFalse(
            LaporanResource::getEloquentQuery()
                ->whereKey($laporan->getKey())
                ->exists(),
        );
        $this->assertFalse(Gate::forUser($otherUser)->allows('delete', $laporan));
    }

    public function test_masyarakat_cannot_edit_a_report_that_has_been_processed(): void
    {
        $owner = $this->createUser('Pelapor');
        $laporan = $this->createLaporan($owner, 'verifikasi');

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();

        $this->actingAs($owner)
            ->get(LaporanResource::getUrl('edit', ['record' => $laporan->getKey()], panel: 'masyarakat'))
            ->assertForbidden();
    }

    public function test_policies_limit_citizen_access_to_owned_records_and_waiting_reports(): void
    {
        $citizen = $this->createUser('Warga');
        $otherCitizen = $this->createUser('Warga lain');
        $waitingReport = $this->createLaporan($citizen);
        $processedReport = $this->createLaporan($citizen, 'proses');
        $otherReport = $this->createLaporan($otherCitizen);
        $ownedRejectedReport = $this->createLaporan($citizen, 'tolak');
        $otherRejectedReport = $this->createLaporan($otherCitizen, 'tolak');
        $ownedAspirasi = Aspirasi::query()->create([
            'user_id' => $citizen->getKey(),
            'judul_aspirasi' => 'Aspirasi sendiri',
            'isi_aspirasi' => 'Isi aspirasi.',
        ]);
        $otherAspirasi = Aspirasi::query()->create([
            'user_id' => $otherCitizen->getKey(),
            'judul_aspirasi' => 'Aspirasi warga lain',
            'isi_aspirasi' => 'Isi aspirasi.',
        ]);

        $this->assertTrue(Gate::forUser($citizen)->allows('viewAny', Laporan::class));
        $this->assertTrue(Gate::forUser($citizen)->allows('create', Laporan::class));
        $this->assertTrue(Gate::forUser($citizen)->allows('view', $waitingReport));
        $this->assertTrue(Gate::forUser($citizen)->allows('update', $waitingReport));
        $this->assertTrue(Gate::forUser($citizen)->allows('delete', $waitingReport));
        $this->assertTrue(Gate::forUser($citizen)->allows('view', $otherReport));
        $this->assertTrue(Gate::forUser($citizen)->allows('view', $ownedRejectedReport));
        $this->assertFalse(Gate::forUser($citizen)->allows('view', $otherRejectedReport));
        $this->assertFalse(Gate::forUser($citizen)->allows('delete', $otherReport));
        $this->assertFalse(Gate::forUser($citizen)->allows('update', $processedReport));
        $this->assertFalse(Gate::forUser($citizen)->allows('delete', $processedReport));
        $this->assertTrue(Gate::forUser($citizen)->allows('deleteAny', Laporan::class));

        $this->assertTrue(Gate::forUser($citizen)->allows('viewAny', Aspirasi::class));
        $this->assertTrue(Gate::forUser($citizen)->allows('create', Aspirasi::class));
        $this->assertTrue(Gate::forUser($citizen)->allows('view', $ownedAspirasi));
        $this->assertTrue(Gate::forUser($citizen)->allows('update', $ownedAspirasi));
        $this->assertTrue(Gate::forUser($citizen)->allows('delete', $ownedAspirasi));
        $this->assertFalse(Gate::forUser($citizen)->allows('view', $otherAspirasi));
        $this->assertTrue(Gate::forUser($citizen)->allows('deleteAny', Aspirasi::class));
    }

    public function test_inactive_user_cannot_access_the_masyarakat_panel(): void
    {
        $user = $this->createUser('Akun nonaktif', statusAkun: false);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();

        $this->actingAs($user)
            ->get(Dashboard::getUrl(panel: 'masyarakat'))
            ->assertForbidden();
    }

    public function test_report_creation_ignores_a_forged_user_id(): void
    {
        $owner = $this->createUser('Pelapor');
        $forgedOwner = $this->createUser('Pemilik palsu');
        $kategori = KategoriLaporan::query()->create([
            'nama_kategori' => 'Infrastruktur',
        ]);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();

        $this->actingAs($owner);

        Livewire::test(CreateLaporan::class)
            ->fillForm([
                'kategori_laporan_id' => $kategori->getKey(),
                'judul_laporan' => 'Jalan rusak',
                'deskripsi_laporan' => 'Permukaan jalan berlubang.',
                'alamat' => 'Desa Sukamaju',
                'user_id' => $forgedOwner->getKey(),
            ])
            ->set('data.user_id', $forgedOwner->getKey())
            ->call('create')
            ->assertHasNoFormErrors();

        $laporan = Laporan::query()->sole();

        $this->assertSame($owner->getKey(), $laporan->user_id);
    }

    public function test_report_edit_cannot_change_its_owner(): void
    {
        $owner = $this->createUser('Pelapor');
        $forgedOwner = $this->createUser('Pemilik palsu');
        $laporan = $this->createLaporan($owner);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();

        $this->actingAs($owner);

        Livewire::test(EditLaporan::class, ['record' => $laporan->getKey()])
            ->set('data.user_id', $forgedOwner->getKey())
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($owner->getKey(), $laporan->refresh()->user_id);
    }

    public function test_aspirasi_creation_ignores_a_forged_user_id(): void
    {
        $owner = $this->createUser('Pengirim aspirasi');
        $forgedOwner = $this->createUser('Pemilik palsu');

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();

        $this->actingAs($owner);

        Livewire::test(ManageAspirasis::class)
            ->mountAction('create')
            ->set('mountedActions.0.data.judul_aspirasi', 'Aspirasi warga')
            ->set('mountedActions.0.data.isi_aspirasi', 'Mohon perbaikan fasilitas umum.')
            ->set('mountedActions.0.data.user_id', $forgedOwner->getKey())
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $aspirasi = Aspirasi::query()->sole();

        $this->assertSame($owner->getKey(), $aspirasi->user_id);
    }

    public function test_aspirasi_edit_cannot_change_its_owner_or_access_another_users_record(): void
    {
        $owner = $this->createUser('Pengirim aspirasi');
        $otherUser = $this->createUser('Warga lain');
        $forgedOwner = $this->createUser('Pemilik palsu');
        $aspirasi = Aspirasi::query()->create([
            'user_id' => $owner->getKey(),
            'judul_aspirasi' => 'Aspirasi warga',
            'isi_aspirasi' => 'Mohon perbaikan fasilitas umum.',
        ]);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();

        $this->actingAs($owner);

        Livewire::test(ManageAspirasis::class)
            ->mountTableAction('edit', (string) $aspirasi->getKey())
            ->set('mountedActions.0.data.user_id', $forgedOwner->getKey())
            ->callMountedTableAction()
            ->assertHasNoFormErrors();

        $this->assertSame($owner->getKey(), $aspirasi->refresh()->user_id);

        $this->actingAs($otherUser);

        $this->assertFalse(
            AspirasiResource::getEloquentQuery()
                ->whereKey($aspirasi->getKey())
                ->exists(),
        );
    }

    public function test_staff_can_view_and_update_any_report(): void
    {
        $owner = $this->createUser('Pelapor');
        $petugas = $this->createUser('Petugas', role: 'petugas');
        $laporan = $this->createLaporan($owner, 'proses');

        $this->assertTrue(Gate::forUser($petugas)->allows('view', $laporan));
        $this->assertTrue(Gate::forUser($petugas)->allows('update', $laporan));
    }

    public function test_open_report_edit_denies_save_if_status_changes_before_submission(): void
    {
        $owner = $this->createUser('Pelapor');
        $laporan = $this->createLaporan($owner);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();
        $this->actingAs($owner);

        $editPage = Livewire::test(EditLaporan::class, ['record' => $laporan->getKey()]);

        $laporan->update(['status_laporan' => 'proses']);

        $editPage
            ->set('data.judul_laporan', 'Judul yang diubah')
            ->call('save')
            ->assertStatus(403);

        $this->assertSame('Jalan rusak', $laporan->refresh()->judul_laporan);
    }

    public function test_open_report_delete_denies_action_if_status_changes_before_confirmation(): void
    {
        $owner = $this->createUser('Pelapor');
        $laporan = $this->createLaporan($owner);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();
        $this->actingAs($owner);

        $deleteAction = Livewire::test(EditLaporan::class, ['record' => $laporan->getKey()])
            ->mountAction('delete');

        $laporan->update(['status_laporan' => 'proses']);

        $deleteAction
            ->callMountedAction()
            ->assertStatus(403);

        $this->assertModelExists($laporan);
    }

    private function createUser(
        string $name,
        string $role = 'masyarakat',
        bool $statusAkun = true,
    ): User {
        return User::factory()->create([
            'name' => $name,
            'email' => fake()->unique()->safeEmail(),
            'nik' => fake()->unique()->numerify('327200000000####'),
            'no_telp' => fake()->unique()->numerify('08120000####'),
            'role' => $role,
            'status_akun' => $statusAkun,
        ]);
    }

    private function createLaporan(User $owner, string $statusLaporan = 'menunggu'): Laporan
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
            'status_laporan' => $statusLaporan,
        ]);
    }
}
