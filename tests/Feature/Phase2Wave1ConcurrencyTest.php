<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use App\Models\Project;
use App\Models\ProjectClientDevice;
use App\Models\ProjectClientOtp;
use App\Models\User;
use App\Services\Chat\ClientPortalAuthService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Real multi-process MySQL (sonex_test) + CACHE_STORE=database concurrency tests (W1R-01, W1R-02, W1R-06).
 *
 * Intentionally does NOT use RefreshDatabase transaction wrapping so separate OS child processes
 * with independent MySQL connections genuinely see committed rows and contend on real InnoDB
 * row locks (FOR UPDATE) and MySQL cache/cache_locks tables.
 */
class Phase2Wave1ConcurrencyTest extends TestCase
{
    /** @var list<int> */
    private array $createdUserIds = [];

    /** @var list<int> */
    private array $createdProjectIds = [];

    /** @var list<string> */
    private array $createdCacheKeys = [];

    private string $originalCacheDefault = 'array';

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'sonex_test') {
            $this->markTestSkipped('Multi-process concurrency tests require MySQL database sonex_test.');
        }

        if (! Schema::hasTable('cache') || ! Schema::hasTable('cache_locks') || ! Schema::hasTable('project_client_otps')) {
            $this->markTestSkipped('Required tables (cache, cache_locks, project_client_otps) are not present in sonex_test.');
        }

        $this->originalCacheDefault = (string) config('cache.default', 'array');
        config(['cache.default' => 'database']);
        Cache::setDefaultDriver('database');
    }

    protected function tearDown(): void
    {
        try {
            $prefix = (string) config('cache.prefix', '');

            foreach ($this->createdCacheKeys as $rawKey) {
                Cache::store('database')->forget($rawKey);
                Cache::store('database')->forget($rawKey.':timer');
                DB::table('cache_locks')->where('key', $prefix.$rawKey)->delete();
            }

            if ($this->createdProjectIds !== []) {
                ProjectClientDevice::query()->whereIn('project_id', $this->createdProjectIds)->delete();
                ProjectClientOtp::query()->whereIn('project_id', $this->createdProjectIds)->delete();
                Project::query()->whereIn('id', $this->createdProjectIds)->delete();
            }

            if ($this->createdUserIds !== []) {
                User::query()->whereIn('id', $this->createdUserIds)->delete();
            }
        } finally {
            config(['cache.default' => $this->originalCacheDefault]);
            Cache::setDefaultDriver($this->originalCacheDefault);
            parent::tearDown();
        }
    }

    public function test_w1r_06_multiprocess_concurrent_otp_verification_creates_exactly_one_device_on_mysql_and_database_cache(): void
    {
        $project = $this->createCommittedProject();
        $service = app(ClientPortalAuthService::class);
        $validCode = '654321';

        $this->insertCommittedOtp($project, $validCode);

        $this->trackProjectCacheKeys($project, ['10.91.0.1', '10.91.0.2', '10.91.0.3', '10.91.0.4']);

        $startAt = microtime(true) + 0.45;
        $results = $this->runParallelWorkers([
            ['verify', (string) $project->id, $project->client_email, $validCode, '10.91.0.1', sprintf('%.6f', $startAt)],
            ['verify', (string) $project->id, $project->client_email, $validCode, '10.91.0.2', sprintf('%.6f', $startAt)],
            ['verify', (string) $project->id, $project->client_email, $validCode, '10.91.0.3', sprintf('%.6f', $startAt)],
            ['verify', (string) $project->id, $project->client_email, $validCode, '10.91.0.4', sprintf('%.6f', $startAt)],
        ]);

        // Prove genuinely separate OS processes executed
        $pids = array_unique(array_column($results, 'pid'));
        $this->assertCount(4, $pids, 'Expected 4 distinct OS child processes.');

        $succeeded = array_values(array_filter($results, fn (array $r): bool => $r['ok'] === true));
        $failed = array_values(array_filter($results, fn (array $r): bool => $r['ok'] === false));

        $this->assertCount(1, $succeeded, 'Exactly 1 concurrent process may verify the single-use OTP: '.json_encode($results));
        $this->assertCount(3, $failed, 'Exactly 3 concurrent processes must be rejected: '.json_encode($results));

        foreach ($failed as $row) {
            $this->assertStringContainsString('kedaluwarsa atau tidak berlaku', (string) $row['error']);
        }

        $this->assertSame(1, ProjectClientDevice::query()->where('project_id', $project->id)->count());
        $this->assertSame(1, ProjectClientOtp::query()->where('project_id', $project->id)->whereNotNull('consumed_at')->count());
        $this->assertSame(0, $service->projectLockoutRemainingSeconds($project));
    }

    public function test_w1r_01_and_w1r_06_multiprocess_wrong_attempts_after_resend_enforce_atomic_five_failure_lockout(): void
    {
        $project = $this->createCommittedProject();
        $service = app(ClientPortalAuthService::class);

        $this->trackProjectCacheKeys($project, [
            '10.92.0.1', '10.92.0.2', '10.92.0.3',
            '10.92.1.1', '10.92.1.2', '10.92.1.3', '10.92.1.4', '10.92.1.5',
        ]);

        // OTP #1: accumulate 3 failed attempts (DB attempts=3, project failure counter=3 in MySQL cache table)
        $otp1 = $this->insertCommittedOtp($project, '112233');
        for ($i = 1; $i <= 3; $i++) {
            try {
                $service->verifyOtpAndBindDevice($project, $project->client_email, '999999', 'Chrome', "10.92.0.{$i}");
                $this->fail('Expected wrong OTP to fail.');
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringContainsString('salah', $exception->getMessage());
            }
        }

        // Simulate resend -> OTP #1 consumed, OTP #2 created fresh with attempts = 0
        $otp1->forceFill(['consumed_at' => now()])->save();
        $otp2 = $this->insertCommittedOtp($project, '445566');

        // Spawn 5 real parallel OS processes from 5 distinct IPs all submitting wrong codes simultaneously
        $startAt = microtime(true) + 0.45;
        $results = $this->runParallelWorkers([
            ['verify', (string) $project->id, $project->client_email, '888888', '10.92.1.1', sprintf('%.6f', $startAt)],
            ['verify', (string) $project->id, $project->client_email, '888888', '10.92.1.2', sprintf('%.6f', $startAt)],
            ['verify', (string) $project->id, $project->client_email, '888888', '10.92.1.3', sprintf('%.6f', $startAt)],
            ['verify', (string) $project->id, $project->client_email, '888888', '10.92.1.4', sprintf('%.6f', $startAt)],
            ['verify', (string) $project->id, $project->client_email, '888888', '10.92.1.5', sprintf('%.6f', $startAt)],
        ]);

        $pids = array_unique(array_column($results, 'pid'));
        $this->assertCount(5, $pids, 'Expected 5 distinct OS child processes.');

        $wrongCount = count(array_filter($results, fn (array $r): bool => str_contains((string) $r['error'], 'salah')));
        $lockedCount = count(array_filter($results, fn (array $r): bool => str_contains((string) $r['error'], 'dikunci sementara')));

        // Strictly 2 more wrong attempts allowed (3 prior + 2 = 5 total), remaining 3 MUST hit atomic lockout!
        $this->assertSame(2, $wrongCount, 'Expected strictly 2 wrong-code evaluations before lockout: '.json_encode($results));
        $this->assertSame(3, $lockedCount, 'Expected strictly 3 parallel requests blocked by atomic lockout: '.json_encode($results));

        // Verify in MySQL that OTP #2 recorded strictly 2 attempts (proving zero race bypass across resend)
        $this->assertSame(2, (int) $otp2->fresh()->attempts);
        $this->assertGreaterThanOrEqual(590, $service->projectLockoutRemainingSeconds($project));
    }

    public function test_w1r_06_database_cache_store_serializes_concurrent_send_via_cache_locks_table(): void
    {
        $project = $this->createCommittedProject();
        $service = app(ClientPortalAuthService::class);
        $lockKey = $service->projectSendLockKey($project);
        $prefix = (string) config('cache.prefix', '');

        $this->trackProjectCacheKeys($project, ['10.93.0.1']);

        // Acquire a real DatabaseLock in MySQL sonex_test.cache_locks
        $lock = Cache::store('database')->lock($lockKey, $service->otpSendLockTtlSeconds());
        $this->assertTrue($lock->get());

        try {
            $this->assertTrue(
                DB::table('cache_locks')->where('key', $prefix.$lockKey)->exists(),
                'Expected active DatabaseLock row in sonex_test.cache_locks.'
            );

            // A separate OS process using CACHE_STORE=database must be blocked by this DB lock
            $results = $this->runParallelWorkers([
                ['send', (string) $project->id, $project->client_email, '', '10.93.0.1', sprintf('%.6f', microtime(true) + 0.1)],
            ]);

            $this->assertCount(1, $results);
            $this->assertNotSame(getmypid(), $results[0]['pid']);
            $this->assertFalse($results[0]['ok']);
            $this->assertStringContainsString('sedang diproses', (string) $results[0]['error']);
            $this->assertSame(0, ProjectClientOtp::query()->where('project_id', $project->id)->count());
        } finally {
            $lock->release();
        }

        $this->assertFalse(
            DB::table('cache_locks')->where('key', $prefix.$lockKey)->exists(),
            'Expected DatabaseLock row to be removed after release.'
        );
    }

    private function createCommittedProject(): Project
    {
        $suffix = Str::lower(Str::random(10));

        $user = User::query()->create([
            'name' => 'Concurrency Test Freelancer',
            'email' => "concurrency-{$suffix}@sonex.test",
            'password' => bcrypt('password'),
            'hourly_rate' => 150000,
        ]);
        $this->createdUserIds[] = $user->id;

        $project = new Project([
            'title' => "Concurrency Project {$suffix}",
            'client_name' => 'Budi Concurrency',
            'client_email' => "client-{$suffix}@example.test",
            'raw_brief' => 'Brief pengujian concurrency multi-proses MySQL.',
            'base_budget' => 2_000_000,
            'max_revisions' => 2,
            'used_revisions' => 0,
            'risk_score' => 10,
            'risk_level' => RiskLevel::SAFE,
            'status' => ProjectStatus::ACTIVE,
            'chat_enabled' => true,
        ]);
        $project->user_id = $user->id;
        $project->approved_addon_total = 0;
        $project->chat_room_token = bin2hex(random_bytes(24));
        $project->save();

        $this->createdProjectIds[] = $project->id;

        return $project;
    }

    private function insertCommittedOtp(Project $project, string $plainCode): ProjectClientOtp
    {
        $service = app(ClientPortalAuthService::class);
        $hashMethod = new ReflectionMethod(ClientPortalAuthService::class, 'hashOtpCode');
        $hashMethod->setAccessible(true);
        $codeHash = (string) $hashMethod->invoke($service, $project, $plainCode);

        return ProjectClientOtp::query()->create([
            'project_id' => $project->id,
            'email' => $project->client_email,
            'code_hash' => $codeHash,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);
    }

    /**
     * @param  list<string>  $ips
     */
    private function trackProjectCacheKeys(Project $project, array $ips): void
    {
        $service = app(ClientPortalAuthService::class);

        $this->createdCacheKeys[] = $service->projectLockoutKey($project);
        $this->createdCacheKeys[] = $service->projectSendLimitKey($project);
        $this->createdCacheKeys[] = $service->projectSendCooldownKey($project);
        $this->createdCacheKeys[] = $service->projectSendLockKey($project);
        $this->createdCacheKeys[] = $service->projectSendFenceKey($project);

        foreach ($ips as $ip) {
            $this->createdCacheKeys[] = "client-otp-send:{$project->id}:{$ip}";
            $this->createdCacheKeys[] = "client-otp-verify:{$project->id}:{$ip}";
        }

        // Ensure clean state before test starts
        foreach ($this->createdCacheKeys as $key) {
            RateLimiter::clear($key);
            Cache::store('database')->forget($key);
        }
    }

    /**
     * Spawn genuinely parallel PHP child processes and decode their JSON responses.
     *
     * @param  list<list<string>>  $workerArgsList
     * @return list<array<string, mixed>>
     */
    private function runParallelWorkers(array $workerArgsList): array
    {
        $workerScript = base_path('tests/Support/otp-concurrency-worker.php');
        $processes = [];

        foreach ($workerArgsList as $args) {
            $command = array_merge([PHP_BINARY, $workerScript], $args);
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $proc = proc_open($command, $descriptors, $pipes, base_path());
            $this->assertIsResource($proc, 'Failed to spawn PHP concurrency worker process.');
            fclose($pipes[0]);

            $processes[] = [
                'proc' => $proc,
                'stdout' => $pipes[1],
                'stderr' => $pipes[2],
            ];
        }

        $results = [];

        foreach ($processes as $entry) {
            $stdout = trim((string) stream_get_contents($entry['stdout']));
            $stderr = trim((string) stream_get_contents($entry['stderr']));
            fclose($entry['stdout']);
            fclose($entry['stderr']);
            $exitCode = proc_close($entry['proc']);

            $this->assertSame(0, $exitCode, "Worker exited with {$exitCode}. STDERR: {$stderr} STDOUT: {$stdout}");

            $decoded = json_decode($stdout, true);
            $this->assertIsArray($decoded, "Invalid worker JSON output: {$stdout}. STDERR: {$stderr}");
            $results[] = $decoded;
        }

        return $results;
    }
}
