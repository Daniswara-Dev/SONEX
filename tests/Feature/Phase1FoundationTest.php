<?php

namespace Tests\Feature;

use App\Enums\EmailTone;
use App\Livewire\Profile\RateCardSettings;
use App\Models\User;
use Database\Seeders\DemoScenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_and_can_view_auth_pages(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('SONEX');
        $this->get('/register')->assertOk()->assertSee('Buat akun freelancer');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'demo@sonex.app', 'password' => 'salah']);
        }

        $this->post('/login', ['email' => 'demo@sonex.app', 'password' => 'salah'])
            ->assertTooManyRequests();
    }

    public function test_database_seeder_skips_demo_data_outside_local(): void
    {
        $this->app['env'] = 'production';

        $this->seed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_demo_seeder_populates_projects_and_dashboard_renders(): void
    {
        $this->seed(DemoScenarioSeeder::class);

        $user = User::query()->where('email', 'demo@sonex.app')->firstOrFail();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Landing Page UMKM — Kopi Nusantara')
            ->assertSee('Rp2.000.000')
            ->assertSee('Disclaimer:');

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('approvals.index'))
            ->assertOk();
    }

    public function test_sample_addon_estimate_uses_configured_multiplier(): void
    {
        config(['sonex.pricing.complexity_multipliers.medium' => 1.3]);

        $user = User::factory()->create(['hourly_rate' => 100000]);

        // Default simulation: feature_module (Rp850.000) × standard (1.0) × medium (1.3) = Rp1.105.000 -> Rp1.150.000
        Livewire::actingAs($user)
            ->test(RateCardSettings::class)
            ->assertSee('Rp1.150.000');
    }

    public function test_user_can_update_rate_card_and_privacy_settings(): void
    {
        $user = User::factory()->create([
            'hourly_rate' => 150000,
            'default_tone' => EmailTone::PROFESSIONAL,
            'auto_mask_pii' => true,
        ]);

        Livewire::actingAs($user)
            ->test(RateCardSettings::class)
            ->set('name', 'Alya Creative')
            ->set('profession', 'Brand Designer')
            ->set('hourly_rate', 200000)
            ->set('default_tone', EmailTone::FIRM->value)
            ->set('auto_mask_pii', false)
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();

        $this->assertSame('Alya Creative', $user->name);
        $this->assertSame('Brand Designer', $user->profession);
        $this->assertSame(200000, $user->hourly_rate);
        $this->assertSame(EmailTone::FIRM, $user->default_tone);
        $this->assertFalse($user->auto_mask_pii);
    }
}
