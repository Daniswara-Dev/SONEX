<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Livewire\Approvals\ApprovalDetailModal;
use App\Livewire\Chat\ClientChatPortal;
use App\Livewire\Chat\ProjectChatWorkspace;
use App\Mail\ClientNegotiationMail;
use App\Mail\ClientPortalOtpMail;
use App\Models\AgentLog;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\ProjectClientDevice;
use App\Models\User;
use App\Services\Agent\AgentTraceLogger;
use App\Services\Chat\ClientPortalAuthService;
use App\Services\Execution\ExecutionTrace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\CreatesApprovalScenario;
use Tests\TestCase;

class SecurityAuditRegressionTest extends TestCase
{
    use CreatesApprovalScenario;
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

    public function test_sec02_reset_e2ee_room_keys_and_client_rewrap_clear_stale_wraps(): void
    {
        [$user, $project] = $this->createApprovalScenario();

        $oldPub = json_encode(['kty' => 'EC', 'crv' => 'P-256', 'x' => 'oldX', 'y' => 'oldY'], JSON_THROW_ON_ERROR);
        $newPub = json_encode(['kty' => 'EC', 'crv' => 'P-256', 'x' => 'newX', 'y' => 'newY'], JSON_THROW_ON_ERROR);
        $clientNewPub = json_encode(['kty' => 'EC', 'crv' => 'P-256', 'x' => 'cliX', 'y' => 'cliY'], JSON_THROW_ON_ERROR);

        $project->forceFill([
            'freelancer_chat_public_key' => $oldPub,
            'freelancer_encrypted_room_key' => base64_encode('stale-freelancer-wrap'),
            'freelancer_key_wrap_iv' => base64_encode(random_bytes(12)),
            'freelancer_key_wrapped_by_public_key' => $oldPub,
        ])->save();

        $rawToken = bin2hex(random_bytes(32));
        $device = ProjectClientDevice::query()->create([
            'project_id' => $project->id,
            'verified_email' => $project->client_email,
            'device_label' => 'Chrome · Linux',
            'device_token_hash' => hash('sha256', $rawToken),
            'public_key' => $oldPub,
            'encrypted_room_key' => base64_encode('stale-device-wrap'),
            'key_wrap_iv' => base64_encode(random_bytes(12)),
            'key_wrapped_by_public_key' => $oldPub,
            'verified_at' => now(),
            'last_active_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id])
            ->call('resetE2eeRoomKeys', $newPub);

        $project->refresh();
        $device->refresh();

        $this->assertSame($newPub, $project->freelancer_chat_public_key);
        $this->assertNull($project->freelancer_encrypted_room_key);
        $this->assertNull($device->encrypted_room_key);

        // Client requesting key rewrap after localStorage loss also clears stale wrap and saves new public key
        $device->forceFill(['encrypted_room_key' => base64_encode('another-stale')])->save();
        $cookieName = app(ClientPortalAuthService::class)->cookieName($project);

        Livewire::withCookies([$cookieName => $rawToken])
            ->test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('requestRoomKeyRewrap', $clientNewPub);

        $device->refresh();
        $this->assertSame($clientNewPub, $device->public_key);
        $this->assertNull($device->encrypted_room_key);
    }

    public function test_sec04_otp_email_subject_never_contains_otp_code(): void
    {
        $mail = new ClientPortalOtpMail(
            code: '482910',
            projectTitle: 'Landing Page UMKM',
            clientName: 'Budi',
            freelancerName: 'Raka',
        );

        $subject = $mail->envelope()->subject;

        $this->assertStringNotContainsString('482910', $subject);
        $this->assertStringContainsString('Kode Verifikasi Portal Proyek', $subject);
        $mail->assertSeeInHtml('482910');
    }

    public function test_sec05_chat_polling_only_transmits_new_delta_messages(): void
    {
        [$user, $project] = $this->createApprovalScenario();

        $msg1 = ChatMessage::query()->create([
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'sender_name' => $project->client_name,
            'ciphertext' => base64_encode('cipher-1'),
            'iv' => base64_encode(random_bytes(12)),
            'created_at' => now(),
        ]);

        $component = Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id]);

        $this->assertCount(1, $component->get('e2eeState.messages'));
        $this->assertSame($msg1->id, $component->get('lastSeenMessageId'));

        // Poll with no new messages returns empty delta array
        $component->call('pollRoom');
        $this->assertSame([], $component->get('e2eeState.messages'));

        // New message arrives -> next poll sends ONLY the new message
        $msg2 = ChatMessage::query()->create([
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'sender_name' => $project->client_name,
            'ciphertext' => base64_encode('cipher-2'),
            'iv' => base64_encode(random_bytes(12)),
            'created_at' => now(),
        ]);

        $component->call('pollRoom');
        $deltaMessages = $component->get('e2eeState.messages');
        $this->assertCount(1, $deltaMessages);
        $this->assertSame($msg2->id, $deltaMessages[0]['id']);
        $this->assertSame($msg2->id, $component->get('lastSeenMessageId'));
    }

    public function test_sec07_auth_script_does_not_load_external_cdn_scripts(): void
    {
        $authJs = file_get_contents(resource_path('js/auth.js'));

        $this->assertIsString($authJs);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $authJs);
        $this->assertStringNotContainsString('https://', $authJs);
    }

    public function test_sec08_client_device_cookie_enforces_secure_flag_in_production(): void
    {
        [, $project] = $this->createApprovalScenario();
        $service = app(ClientPortalAuthService::class);

        $capturedCode = null;
        $service->sendVerificationOtp($project, $project->client_email, '10.0.0.1');

        Mail::assertSent(ClientPortalOtpMail::class, function (ClientPortalOtpMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return true;
        });

        $originalEnv = app()->environment();
        app()->detectEnvironment(fn () => 'production');

        try {
            $service->verifyOtpAndBindDevice($project, $project->client_email, (string) $capturedCode, 'Chrome', '10.0.0.1');

            $queued = Cookie::queued($service->cookieName($project));
            $this->assertNotNull($queued);
            $this->assertTrue($queued->isSecure());
            $this->assertTrue($queued->isHttpOnly());
        } finally {
            app()->detectEnvironment(fn () => $originalEnv);
        }
    }

    public function test_sec09_register_endpoint_is_rate_limited_after_six_attempts(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->post(route('register.store'), [
                'name' => 'Spammer',
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])->assertStatus(302);
        }

        $this->post(route('register.store'), [
            'name' => 'Spammer',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertStatus(429);
    }

    public function test_sec10_stuck_approved_action_can_be_retried_to_executed_without_duplicate_email(): void
    {
        [$user, , $action] = $this->createApprovalScenario([
            'status' => ActionStatus::APPROVED,
            'approved_by' => null,
            'approved_at' => now()->subMinute(),
        ]);

        $this->assertTrue($action->status->canBeExecuted());

        Livewire::actingAs($user)
            ->test(ApprovalDetailModal::class, ['actionId' => $action->id])
            ->assertSet('isEditable', true)
            ->call('retry')
            ->assertHasNoErrors()
            ->assertDispatched('approval-completed');

        $action->refresh();
        $this->assertSame(ActionStatus::EXECUTED, $action->status);
        Mail::assertSent(ClientNegotiationMail::class, 1);
    }

    public function test_sec12_env_example_defaults_to_safe_production_non_debug(): void
    {
        $contents = file_get_contents(base_path('.env.example'));

        $this->assertIsString($contents);
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $contents);
        $this->assertMatchesRegularExpression('/^APP_ENV=production$/m', $contents);
    }

    public function test_sec13_otp_locks_out_after_five_wrong_attempts_and_revoked_device_cannot_open_portal(): void
    {
        [$user, $project] = $this->createApprovalScenario();
        $service = app(ClientPortalAuthService::class);
        $ip = '10.9.9.9';

        RateLimiter::clear("client-otp-send:{$project->id}:{$ip}");
        RateLimiter::clear("client-otp-verify:{$project->id}:{$ip}");

        $capturedCode = null;
        $service->sendVerificationOtp($project, $project->client_email, $ip);
        Mail::assertSent(ClientPortalOtpMail::class, function (ClientPortalOtpMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return true;
        });

        $wrongCode = $capturedCode === '111111' ? '222222' : '111111';

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                $service->verifyOtpAndBindDevice($project, $project->client_email, $wrongCode, 'Chrome', $ip);
                $this->fail('Expected wrong OTP to throw.');
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringContainsString('salah', $exception->getMessage());
            }
        }

        // 6th attempt with the CORRECT code must now be rejected by project-wide lockout (P2-03)
        try {
            $service->verifyOtpAndBindDevice($project, $project->client_email, (string) $capturedCode, 'Chrome', $ip);
            $this->fail('Expected OTP to be locked out after 5 failed attempts.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('dikunci sementara', $exception->getMessage());
        }

        // Even if project lockout were cleared, per-OTP DB attempts >= 5 must still reject it (SEC-13)
        RateLimiter::clear($service->projectLockoutKey($project));
        RateLimiter::clear("client-otp-verify:{$project->id}:{$ip}");

        try {
            $service->verifyOtpAndBindDevice($project, $project->client_email, (string) $capturedCode, 'Chrome', $ip);
            $this->fail('Expected OTP row with 5 failed attempts to be unusable.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('kedaluwarsa atau tidak berlaku', $exception->getMessage());
        }

        // Revoking device must block GET /c/{token} from rendering the Client Hub with old cookie
        $rawToken = bin2hex(random_bytes(32));
        $device = ProjectClientDevice::query()->create([
            'project_id' => $project->id,
            'verified_email' => $project->client_email,
            'device_label' => 'Safari · iOS',
            'device_token_hash' => hash('sha256', $rawToken),
            'verified_at' => now(),
            'last_active_at' => now(),
        ]);

        $cookieName = $service->cookieName($project);

        Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id])
            ->call('revokeClientDevice', $device->id);

        $this->withCookie($cookieName, $rawToken)
            ->get(route('client.portal', ['token' => $project->chat_room_token]))
            ->assertOk()
            ->assertSee('Verifikasi Perangkat Klien (1x Saja)')
            ->assertDontSee('Deliverable yang Disepakati');
    }

    public function test_sec14_project_fillable_protects_ownership_token_and_addon_total(): void
    {
        $project = new Project;
        $project->fill([
            'user_id' => 9999,
            'chat_room_token' => 'attacker-token',
            'approved_addon_total' => 5000000,
            'title' => 'Safe Title',
        ]);

        $this->assertSame('Safe Title', $project->title);
        $this->assertNull($project->user_id);
        $this->assertNull($project->chat_room_token);
        $this->assertNull($project->approved_addon_total);
    }

    public function test_sec15_trace_loggers_cache_step_order_in_memory_without_repeated_max_queries(): void
    {
        [, $project, $action] = $this->createApprovalScenario();

        $runId = (string) Str::uuid();
        $agentLogger = new AgentTraceLogger;

        DB::enableQueryLog();
        DB::flushQueryLog();

        $l1 = $agentLogger->record($project->id, $runId, 'step_one');
        $l2 = $agentLogger->record($project->id, $runId, 'step_two');
        $l3 = $agentLogger->record($project->id, $runId, 'step_three');

        $maxQueries = collect(DB::getQueryLog())
            ->filter(fn (array $q) => stripos($q['query'], 'max(') !== false)
            ->count();

        $this->assertSame([1, 2, 3], [$l1->step_order, $l2->step_order, $l3->step_order]);
        $this->assertSame(1, $maxQueries);

        // Same optimization on ExecutionTrace
        $execTrace = new ExecutionTrace;
        DB::flushQueryLog();

        $e1 = $execTrace->log($action, 'hitl_approved');
        $e2 = $execTrace->log($action, 'invoice_pdf_generated');
        $e3 = $execTrace->log($action, 'execution_completed');

        $execMaxQueries = collect(DB::getQueryLog())
            ->filter(fn (array $q) => stripos($q['query'], 'max(') !== false)
            ->count();

        DB::disableQueryLog();

        $this->assertSame([1, 2, 3], [$e1->step_order, $e2->step_order, $e3->step_order]);
        $this->assertSame(1, $execMaxQueries);
        $this->assertSame(3, AgentLog::query()->where('run_id', $runId)->count());
    }

    public function test_sec17_email_hint_only_exposes_first_character_with_fixed_mask(): void
    {
        $service = app(ClientPortalAuthService::class);

        $this->assertSame('r******@gmail.com', $service->maskEmailHint('raka.pratama@gmail.com'));
        $this->assertSame('a******@gmail.com', $service->maskEmailHint('a@gmail.com'));
        $this->assertSame('******', $service->maskEmailHint('invalid-email'));
    }

    public function test_sec08_trusted_proxies_config_honors_https_tunnel_and_rejects_untrusted_ip(): void
    {
        $originalProxies = config('trustedproxy.proxies');
        config(['trustedproxy.proxies' => '127.0.0.1,::1']);

        try {
            $trustedResponse = $this->call(
                'GET',
                'http://demo-tunnel.trycloudflare.com/login',
                [],
                [],
                [],
                [
                    'REMOTE_ADDR' => '127.0.0.1',
                    'HTTP_HOST' => 'demo-tunnel.trycloudflare.com',
                    'HTTP_X_FORWARDED_PROTO' => 'https',
                    'HTTP_X_FORWARDED_HOST' => 'demo-tunnel.trycloudflare.com',
                    'HTTP_X_FORWARDED_FOR' => '203.0.113.10',
                ]
            );

            $trustedResponse->assertOk();
            $this->assertStringContainsString('https://demo-tunnel.trycloudflare.com/build/assets/', $trustedResponse->getContent());
            $this->assertStringNotContainsString('http://demo-tunnel.trycloudflare.com/build/assets/', $trustedResponse->getContent());

            $untrustedResponse = $this->call(
                'GET',
                'http://demo-tunnel.trycloudflare.com/login',
                [],
                [],
                [],
                [
                    'REMOTE_ADDR' => '198.51.100.77',
                    'HTTP_HOST' => 'demo-tunnel.trycloudflare.com',
                    'HTTP_X_FORWARDED_PROTO' => 'https',
                    'HTTP_X_FORWARDED_HOST' => 'demo-tunnel.trycloudflare.com',
                    'HTTP_X_FORWARDED_FOR' => '203.0.113.10',
                ]
            );

            $untrustedResponse->assertOk();
            $this->assertStringContainsString('http://demo-tunnel.trycloudflare.com/build/assets/', $untrustedResponse->getContent());
            $this->assertStringNotContainsString('https://demo-tunnel.trycloudflare.com/build/assets/', $untrustedResponse->getContent());
        } finally {
            config(['trustedproxy.proxies' => $originalProxies]);
        }
    }
}
