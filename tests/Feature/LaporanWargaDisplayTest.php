<?php

namespace Tests\Feature;

use App\Filament\Masyarakat\Resources\LaporanWargas\LaporanWargaResource;
use App\Filament\Masyarakat\Resources\LaporanWargas\Pages\ManageLaporanWargas;
use App\Filament\Masyarakat\Resources\LaporanWargas\Pages\ViewLaporanWarga;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use DateTimeInterface;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LaporanWargaDisplayTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_report_cards_search_by_title_and_location_and_exclude_rejected_reports(): void
    {
        $owner = $this->createUser();
        $viewer = $this->createUser();
        $category = $this->createCategory('Infrastruktur');
        $titleMatch = $this->createReport($owner, $category, 'Lampu jalan padam', 'Jalan Melati');
        $locationMatch = $this->createReport($owner, $category, 'Saluran tersumbat', 'Gang Kenanga');
        $rejectedReport = $this->createReport($owner, $category, 'Laporan ditolak', 'Jalan Merpati', 'tolak');

        $this->bootPanelAsMasyarakat($viewer);

        $cards = Livewire::test(ManageLaporanWargas::class)
            ->assertSee($titleMatch->judul_laporan)
            ->assertSee($locationMatch->judul_laporan)
            ->assertSee('Infrastruktur')
            ->assertSee('Sedang Diproses')
            ->assertDontSee($rejectedReport->judul_laporan)
            ->set('tableSearch', 'Lampu jalan')
            ->assertSee($titleMatch->judul_laporan)
            ->assertDontSee($locationMatch->judul_laporan)
            ->set('tableSearch', 'Gang Kenanga')
            ->assertSee($locationMatch->judul_laporan)
            ->assertDontSee($titleMatch->judul_laporan);

        $this->assertStringContainsString('Belum ada foto', $cards->html());
        $this->assertStringContainsString('md:fi-grid-cols', $cards->html());
        $this->assertStringContainsString('lg:fi-grid-cols', $cards->html());
    }

    public function test_report_card_renders_an_attached_photo(): void
    {
        $owner = $this->createUser();
        $viewer = $this->createUser();
        $category = $this->createCategory('Infrastruktur');
        $report = $this->createReport($owner, $category, 'Jalan rusak', 'Jalan Melati');
        $diskName = config('filesystems.default');
        $photoPath = 'laporan/foto-laporan.jpg';

        Storage::fake($diskName);
        Storage::disk($diskName)->put($photoPath, 'foto laporan', ['visibility' => 'public']);
        $report->fotoLaporan()->create([
            'foto_path' => $photoPath,
        ]);
        $this->assertTrue(Storage::disk($diskName)->exists($photoPath));
        $this->bootPanelAsMasyarakat($viewer);

        $html = Livewire::test(ManageLaporanWargas::class)->html();

        $this->assertStringContainsString('foto-laporan.jpg?expiration=', $html);
        $this->assertStringNotContainsString(Storage::disk($diskName)->url($photoPath), $html);
    }

    public function test_category_and_status_filters_and_popular_sort_work_together(): void
    {
        $owner = $this->createUser();
        $viewer = $this->createUser();
        $infrastructure = $this->createCategory('Infrastruktur');
        $environment = $this->createCategory('Lingkungan');
        $popularOlderReport = $this->createReport(
            $owner,
            $infrastructure,
            'Jalan berlubang',
            'Jalan Utama',
            'proses',
            now()->subDay(),
        );
        $newerReport = $this->createReport(
            $owner,
            $infrastructure,
            'Lampu jalan padam',
            'Jalan Melati',
            'proses',
            now(),
        );
        $otherCategoryReport = $this->createReport(
            $owner,
            $environment,
            'Sampah menumpuk',
            'Gang Kenanga',
            'proses',
        );

        $popularOlderReport->komentarLaporan()->createMany([
            ['user_id' => $viewer->getKey(), 'isi' => 'Komentar satu'],
            ['user_id' => $viewer->getKey(), 'isi' => 'Komentar dua'],
        ]);
        $newerReport->komentarLaporan()->create([
            'user_id' => $viewer->getKey(),
            'isi' => 'Satu komentar',
        ]);

        $this->bootPanelAsMasyarakat($viewer);

        Livewire::test(ManageLaporanWargas::class)
            ->filterTable('kategori_laporan_id', $infrastructure->getKey())
            ->filterTable('status_laporan', 'proses')
            ->assertSee($popularOlderReport->judul_laporan)
            ->assertSee($newerReport->judul_laporan)
            ->assertDontSee($otherCategoryReport->judul_laporan)
            ->filterTable('urutan', 'komentar')
            ->assertCanSeeTableRecords([$popularOlderReport, $newerReport], inOrder: true);
    }

    public function test_report_cards_are_paginated_twelve_per_page(): void
    {
        $owner = $this->createUser();
        $viewer = $this->createUser();
        $category = $this->createCategory('Infrastruktur');

        for ($number = 1; $number <= 13; $number++) {
            $this->createReport(
                $owner,
                $category,
                sprintf('Laporan nomor %02d', $number),
                'Jalan Utama',
            );
        }

        $this->bootPanelAsMasyarakat($viewer);

        Livewire::test(ManageLaporanWargas::class)
            ->assertSee('Laporan nomor 13')
            ->assertDontSee('Laporan nomor 01')
            ->call('gotoPage', 2)
            ->assertSee('Laporan nomor 01')
            ->assertDontSee('Laporan nomor 13');
    }

    public function test_detail_route_is_read_only_scoped_and_shows_the_report_sections(): void
    {
        $owner = $this->createUser();
        $viewer = $this->createUser();
        $category = $this->createCategory('Infrastruktur');
        $report = $this->createReport($owner, $category, 'Jalan rusak', 'Jalan Melati');
        $rejectedReport = $this->createReport($owner, $category, 'Laporan ditolak', 'Jalan Merpati', 'tolak');

        $this->bootPanelAsMasyarakat($viewer);

        $this->get(LaporanWargaResource::getUrl('view', [
            'record' => $report->getKey(),
        ], panel: 'masyarakat'))
            ->assertOk();

        $this->get('/masyarakat/laporan-warga/'.$rejectedReport->getKey())
            ->assertNotFound();

        $this->get('/masyarakat/laporan-warga/'.$report->getKey().'/edit')
            ->assertNotFound();

        Livewire::test(ViewLaporanWarga::class, ['record' => $report->getKey()])
            ->assertSee('Galeri Foto')
            ->assertSee('Deskripsi Laporan')
            ->assertSee('Informasi Laporan')
            ->assertSee('Riwayat Tindak Lanjut')
            ->assertSee('Komentar Laporan')
            ->assertDontSee($owner->nik)
            ->assertDontSee($owner->email)
            ->assertDontSee($owner->no_telp);
    }

    private function bootPanelAsMasyarakat(User $user): void
    {
        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();
        $this->actingAs($user);
    }

    private function createUser(): User
    {
        return User::factory()->create([
            'role' => 'masyarakat',
            'status_akun' => true,
            'nik' => fake()->unique()->numerify('327200000000####'),
            'no_telp' => fake()->unique()->numerify('08120000####'),
        ]);
    }

    private function createCategory(string $name): KategoriLaporan
    {
        return KategoriLaporan::query()->create([
            'nama_kategori' => $name.' '.fake()->unique()->word(),
        ]);
    }

    private function createReport(
        User $owner,
        KategoriLaporan $category,
        string $title,
        string $location,
        string $status = 'proses',
        ?DateTimeInterface $createdAt = null,
    ): Laporan {
        return Laporan::query()->create([
            'user_id' => $owner->getKey(),
            'kategori_laporan_id' => $category->getKey(),
            'judul_laporan' => $title,
            'deskripsi_laporan' => 'Keterangan laporan untuk pengujian.',
            'alamat' => $location,
            'status_laporan' => $status,
            'created_at' => $createdAt ?? now(),
        ]);
    }
}
