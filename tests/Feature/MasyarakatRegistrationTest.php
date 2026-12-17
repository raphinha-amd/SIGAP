<?php

namespace Tests\Feature;

use App\Filament\Masyarakat\Pages\Auth\EditProfile;
use App\Filament\Masyarakat\Pages\Auth\Register;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MasyarakatRegistrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registration_creates_an_active_masyarakat_account_even_with_forged_role_data(): void
    {
        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();

        $this->get('/masyarakat/register')
            ->assertOk();

        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Warga Baru',
                'nik' => '3272000000009991',
                'no_telp' => '081200009991',
                'email' => 'warga.baru@example.com',
                'password' => 'Password123!',
                'passwordConfirmation' => 'Password123!',
            ])
            ->set('data.role', 'admin')
            ->set('data.status_akun', false)
            ->call('register')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'warga.baru@example.com',
            'role' => 'masyarakat',
            'status_akun' => true,
        ]);
    }

    public function test_masyarakat_panel_uses_the_custom_profile_page(): void
    {
        $user = User::factory()->create([
            'role' => 'masyarakat',
            'nik' => '3272000000009992',
            'no_telp' => '081200009992',
        ]);

        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();

        $this->actingAs($user)
            ->get(EditProfile::getUrl(panel: 'masyarakat'))
            ->assertOk();
    }
}
