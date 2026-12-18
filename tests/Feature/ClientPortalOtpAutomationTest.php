<?php

namespace Tests\Feature;

use App\Livewire\Chat\ClientChatPortal;
use App\Livewire\Chat\ProjectChatWorkspace;
use App\Mail\ClientPortalInvitationMail;
use App\Mail\ClientPortalOtpMail;
use App\Models\Project;
use App\Models\ProjectClientDevice;
use App\Models\ProjectClientOtp;
use App\Models\User;
use App\Services\Chat\ClientPortalAuthService;
use Database\Seeders\DemoScenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ClientPortalOtpAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();
        config([
            'sonex.storage.invoices_disk' => 'local',
            'sonex.gemini.api_key' => 'test-gemini-key',
        ]);
    }

    /**
     * @return array{0: User, 1: Project}
     */
    private function seedDemoProject(): array
    {
        $this->seed(DemoScenarioSeeder::class);

        $user = User::query()->where('email', 'demo@sonex.app')->firstOrFail();
        $project = Project::query()
            ->where('user_id', $user->id)
            ->where('title', 'Landing Page UMKM — Kopi Nusantara')
            ->firstOrFail();

        $project->ensureChatRoomToken();

        return [$user, $project->fresh()];
    }

    private function captureOtpCode(): string
    {
        $code = null;

        Mail::assertSent(ClientPortalOtpMail::class, function (ClientPortalOtpMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $this->assertNotNull($code);
        $this->assertSame(6, strlen($code));

        return $code;
    }

    public function test_portal_link_auto_requests_otp_to_registered_email_without_typing_email(): void
    {
        [, $project] = $this->seedDemoProject();

        $component = Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->assertSet('emailInput', '')
            ->assertSet('otpSent', false)
            ->call('requestOtpAutomatically')
            ->assertSet('otpSent', true)
            ->assertSet('authError', null);

        $code = $this->captureOtpCode();

        Mail::assertSent(ClientPortalOtpMail::class, fn (ClientPortalOtpMail $mail): bool => $mail->hasTo($project->client_email)
            && strlen($mail->code) === 6);

        // Email tetap kosong: klien tidak perlu mengetik email.
        $component->assertSet('emailInput', '');

        // Kode yang dikirim otomatis bisa langsung diverifikasi tanpa emailInput.
        $component
            ->set('otpInput', $code)
            ->call('verifyOtp')
            ->assertNotSet('deviceId', null)
            ->assertSet('authError', null);

        $this->assertDatabaseHas('project_client_devices', [
            'project_id' => $project->id,
            'verified_email' => $project->client_email,
        ]);
    }

    public function test_auto_otp_always_uses_database_email_and_ignores_client_input(): void
    {
        [, $project] = $this->seedDemoProject();

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->set('emailInput', 'orang.lain@example.com')
            ->call('requestOtpAutomatically')
            ->assertSet('otpSent', true);

        Mail::assertSent(ClientPortalOtpMail::class, fn (ClientPortalOtpMail $mail): bool => $mail->hasTo($project->client_email));

        Mail::assertNotSent(ClientPortalOtpMail::class, fn (ClientPortalOtpMail $mail): bool => $mail->hasTo('orang.lain@example.com'));
    }

    public function test_reopening_portal_and_immediate_resend_do_not_spam_new_otp(): void
    {
        [, $project] = $this->seedDemoProject();

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('requestOtpAutomatically')
            ->assertSet('otpSent', true);

        $this->assertCount(1, Mail::sent(ClientPortalOtpMail::class));

        // Buka ulang halaman saat OTP masih aktif: langsung tampil langkah OTP, tidak kirim ulang.
        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->assertSet('otpSent', true)
            ->call('requestOtpAutomatically')
            ->assertSet('otpSent', true);

        $this->assertCount(1, Mail::sent(ClientPortalOtpMail::class));

        // Tombol kirim ulang langsung tetap dibatasi cooldown.
        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('resendOtp')
            ->assertSet('otpSent', true)
            ->assertSee('Tunggu');

        $this->assertCount(1, Mail::sent(ClientPortalOtpMail::class));
    }

    public function test_resend_after_cooldown_issues_new_otp_and_invalidates_previous_one(): void
    {
        [, $project] = $this->seedDemoProject();

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('requestOtpAutomatically');

        $firstOtp = $project->clientOtps()->latest('id')->firstOrFail();

        $this->travel(61)->seconds();

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('resendOtp')
            ->assertSet('otpSent', true);

        $this->assertCount(2, Mail::sent(ClientPortalOtpMail::class));

        $firstOtp->refresh();
        $this->assertNotNull($firstOtp->consumed_at);

        $this->assertSame(1, ProjectClientOtp::query()
            ->where('project_id', $project->id)
            ->whereNull('consumed_at')
            ->count());
    }

    public function test_expired_otp_is_rejected(): void
    {
        [, $project] = $this->seedDemoProject();

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('requestOtpAutomatically');

        $code = $this->captureOtpCode();

        $project->clientOtps()->latest('id')->firstOrFail()
            ->forceFill(['expires_at' => now()->subMinute()])
            ->save();

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->set('otpInput', $code)
            ->call('verifyOtp')
            ->assertSet('deviceId', null)
            ->assertSee('kedaluwarsa atau tidak berlaku');

        $this->assertSame(0, ProjectClientDevice::query()->count());
    }

    public function test_correct_otp_succeeds_once_and_cannot_be_reused(): void
    {
        [, $project] = $this->seedDemoProject();

        $component = Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('requestOtpAutomatically');

        $code = $this->captureOtpCode();

        $component
            ->set('otpInput', $code)
            ->call('verifyOtp')
            ->assertNotSet('deviceId', null);

        // Sesi baru tanpa trusted device mencoba memakai kode yang sama lagi.
        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->set('otpInput', $code)
            ->call('verifyOtp')
            ->assertSet('deviceId', null)
            ->assertSee('kedaluwarsa atau tidak berlaku');

        $this->assertSame(1, ProjectClientDevice::query()->where('project_id', $project->id)->count());
    }

    public function test_wrong_otp_is_rejected(): void
    {
        [, $project] = $this->seedDemoProject();

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('requestOtpAutomatically');

        $code = $this->captureOtpCode();
        $wrongCode = $code === '000000' ? '999999' : '000000';

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->set('otpInput', $wrongCode)
            ->call('verifyOtp')
            ->assertSet('deviceId', null)
            ->assertSee('Kode verifikasi salah');

        $this->assertSame(0, ProjectClientDevice::query()->count());
        $this->assertSame(1, (int) $project->clientOtps()->latest('id')->firstOrFail()->attempts);
    }

    public function test_otp_verification_attempts_are_rate_limited(): void
    {
        [, $project] = $this->seedDemoProject();

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('requestOtpAutomatically');

        for ($attempt = 0; $attempt < 8; $attempt++) {
            Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
                ->set('otpInput', '000000')
                ->call('verifyOtp');
        }

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->set('otpInput', '000000')
            ->call('verifyOtp')
            ->assertSee('Terlalu banyak percobaan kode OTP');
    }

    public function test_otp_send_is_rate_limited(): void
    {
        [, $project] = $this->seedDemoProject();

        $portalAuth = app(ClientPortalAuthService::class);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            RateLimiter::clear($portalAuth->projectSendCooldownKey($project));
            $portalAuth->sendVerificationOtp($project, null, '127.0.0.1');
        }

        RateLimiter::clear($portalAuth->projectSendCooldownKey($project));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Terlalu banyak permintaan kode verifikasi');

        $portalAuth->sendVerificationOtp($project, null, '127.0.0.1');
    }

    public function test_freelancer_can_email_invitation_link_to_registered_client(): void
    {
        [$user, $project] = $this->seedDemoProject();

        Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id])
            ->call('sendClientPortalInvitation')
            ->assertSet('errorMessage', null)
            ->assertSee('Undangan portal berhasil dikirim');

        Mail::assertSent(ClientPortalInvitationMail::class, function (ClientPortalInvitationMail $mail) use ($project): bool {
            $rendered = $mail->render();

            return $mail->hasTo($project->client_email)
                && str_contains($mail->portalUrl, $project->chat_room_token)
                && str_contains($rendered, $project->chat_room_token);
        });

        $project->refresh();

        $this->assertNotNull($project->client_portal_invitation_expires_at);
        $this->assertTrue($project->client_portal_invitation_expires_at->isFuture());
    }

    public function test_expired_invitation_blocks_unverified_clients_but_allows_trusted_devices(): void
    {
        [, $project] = $this->seedDemoProject();

        $project->forceFill(['client_portal_invitation_expires_at' => now()->subDay()])->save();

        $this->get(route('client.portal', ['token' => $project->chat_room_token]))
            ->assertOk()
            ->assertSee('Link Undangan Kedaluwarsa')
            ->assertDontSee('6 Digit Kode Verifikasi Email');

        $rawToken = bin2hex(random_bytes(32));

        ProjectClientDevice::query()->create([
            'project_id' => $project->id,
            'verified_email' => $project->client_email,
            'device_label' => 'Chrome · Android',
            'device_token_hash' => hash('sha256', $rawToken),
            'verified_at' => now(),
            'last_active_at' => now(),
        ]);

        $cookieName = app(ClientPortalAuthService::class)->cookieName($project);

        $this->withCookie($cookieName, $rawToken)
            ->get(route('client.portal', ['token' => $project->chat_room_token]))
            ->assertOk()
            ->assertSee('Ringkasan Progres Proyek')
            ->assertDontSee('Link Undangan Kedaluwarsa');
    }

    public function test_portal_gate_exposes_auto_otp_frontend_hooks(): void
    {
        [, $project] = $this->seedDemoProject();

        $this->get(route('client.portal', ['token' => $project->chat_room_token]))
            ->assertOk()
            ->assertSee('sonexClientOtpGate', false)
            ->assertDontSee('x-init="init()"', false)
            ->assertSee('wire:click="requestOtpAutomatically"', false);

        // Form OTP (dengan hook input/auto-submit) muncul setelah OTP dikirim.
        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('requestOtpAutomatically')
            ->assertSee('x-on:input.capture="onOtpInput($event)"', false)
            ->assertSee('x-on:paste="onOtpPaste($event)"', false)
            ->assertSee('wire:click="resendOtp"', false);
    }

    public function test_expired_invitation_state_cannot_be_tampered_and_is_enforced_server_side(): void
    {
        [, $project] = $this->seedDemoProject();
        $project->forceFill(['client_portal_invitation_expires_at' => now()->subDay()])->save();

        $component = Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->assertSet('invitationExpired', true);

        try {
            $component->set('invitationExpired', false);
            $this->fail('Properti invitationExpired seharusnya terkunci dari manipulasi klien.');
        } catch (CannotUpdateLockedPropertyException $exception) {
            $this->assertSame('invitationExpired', $exception->property);
        }

        $portalAuth = app(ClientPortalAuthService::class);

        try {
            $portalAuth->sendVerificationOtp($project, null, '127.0.0.1');
            $this->fail('OTP seharusnya tidak dikirim untuk link undangan kedaluwarsa.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Link undangan sudah kedaluwarsa', $exception->getMessage());
        }

        try {
            $portalAuth->verifyOtpAndBindDevice(
                project: $project,
                submittedEmail: (string) $project->client_email,
                submittedCode: '123456',
                userAgent: 'Audit UA',
                ip: '127.0.0.1',
            );
            $this->fail('Verifikasi OTP seharusnya ditolak untuk link undangan kedaluwarsa.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Link undangan sudah kedaluwarsa', $exception->getMessage());
        }

        $this->assertSame(0, ProjectClientDevice::query()->count());
        Mail::assertNothingSent();
    }

    public function test_invitation_expiring_after_page_load_blocks_otp_action(): void
    {
        [, $project] = $this->seedDemoProject();

        $component = Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->assertSet('invitationExpired', false);

        $project->forceFill(['client_portal_invitation_expires_at' => now()->subMinute()])->save();

        $component
            ->call('requestOtpAutomatically')
            ->assertSet('invitationExpired', true)
            ->assertSet('otpSent', false);

        Mail::assertNothingSent();
    }

    public function test_old_otp_is_rejected_after_client_email_changes_and_new_otp_goes_to_new_email(): void
    {
        [, $project] = $this->seedDemoProject();

        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('requestOtpAutomatically')
            ->assertSet('otpSent', true);

        $oldCode = Mail::sent(ClientPortalOtpMail::class)->last()->code;
        $newEmail = 'klien.baru@example.com';

        $project->forceFill(['client_email' => $newEmail])->save();

        // OTP untuk email lama tidak dianggap aktif untuk email baru.
        $component = Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->assertSet('otpSent', false);

        $component
            ->set('otpInput', $oldCode)
            ->call('verifyOtp')
            ->assertSet('deviceId', null)
            ->assertSee('kedaluwarsa atau tidak berlaku');

        $this->assertSame(0, ProjectClientDevice::query()->count());

        $component
            ->call('requestOtpAutomatically')
            ->assertSet('otpSent', true);

        Mail::assertSent(ClientPortalOtpMail::class, fn (ClientPortalOtpMail $mail): bool => $mail->hasTo($newEmail));

        $newCode = Mail::sent(ClientPortalOtpMail::class)->last()->code;

        $component
            ->set('otpInput', $newCode)
            ->call('verifyOtp')
            ->assertSet('deviceId', fn ($deviceId): bool => $deviceId !== null);

        $this->assertDatabaseHas('project_client_devices', [
            'project_id' => $project->id,
            'verified_email' => $newEmail,
        ]);
    }

    public function test_trusted_device_expires_after_30_days_server_side(): void
    {
        [, $project] = $this->seedDemoProject();
        $cookieName = app(ClientPortalAuthService::class)->cookieName($project);

        $expiredRawToken = bin2hex(random_bytes(32));
        ProjectClientDevice::query()->create([
            'project_id' => $project->id,
            'verified_email' => $project->client_email,
            'device_label' => 'Chrome · Android',
            'device_token_hash' => hash('sha256', $expiredRawToken),
            'verified_at' => now()->subDays(31),
            'last_active_at' => now()->subDays(31),
        ]);

        $this->withCookie($cookieName, $expiredRawToken)
            ->get(route('client.portal', ['token' => $project->chat_room_token]))
            ->assertOk()
            ->assertSee('Verifikasi Perangkat Klien (1x Saja)')
            ->assertDontSee('Ringkasan Progres Proyek');

        $validRawToken = bin2hex(random_bytes(32));
        ProjectClientDevice::query()->create([
            'project_id' => $project->id,
            'verified_email' => $project->client_email,
            'device_label' => 'Safari · iOS',
            'device_token_hash' => hash('sha256', $validRawToken),
            'verified_at' => now()->subDays(29),
            'last_active_at' => now()->subDays(29),
        ]);

        $this->withCookie($cookieName, $validRawToken)
            ->get(route('client.portal', ['token' => $project->chat_room_token]))
            ->assertOk()
            ->assertSee('Ringkasan Progres Proyek');
    }

    public function test_stale_portal_tab_shows_invalid_link_state_instead_of_livewire_404_after_token_reset(): void
    {
        [, $project] = $this->seedDemoProject();
        $oldToken = $project->chat_room_token;

        $component = Livewire::test(ClientChatPortal::class, ['token' => $oldToken])
            ->assertSee('Verifikasi Perangkat Klien (1x Saja)');

        // Freelancer mereset link saat tab portal klien masih terbuka.
        $project->rotateChatRoomToken(revokeDevices: true);

        $component
            ->call('requestOtpAutomatically')
            ->assertSee('Link Undangan Tidak Berlaku Lagi');

        $component
            ->call('verifyOtp')
            ->assertSee('Link Undangan Tidak Berlaku Lagi');

        Mail::assertNothingSent();
        $this->assertSame(0, ProjectClientDevice::query()->count());

        // Membuka link lama secara langsung tetap 404 (token lama memang tidak berlaku).
        $this->get(route('client.portal', ['token' => $oldToken]))
            ->assertNotFound();
    }

    public function test_new_projects_and_legacy_links_receive_invitation_expiry(): void
    {
        [$user, $project] = $this->seedDemoProject();

        $this->assertNotNull($project->client_portal_invitation_expires_at);
        $this->assertTrue($project->client_portal_invitation_expires_at->isFuture());

        // Project baru via Eloquent (tanpa memanggil ensureChatRoomToken) langsung
        // mendapatkan token unik dan masa berlaku undangan.
        $freshProject = $user->projects()->create([
            'title' => 'Proyek Baru Expiry Test',
            'client_name' => 'Klien Baru',
            'client_email' => 'klien.expiry@example.com',
            'raw_brief' => 'Brief singkat',
            'base_budget' => 1000000,
            'max_revisions' => 2,
            'risk_score' => 10,
            'risk_level' => \App\Enums\RiskLevel::SAFE,
            'status' => \App\Enums\ProjectStatus::ACTIVE,
        ]);

        $this->assertNotEmpty($freshProject->chat_room_token);
        $this->assertNotNull($freshProject->client_portal_invitation_expires_at);
        $this->assertTrue($freshProject->client_portal_invitation_expires_at->isFuture());

        // Link lama tanpa expiry di-backfill saat token dipastikan ada.
        $project->forceFill(['client_portal_invitation_expires_at' => null])->save();

        $token = $project->fresh()->ensureChatRoomToken();

        $this->assertSame($project->chat_room_token, $token);

        $project->refresh();

        $this->assertNotNull($project->client_portal_invitation_expires_at);
        $this->assertTrue($project->client_portal_invitation_expires_at->isFuture());
    }
}
