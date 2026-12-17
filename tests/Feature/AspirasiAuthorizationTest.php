<?php

namespace Tests\Feature;

use App\Filament\Masyarakat\Resources\Aspirasis\AspirasiResource;
use App\Filament\Masyarakat\Resources\Aspirasis\Pages\ManageAspirasis;
use App\Models\Aspirasi;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class AspirasiAuthorizationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_citizen_cannot_view_or_delete_another_users_aspiration(): void
    {
        $owner = $this->createUser();
        $otherUser = $this->createUser();
        $aspirasi = $this->createAspirasi($owner);

        $this->assertFalse(Gate::forUser($otherUser)->allows('view', $aspirasi));
        $this->assertFalse(Gate::forUser($otherUser)->allows('delete', $aspirasi));

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();
        $this->actingAs($otherUser);

        $this->assertFalse(
            AspirasiResource::getEloquentQuery()
                ->whereKey($aspirasi->getKey())
                ->exists(),
        );
    }

    public function test_owner_can_delete_aspiration_at_minute_59(): void
    {
        $owner = $this->createUser();
        $aspirasi = $this->createAspirasi($owner);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();
        $this->actingAs($owner);
        $this->travel(59)->minutes();

        Livewire::test(ManageAspirasis::class)
            ->mountTableAction('delete', (string) $aspirasi->getKey())
            ->callMountedTableAction();

        $this->assertDatabaseMissing('aspirasis', [
            'id' => $aspirasi->getKey(),
        ]);
    }

    public function test_open_edit_action_is_denied_after_the_one_hour_window_expires(): void
    {
        $owner = $this->createUser();
        $aspirasi = $this->createAspirasi($owner);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();
        $this->actingAs($owner);

        $editAction = Livewire::test(ManageAspirasis::class)
            ->mountTableAction('edit', (string) $aspirasi->getKey())
            ->set('mountedActions.0.data.judul_aspirasi', 'Judul baru');

        $this->travel(61)->minutes();

        $editAction
            ->callMountedTableAction()
            ->assertStatus(403);

        $this->assertSame('Aspirasi awal', $aspirasi->refresh()->judul_aspirasi);
    }

    public function test_open_delete_action_is_denied_after_the_one_hour_window_expires(): void
    {
        $owner = $this->createUser();
        $aspirasi = $this->createAspirasi($owner);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();
        $this->actingAs($owner);

        $deleteAction = Livewire::test(ManageAspirasis::class)
            ->mountTableAction('delete', (string) $aspirasi->getKey());

        $this->travel(61)->minutes();

        $deleteAction
            ->callMountedTableAction()
            ->assertStatus(403);

        $this->assertModelExists($aspirasi);
    }

    public function test_bulk_delete_enforces_the_one_hour_window_at_minutes_59_and_61(): void
    {
        $owner = $this->createUser();
        $aspirasiAtMinute59 = $this->createAspirasi($owner, 'Aspirasi menit 59');
        $aspirasiAtMinute61 = $this->createAspirasi($owner, 'Aspirasi menit 61');

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();
        $this->actingAs($owner);
        $this->travel(59)->minutes();

        Livewire::test(ManageAspirasis::class)
            ->mountTableBulkAction('delete', [$aspirasiAtMinute59->getKey()])
            ->callMountedTableBulkAction();

        $this->assertDatabaseMissing('aspirasis', [
            'id' => $aspirasiAtMinute59->getKey(),
        ]);

        $this->travel(2)->minutes();

        Livewire::test(ManageAspirasis::class)
            ->mountTableBulkAction('delete', [$aspirasiAtMinute61->getKey()])
            ->callMountedTableBulkAction();

        $this->assertModelExists($aspirasiAtMinute61);
    }

    private function createUser(): User
    {
        return User::factory()->create([
            'role' => 'masyarakat',
        ]);
    }

    private function createAspirasi(User $owner, string $title = 'Aspirasi awal'): Aspirasi
    {
        return $owner->aspirasi()->create([
            'judul_aspirasi' => $title,
            'isi_aspirasi' => 'Isi aspirasi.',
            'created_at' => now(),
        ]);
    }
}
