<?php

namespace Tests\Feature;

use App\Enums\EmailTone;
use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use App\Livewire\Dashboard\Overview;
use App\Livewire\Profile\RateCardSettings;
use App\Models\Project;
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

    public function test_register_accepts_dot_formatted_minimum_addon_fee_and_rejects_invalid_values(): void
    {
        $response = $this->post('/register', [
            'name' => 'Raka Studio',
            'email' => 'raka@sonex.test',
            'profession' => 'UI Designer',
            'minimum_addon_fee' => '350.000',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'raka@sonex.test')->firstOrFail();
        $this->assertSame(350000, data_get($user->pricing_config, 'minimum_addon_fee'));

        $this->post('/logout');

        $this->from('/register')
            ->post('/register', [
                'name' => 'Invalid Alpha',
                'email' => 'alpha@sonex.test',
                'minimum_addon_fee' => 'abc',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('minimum_addon_fee');

        $this->from('/register')
            ->post('/register', [
                'name' => 'Invalid Negative',
                'email' => 'negative@sonex.test',
                'minimum_addon_fee' => '-50000',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('minimum_addon_fee');

        $this->assertDatabaseMissing('users', ['email' => 'alpha@sonex.test']);
        $this->assertDatabaseMissing('users', ['email' => 'negative@sonex.test']);
    }

    public function test_dashboard_overview_orders_projects_filters_and_reconciles_totals(): void
    {
        $user = User::factory()->create();

        Project::query()->forceCreate([
            'user_id' => $user->id,
            'title' => 'Proyek Arsip Lama',
            'client_name' => 'Klien Arsip',
            'client_email' => 'arsip@sonex.test',
            'raw_brief' => 'Brief arsip.',
            'base_budget' => 2500000,
            'approved_addon_total' => 0,
            'max_revisions' => 2,
            'used_revisions' => 0,
            'deadline' => now()->addDay()->toDateString(),
            'risk_score' => 5,
            'risk_level' => RiskLevel::SAFE,
            'status' => ProjectStatus::ARCHIVED,
        ]);

        Project::query()->forceCreate([
            'user_id' => $user->id,
            'title' => 'Proyek Aktif Risiko Tinggi',
            'client_name' => 'Klien Risiko',
            'client_email' => 'risiko@sonex.test',
            'raw_brief' => 'Brief risiko.',
            'base_budget' => 1600000,
            'approved_addon_total' => 0,
            'max_revisions' => 2,
            'used_revisions' => 0,
            'deadline' => now()->addDays(10)->toDateString(),
            'risk_score' => 78,
            'risk_level' => RiskLevel::HIGH_RISK,
            'status' => ProjectStatus::ACTIVE,
        ]);

        Project::query()->forceCreate([
            'user_id' => $user->id,
            'title' => 'Proyek Aktif Dekat',
            'client_name' => 'Klien Dekat',
            'client_email' => 'dekat@sonex.test',
            'raw_brief' => 'Brief dekat.',
            'base_budget' => 2000000,
            'approved_addon_total' => 750000,
            'max_revisions' => 2,
            'used_revisions' => 0,
            'deadline' => now()->addDays(3)->toDateString(),
            'risk_score' => 22,
            'risk_level' => RiskLevel::SAFE,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $component = Livewire::actingAs($user)
            ->test(Overview::class)
            ->assertSeeInOrder([
                'Proyek Aktif Dekat',
                'Proyek Aktif Risiko Tinggi',
                'Proyek Arsip Lama',
            ])
            ->assertSee('78/100')
            ->assertSee('Menampilkan 3 dari 3 proyek')
            ->assertSee('Rp6.850.000');

        $component
            ->call('setFilter', 'active')
            ->assertSet('filter', 'active')
            ->assertSee('Menampilkan 2 dari 3 proyek')
            ->assertSee('Rp4.350.000')
            ->assertDontSee('Proyek Arsip Lama');

        $this->assertSame(
            ['Proyek Aktif Dekat', 'Proyek Aktif Risiko Tinggi'],
            $component->viewData('filteredProjects')->pluck('title')->all()
        );

        $component
            ->call('setFilter', 'high_risk')
            ->assertSet('filter', 'high_risk')
            ->assertSee('Menampilkan 1 dari 3 proyek')
            ->assertSee('Rp1.600.000');

        $this->assertSame(
            ['Proyek Aktif Risiko Tinggi'],
            $component->viewData('filteredProjects')->pluck('title')->all()
        );

        $component
            ->call('setFilter', 'closed')
            ->assertSet('filter', 'closed')
            ->assertSee('Menampilkan 1 dari 3 proyek')
            ->assertSee('Proyek Arsip Lama');

        $this->assertSame(
            ['Proyek Arsip Lama'],
            $component->viewData('filteredProjects')->pluck('title')->all()
        );

        $component
            ->call('setFilter', 'unknown')
            ->assertSet('filter', 'closed');
    }
}
