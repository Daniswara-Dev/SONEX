<?php

namespace Tests\Feature;

use App\Livewire\Chat\ClientChatPortal;
use App\Mail\ClientPortalOtpMail;
use App\Models\ProjectClientDevice;
use App\Models\ProjectClientOtp;
use App\Services\Chat\ClientPortalAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Livewire;
use RuntimeException;
use Tests\Support\CreatesApprovalScenario;
use Tests\TestCase;

class Phase2Wave1OtpSecurityTest extends TestCase
{
    use CreatesApprovalScenario;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_p2_01_otp_replay_is_rejected_and_verification_uses_for_update_lock(): void
    {
        [, $project] = $this->createApprovalScenario();
        $service = app(ClientPortalAuthService::class);

        $capturedCode = null;
        $service->sendVerificationOtp($project, $project->client_email, '10.10.1.1');

        Mail::assertSent(ClientPortalOtpMail::class, function (ClientPortalOtpMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return true;
        });

        DB::enableQueryLog();
        DB::flushQueryLog();

        $firstResult = $service->verifyOtpAndBindDevice(
            $project,
            $project->client_email,
            (string) $capturedCode,
            'Chrome',
            '10.10.1.1'
        );

        $forUpdateCount = collect(DB::getQueryLog())
            ->filter(fn (array $q) => stripos($q['query'], 'for update') !== false)
            ->count();

        DB::disableQueryLog();

        $this->assertGreaterThanOrEqual(2, $forUpdateCount);
        $this->assertNotNull($firstResult['device']->id);
        $this->assertSame(1, ProjectClientDevice::query()->where('project_id', $project->id)->count());

        // Replay: reusing the exact same OTP must fail and must NOT create a second device
        try {
            $service->verifyOtpAndBindDevice(
                $project,
                $project->client_email,
                (string) $capturedCode,
                'Firefox',
                '10.10.1.2'
            );
            $this->fail('Expected replayed OTP to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('kedaluwarsa atau tidak berlaku', $exception->getMessage());
        }

        $this->assertSame(1, ProjectClientDevice::query()->where('project_id', $project->id)->count());
    }

    public function test_p2_01_concurrent_send_request_is_serialized_by_cache_lock(): void
    {
        [, $project] = $this->createApprovalScenario();
        $service = app(ClientPortalAuthService::class);

        $lock = Cache::lock("client-otp-send-lock:{$project->id}", 15);
        $this->assertTrue($lock->get());

        try {
            $service->sendVerificationOtp($project, $project->client_email, '10.10.2.1');
            $this->fail('Expected concurrent OTP send to be blocked while lock is held.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('sedang diproses', $exception->getMessage());
        } finally {
            $lock->release();
        }

        Mail::assertNothingSent();
        $this->assertSame(0, ProjectClientOtp::query()->where('project_id', $project->id)->count());
    }

    public function test_p2_03_lockout_cannot_be_bypassed_by_changing_ip_or_resending_otp(): void
    {
        [, $project] = $this->createApprovalScenario();
        $service = app(ClientPortalAuthService::class);

        $capturedCode = null;
        $service->sendVerificationOtp($project, $project->client_email, '10.20.0.1');

        Mail::assertSent(ClientPortalOtpMail::class, function (ClientPortalOtpMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return true;
        });

        $wrongCode = $capturedCode === '123456' ? '654321' : '123456';

        // 5 failed attempts from 5 DIFFERENT IPs
        for ($i = 1; $i <= 5; $i++) {
            try {
                $service->verifyOtpAndBindDevice($project, $project->client_email, $wrongCode, 'Chrome', "10.20.1.{$i}");
                $this->fail('Expected wrong OTP to fail.');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('salah', $exception->getMessage());
            }
        }

        // 6th attempt from a 6th brand-new IP with the CORRECT code must remain locked out
        try {
            $service->verifyOtpAndBindDevice($project, $project->client_email, (string) $capturedCode, 'Chrome', '10.20.1.99');
            $this->fail('Expected project-wide lockout across IPs.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('dikunci sementara', $exception->getMessage());
        }

        // Attempting to bypass lockout via resend from a 7th IP (even if cooldown passed) must also be blocked
        RateLimiter::clear($service->projectSendCooldownKey($project));

        try {
            $service->sendVerificationOtp($project, $project->client_email, '10.20.1.100');
            $this->fail('Expected resend OTP to be blocked during active lockout.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('dikunci sementara', $exception->getMessage());
        }
    }

    public function test_p2_03_resend_enforces_cooldown_and_project_wide_send_cap_across_ips(): void
    {
        [, $project] = $this->createApprovalScenario();
        $service = app(ClientPortalAuthService::class);

        $service->sendVerificationOtp($project, $project->client_email, '10.30.0.1');

        // Immediate resend from a DIFFERENT IP must hit 45s cooldown
        try {
            $service->sendVerificationOtp($project, $project->client_email, '10.30.0.2');
            $this->fail('Expected resend cooldown to block immediate second send.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Tunggu', $exception->getMessage());
        }

        // After 4 more sends across distinct IPs (total 5), the 6th send from a fresh IP must hit project-wide cap
        for ($i = 2; $i <= 5; $i++) {
            RateLimiter::clear($service->projectSendCooldownKey($project));
            $service->sendVerificationOtp($project, $project->client_email, "10.30.0.{$i}");
        }

        RateLimiter::clear($service->projectSendCooldownKey($project));

        try {
            $service->sendVerificationOtp($project, $project->client_email, '10.30.0.99');
            $this->fail('Expected project-wide OTP send cap to block 6th send across IPs.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Batas pengiriman kode verifikasi', $exception->getMessage());
        }

        // Strictly only 1 active unconsumed OTP may exist at any time
        $this->assertSame(
            1,
            ProjectClientOtp::query()->where('project_id', $project->id)->whereNull('consumed_at')->count()
        );
    }

    public function test_p2_04_session_id_is_regenerated_after_successful_otp_verification(): void
    {
        [, $project] = $this->createApprovalScenario();

        $capturedCode = null;
        $component = Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->set('emailInput', $project->client_email)
            ->call('requestOtp')
            ->assertSet('otpSent', true);

        Mail::assertSent(ClientPortalOtpMail::class, function (ClientPortalOtpMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return true;
        });

        $sessionIdBefore = session()->getId();
        $this->assertNotEmpty($sessionIdBefore);

        $component
            ->set('otpInput', (string) $capturedCode)
            ->call('verifyOtp')
            ->assertNotSet('deviceId', null);

        $sessionIdAfter = session()->getId();
        $this->assertNotSame($sessionIdBefore, $sessionIdAfter);

        // Follow-up Livewire action remains functional after session regeneration
        $component->call('pollRoom')->assertHasNoErrors();
    }

    public function test_p2_08_smtp_failure_leaves_no_orphan_otp_preserves_valid_previous_otp_and_does_not_leak_secrets(): void
    {
        [, $project] = $this->createApprovalScenario();
        $service = app(ClientPortalAuthService::class);

        // First OTP succeeds
        $firstCode = null;
        $service->sendVerificationOtp($project, $project->client_email, '10.40.0.1');
        Mail::assertSent(ClientPortalOtpMail::class, function (ClientPortalOtpMail $mail) use (&$firstCode): bool {
            $firstCode = $mail->code;

            return true;
        });

        $firstOtp = ProjectClientOtp::query()->where('project_id', $project->id)->firstOrFail();

        // Clear cooldown & simulate SMTP transport failure containing sensitive credentials in message
        RateLimiter::clear($service->projectSendCooldownKey($project));

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context) use ($project, $firstCode): bool {
                $serialized = json_encode($context) ?: '';

                return str_contains($message, 'OTP email delivery failed')
                    && ($context['project_id'] ?? null) === $project->id
                    && ! str_contains($serialized, 'super-secret-smtp-pass')
                    && ! str_contains($serialized, (string) $project->client_email)
                    && ! str_contains($serialized, (string) $firstCode);
            });

        Mail::shouldReceive('to')
            ->once()
            ->andThrow(new RuntimeException('SMTP auth failed: pass=super-secret-smtp-pass'));

        try {
            $service->sendVerificationOtp($project, $project->client_email, '10.40.0.1');
            $this->fail('Expected SMTP failure to throw friendly InvalidArgumentException.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Gagal mengirim email verifikasi', $exception->getMessage());
            $this->assertStringNotContainsString('super-secret-smtp-pass', $exception->getMessage());
        }

        // No orphan second OTP created AND first OTP remains unconsumed & usable
        $this->assertSame(1, ProjectClientOtp::query()->where('project_id', $project->id)->count());
        $this->assertNull($firstOtp->fresh()->consumed_at);

        $verified = $service->verifyOtpAndBindDevice($project, $project->client_email, (string) $firstCode, 'Chrome', '10.40.0.1');
        $this->assertNotNull($verified['device']->id);
    }

    public function test_p2_14_otp_hash_uses_server_secret_hmac_pepper_and_binds_to_project(): void
    {
        [, $projectA] = $this->createApprovalScenario(['invoice_number' => 'INV-WAVE1-A']);
        [, $projectB] = $this->createApprovalScenario(['invoice_number' => 'INV-WAVE1-B']);
        $service = app(ClientPortalAuthService::class);

        $capturedCode = null;
        $service->sendVerificationOtp($projectA, $projectA->client_email, '10.50.0.1');
        Mail::assertSent(ClientPortalOtpMail::class, function (ClientPortalOtpMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return true;
        });

        $otp = ProjectClientOtp::query()->where('project_id', $projectA->id)->firstOrFail();

        // Must NOT be a raw bcrypt of the 6-digit code
        $this->assertFalse(Hash::check((string) $capturedCode, $otp->code_hash));

        // Copying the exact code_hash onto Project B must fail verification due to project_id HMAC binding
        ProjectClientOtp::query()->create([
            'project_id' => $projectB->id,
            'email' => $projectB->client_email,
            'code_hash' => $otp->code_hash,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        try {
            $service->verifyOtpAndBindDevice($projectB, $projectB->client_email, (string) $capturedCode, 'Chrome', '10.50.0.2');
            $this->fail('Expected OTP hash bound to Project A to fail on Project B.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Kode verifikasi salah', $exception->getMessage());
        }

        // Changing APP_KEY invalidates offline/stolen hash verification
        $originalKey = config('app.key');
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        try {
            $service->verifyOtpAndBindDevice($projectA, $projectA->client_email, (string) $capturedCode, 'Chrome', '10.50.0.3');
            $this->fail('Expected OTP hash to fail verification under a different APP_KEY.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Kode verifikasi salah', $exception->getMessage());
        } finally {
            config(['app.key' => $originalKey]);
        }
    }

    public function test_w1r_02_smtp_timeout_is_explicit_and_strictly_shorter_than_cache_lock_ttl(): void
    {
        $service = app(ClientPortalAuthService::class);

        $smtpTimeout = config('mail.mailers.smtp.timeout');
        $this->assertIsInt($smtpTimeout);
        $this->assertGreaterThan(0, $smtpTimeout);

        $lockTtl = $service->otpSendLockTtlSeconds();
        $this->assertGreaterThan($smtpTimeout, $lockTtl);

        // Scaling SMTP timeout upwards must still keep lock TTL strictly greater
        $originalTimeout = $smtpTimeout;
        config(['mail.mailers.smtp.timeout' => 25]);
        try {
            $this->assertGreaterThan(25, $service->otpSendLockTtlSeconds());
        } finally {
            config(['mail.mailers.smtp.timeout' => $originalTimeout]);
        }
    }

    public function test_w1r_02_stale_send_request_after_lock_expiry_does_not_overwrite_newer_otp(): void
    {
        [, $project] = $this->createApprovalScenario();
        $service = app(ClientPortalAuthService::class);

        // Simulate Request B's newer OTP already active in DB while Request A's slow SMTP finally returns
        $newerCode = '739204';
        $newerOtp = null;

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context) use ($project): bool {
                return str_contains($message, 'Discarded stale client portal OTP send')
                    && ($context['project_id'] ?? null) === $project->id;
            });

        Mail::shouldReceive('to')
            ->once()
            ->andReturnUsing(function () use ($project, $service, $newerCode, &$newerOtp) {
                return new class($project, $service, $newerCode, $newerOtp)
                {
                    public function __construct(
                        private readonly mixed $project,
                        private readonly ClientPortalAuthService $service,
                        private readonly string $newerCode,
                        private mixed &$newerOtp,
                    ) {}

                    public function send(mixed $mailable): void
                    {
                        // Simulate slow SMTP exceeding lock TTL & a newer request B superseding the fence token and writing OTP #2
                        Cache::put($this->service->projectSendFenceKey($this->project), 'newer-request-b-owner', 120);

                        $hashMethod = new \ReflectionMethod(ClientPortalAuthService::class, 'hashOtpCode');
                        $hashMethod->setAccessible(true);
                        $newerHash = $hashMethod->invoke($this->service, $this->project, $this->newerCode);

                        $this->newerOtp = ProjectClientOtp::query()->create([
                            'project_id' => $this->project->id,
                            'email' => $this->project->client_email,
                            'code_hash' => $newerHash,
                            'attempts' => 0,
                            'expires_at' => now()->addMinutes(10),
                        ]);
                    }
                };
            });

        try {
            $service->sendVerificationOtp($project, $project->client_email, '10.60.0.1');
            $this->fail('Expected stale slow OTP send to be discarded without overwriting newer OTP.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('kedaluwarsa karena proses terlalu lama', $exception->getMessage());
        }

        // Request B's newer OTP must remain untouched, unconsumed, and verifiable
        $this->assertNotNull($newerOtp);
        $this->assertSame(1, ProjectClientOtp::query()->where('project_id', $project->id)->count());
        $this->assertNull($newerOtp->fresh()->consumed_at);

        $verified = $service->verifyOtpAndBindDevice($project, $project->client_email, $newerCode, 'Chrome', '10.60.0.2');
        $this->assertNotNull($verified['device']->id);
    }

    public function test_w1r_04_lockout_lasts_full_600_seconds_from_fifth_failure_not_first_failure(): void
    {
        [, $project] = $this->createApprovalScenario();
        $service = app(ClientPortalAuthService::class);

        $capturedCode = null;
        $service->sendVerificationOtp($project, $project->client_email, '10.70.0.1');
        Mail::assertSent(ClientPortalOtpMail::class, function (ClientPortalOtpMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return true;
        });

        $wrongCode = $capturedCode === '111111' ? '222222' : '111111';

        // 1st failure at t = 0s
        try {
            $service->verifyOtpAndBindDevice($project, $project->client_email, $wrongCode, 'Chrome', '10.70.1.1');
            $this->fail('Expected failure #1.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('salah', $exception->getMessage());
        }

        // Advance to t = 590s (10 seconds before the old fixed-window timer would have expired)
        $this->travel(590)->seconds();

        // Failures #2..#5 occur at t = 590s
        for ($i = 2; $i <= 5; $i++) {
            try {
                $service->verifyOtpAndBindDevice($project, $project->client_email, $wrongCode, 'Chrome', "10.70.1.{$i}");
                $this->fail("Expected failure #{$i}.");
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('salah', $exception->getMessage());
            }
        }

        $this->assertSame(600, $service->projectLockoutRemainingSeconds($project));

        // Advance 20 seconds to t = 610s (PAST the old 600s fixed window from failure #1!)
        $this->travel(20)->seconds();
        $this->assertSame(580, $service->projectLockoutRemainingSeconds($project));

        try {
            $service->verifyOtpAndBindDevice($project, $project->client_email, (string) $capturedCode, 'Chrome', '10.70.1.99');
            $this->fail('Expected lockout to remain active past old fixed-window expiry.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('dikunci sementara', $exception->getMessage());
        }

        // At t = 1189s (599s after 5th failure), lockout must STILL be active
        $this->travel(579)->seconds();
        $this->assertSame(1, $service->projectLockoutRemainingSeconds($project));

        // At t = 1191s (601s after 5th failure), lockout finally expires
        $this->travel(2)->seconds();
        $this->assertSame(0, $service->projectLockoutRemainingSeconds($project));
    }
}
