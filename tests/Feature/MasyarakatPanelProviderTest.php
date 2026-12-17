<?php

namespace Tests\Feature;

use App\Filament\Masyarakat\Pages\Auth\EditProfile;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MasyarakatPanelProviderTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registration_endpoint_is_unavailable(): void
    {
        Filament::setCurrentPanel('masyarakat');
        Filament::bootCurrentPanel();

        $this->get('/masyarakat/register')
            ->assertNotFound();
    }

    public function test_masyarakat_panel_uses_the_custom_profile_page(): void
    {
        $user = User::factory()->create([
            'role' => 'masyarakat',
            'status_akun' => true,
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
