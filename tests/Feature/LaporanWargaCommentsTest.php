<?php

namespace Tests\Feature;

use App\Filament\Masyarakat\Resources\Laporans\Pages\ViewLaporan;
use App\Filament\Masyarakat\Resources\LaporanWargas\LaporanWargaResource;
use App\Filament\Masyarakat\Resources\LaporanWargas\Pages\ManageLaporanWargas;
use App\Filament\Masyarakat\Resources\LaporanWargas\Pages\ViewLaporanWarga;
use App\Filament\Petugas\Pages\KelolaLaporan;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Livewire\LaporanComments;
use App\Models\KategoriLaporan;
use App\Models\KomentarLaporan;
use App\Models\Laporan;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class LaporanWargaCommentsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_citizen_can_view_and_comment_on_non_rejected_reports_without_private_contact_data(): void
    {
        $owner = $this->createUser('Pelapor');
        $citizen = $this->createUser('Warga lain');
        $report = $this->createReport($owner);
        $rejectedReport = $this->createReport($owner, 'tolak', 'Laporan ditolak');

        $this->bootPanelAs('masyarakat', $citizen);

        $this->get(LaporanWargaResource::getUrl('index', panel: 'masyarakat'))
            ->assertOk();

        $detailUrl = LaporanWargaResource::getUrl('view', [
            'record' => $report->getKey(),
        ], panel: 'masyarakat');

        Livewire::test(ManageLaporanWargas::class)
            ->assertSee($report->judul_laporan)
            ->assertDontSee($rejectedReport->judul_laporan)
            ->assertSee('Belum ada foto')
            ->assertSee($detailUrl, false);

        $this->get($detailUrl)
            ->assertOk();

        Livewire::test(ViewLaporanWarga::class, ['record' => $report->getKey()])
            ->assertSee($report->deskripsi_laporan)
            ->assertSee($report->alamat)
            ->assertSee($owner->name)
            ->assertDontSee($owner->nik)
            ->assertDontSee($owner->email)
            ->assertDontSee($owner->no_telp)
            ->assertSee('Komentar Laporan');

        Livewire::test(LaporanComments::class, ['laporanId' => $report->getKey()])
            ->set('isi', 'Mohon segera ditindaklanjuti.')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('komentar_laporans', [
            'laporan_id' => $report->getKey(),
            'user_id' => $citizen->getKey(),
            'isi' => 'Mohon segera ditindaklanjuti.',
        ]);
    }

    public function test_comment_content_is_validated_and_rendered_as_escaped_text(): void
    {
        $owner = $this->createUser('Pelapor');
        $citizen = $this->createUser('Warga');
        $report = $this->createReport($owner);
        $this->bootPanelAs('masyarakat', $citizen);

        $comments = Livewire::test(LaporanComments::class, ['laporanId' => $report->getKey()])
            ->assertSee('Komentar Laporan')
            ->assertSee('Belum ada komentar');

        $comments
            ->set('isi', '')
            ->call('submit')
            ->assertHasErrors(['isi' => 'required'])
            ->assertSee('Komentar wajib diisi.');

        $comments
            ->set('isi', str_repeat('x', 1001))
            ->call('submit')
            ->assertHasErrors(['isi' => 'max'])
            ->assertSee('Komentar maksimal 1000 karakter.');

        $comments
            ->set('isi', '<script>alert(1)</script>')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>', false);

        $this->assertDatabaseHas('komentar_laporans', [
            'laporan_id' => $report->getKey(),
            'user_id' => $citizen->getKey(),
            'isi' => '<script>alert(1)</script>',
        ]);
    }

    public function test_citizen_can_comment_on_their_own_report_but_not_another_citizens_rejected_report(): void
    {
        $owner = $this->createUser('Pemilik');
        $otherOwner = $this->createUser('Pemilik laporan ditolak');
        $ownReport = $this->createReport($owner);
        $rejectedReport = $this->createReport($otherOwner, 'tolak', 'Laporan ditolak');
        $this->bootPanelAs('masyarakat', $owner);

        Livewire::test(LaporanComments::class, ['laporanId' => $ownReport->getKey()])
            ->set('isi', 'Komentar pada laporan sendiri.')
            ->call('submit')
            ->assertHasNoErrors();

        Livewire::test(LaporanComments::class, ['laporanId' => $rejectedReport->getKey()])
            ->assertStatus(403);

        $this->assertDatabaseHas('komentar_laporans', [
            'laporan_id' => $ownReport->getKey(),
            'user_id' => $owner->getKey(),
        ]);
        $this->assertDatabaseMissing('komentar_laporans', [
            'laporan_id' => $rejectedReport->getKey(),
        ]);
    }

    public function test_a_user_can_create_at_most_five_comments_per_minute(): void
    {
        $owner = $this->createUser('Pelapor');
        $citizen = $this->createUser('Warga');
        $report = $this->createReport($owner);
        $this->bootPanelAs('masyarakat', $citizen);
        RateLimiter::clear('komentar-laporan:'.$citizen->getKey());

        $comments = Livewire::test(LaporanComments::class, ['laporanId' => $report->getKey()]);

        for ($number = 1; $number <= 5; $number++) {
            $comments
                ->set('isi', "Komentar {$number}")
                ->call('submit')
                ->assertHasNoErrors();
        }

        $comments
            ->set('isi', 'Komentar keenam')
            ->call('submit')
            ->assertHasErrors('isi')
            ->assertSee('Maksimal 5 komentar per menit. Silakan coba lagi sebentar.');

        $this->assertDatabaseCount('komentar_laporans', 5);
    }

    public function test_citizens_can_only_edit_or_delete_their_own_comments_while_staff_can_delete_any_comment(): void
    {
        $owner = $this->createUser('Pelapor');
        $commenter = $this->createUser('Pengomentar');
        $otherCitizen = $this->createUser('Warga lain');
        $petugas = $this->createUser('Petugas', 'petugas');
        $report = $this->createReport($owner);
        $comment = $this->createComment($report, $commenter, 'Komentar awal');

        $this->bootPanelAs('masyarakat', $otherCitizen);

        Livewire::test(LaporanComments::class, ['laporanId' => $report->getKey()])
            ->set('editingCommentId', $comment->getKey())
            ->set('editIsi', 'Komentar diubah oleh orang lain')
            ->call('saveEdit')
            ->assertStatus(403);

        Livewire::test(LaporanComments::class, ['laporanId' => $report->getKey()])
            ->call('deleteComment', $comment->getKey())
            ->assertStatus(403);

        $this->assertSame('Komentar awal', $comment->refresh()->isi);

        $this->actingAs($commenter);

        Livewire::test(LaporanComments::class, ['laporanId' => $report->getKey()])
            ->call('startEditing', $comment->getKey())
            ->set('editIsi', 'Komentar milik sendiri')
            ->call('saveEdit')
            ->assertHasNoErrors();

        $this->assertSame('Komentar milik sendiri', $comment->refresh()->isi);

        $this->bootPanelAs('petugas', $petugas);

        Livewire::test(LaporanComments::class, ['laporanId' => $report->getKey()])
            ->set('isi', 'Laporan sedang ditindaklanjuti.')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('komentar_laporans', [
            'laporan_id' => $report->getKey(),
            'user_id' => $petugas->getKey(),
            'isi' => 'Laporan sedang ditindaklanjuti.',
        ]);

        Livewire::test(LaporanComments::class, ['laporanId' => $report->getKey()])
            ->call('deleteComment', $comment->getKey())
            ->assertHasNoErrors();

        $this->assertModelMissing($comment);
    }

    public function test_comment_component_is_reused_on_my_report_detail_and_staff_report_management(): void
    {
        $owner = $this->createUser('Pelapor');
        $petugas = $this->createUser('Petugas', 'petugas');
        $report = $this->createReport($owner);

        $this->bootPanelAs('masyarakat', $owner);

        Livewire::test(ViewLaporan::class, ['record' => $report->getKey()])
            ->assertSee('Komentar Laporan');

        $this->bootPanelAs('petugas', $petugas);

        Livewire::test(KelolaLaporan::class, ['record' => $report->getKey()])
            ->assertSee('Komentar Laporan');
    }

    public function test_deleting_a_report_cascades_its_comments(): void
    {
        $owner = $this->createUser('Pelapor');
        $commenter = $this->createUser('Pengomentar');
        $report = $this->createReport($owner);
        $comment = $this->createComment($report, $commenter, 'Komentar yang ikut terhapus.');

        $report->delete();

        $this->assertModelMissing($comment);
    }

    public function test_admin_is_notified_when_deleting_a_user_who_authored_a_comment(): void
    {
        $admin = $this->createUser('Admin', 'admin');
        $owner = $this->createUser('Pelapor');
        $commenter = $this->createUser('Pengomentar');
        $report = $this->createReport($owner);
        $comment = $this->createComment($report, $commenter, 'Komentar tetap tersimpan.');
        $this->bootPanelAs('admin', $admin);

        Livewire::test(ManageUsers::class)
            ->mountTableAction('delete', (string) $commenter->getKey())
            ->callMountedTableAction()
            ->assertNotified('Pengguna tidak dapat dihapus');

        $this->assertModelExists($commenter);
        $this->assertModelExists($comment);
    }

    private function bootPanelAs(string $panelId, User $user): void
    {
        Filament::setCurrentPanel($panelId);
        Filament::bootCurrentPanel();
        $this->actingAs($user);
    }

    private function createUser(string $name, string $role = 'masyarakat'): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => fake()->unique()->safeEmail(),
            'nik' => fake()->unique()->numerify('327200000000####'),
            'no_telp' => fake()->unique()->numerify('08120000####'),
            'role' => $role,
            'status_akun' => true,
        ]);
    }

    private function createReport(User $owner, string $status = 'proses', string $title = 'Jalan rusak'): Laporan
    {
        $category = KategoriLaporan::query()->create([
            'nama_kategori' => fake()->unique()->word(),
        ]);

        return Laporan::query()->create([
            'user_id' => $owner->getKey(),
            'kategori_laporan_id' => $category->getKey(),
            'judul_laporan' => $title,
            'deskripsi_laporan' => 'Permukaan jalan berlubang.',
            'alamat' => 'Desa Sukamaju',
            'status_laporan' => $status,
        ]);
    }

    private function createComment(Laporan $report, User $user, string $content): KomentarLaporan
    {
        return $report->komentarLaporan()->create([
            'user_id' => $user->getKey(),
            'isi' => $content,
        ]);
    }
}
