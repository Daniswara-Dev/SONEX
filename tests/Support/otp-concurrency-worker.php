<?php

declare(strict_types=1);

/**
 * Isolated CLI worker spawned by Phase2Wave1ConcurrencyTest to execute real
 * multi-process MySQL + CACHE_STORE=database concurrency tests against sonex_test.
 */

use App\Models\Project;
use App\Services\Chat\ClientPortalAuthService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(2);
}

$action = $argv[1] ?? '';
$projectId = (int) ($argv[2] ?? 0);
$email = (string) ($argv[3] ?? '');
$code = (string) ($argv[4] ?? '');
$ip = (string) ($argv[5] ?? '127.0.0.1');
$startAt = (float) ($argv[6] ?? 0.0);

putenv('APP_ENV=testing');
putenv('DB_CONNECTION=mysql');
putenv('DB_DATABASE=sonex_test');
putenv('CACHE_STORE=database');
putenv('MAIL_MAILER=array');
putenv('BCRYPT_ROUNDS=4');
$_ENV['APP_ENV'] = 'testing';
$_ENV['DB_CONNECTION'] = 'mysql';
$_ENV['DB_DATABASE'] = 'sonex_test';
$_ENV['CACHE_STORE'] = 'database';
$_ENV['MAIL_MAILER'] = 'array';
$_ENV['BCRYPT_ROUNDS'] = '4';

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

config([
    'app.env' => 'testing',
    'database.default' => 'mysql',
    'database.connections.mysql.database' => 'sonex_test',
    'cache.default' => 'database',
    'mail.default' => 'array',
    'hashing.bcrypt.rounds' => 4,
]);
DB::purge('mysql');

if (config('database.connections.mysql.database') !== 'sonex_test') {
    echo json_encode([
        'pid' => getmypid(),
        'ok' => false,
        'error' => 'Refusing to run worker outside sonex_test database.',
    ], JSON_THROW_ON_ERROR).PHP_EOL;
    exit(3);
}

// Warm up this process's independent MySQL connection before the synchronized barrier.
DB::select('SELECT 1');
$project = Project::query()->findOrFail($projectId);

/** @var ClientPortalAuthService $service */
$service = app(ClientPortalAuthService::class);

// Synchronized start barrier so all sibling OS processes collide on InnoDB / cache_locks simultaneously.
while (microtime(true) < $startAt) {
    $remainingUs = (int) (($startAt - microtime(true)) * 1_000_000);
    if ($remainingUs > 1000) {
        usleep(min($remainingUs - 500, 10_000));
    }
}

$started = microtime(true);

try {
    if ($action === 'verify') {
        $result = $service->verifyOtpAndBindDevice(
            project: $project,
            submittedEmail: $email,
            submittedCode: $code,
            userAgent: 'MultiProcessWorker',
            ip: $ip,
        );

        echo json_encode([
            'pid' => getmypid(),
            'ok' => true,
            'device_id' => $result['device']->id,
            'error' => null,
            'elapsed_ms' => round((microtime(true) - $started) * 1000, 2),
        ], JSON_THROW_ON_ERROR).PHP_EOL;
        exit(0);
    }

    if ($action === 'send') {
        $service->sendVerificationOtp(
            project: $project,
            submittedEmail: $email,
            ip: $ip,
        );

        echo json_encode([
            'pid' => getmypid(),
            'ok' => true,
            'device_id' => null,
            'error' => null,
            'elapsed_ms' => round((microtime(true) - $started) * 1000, 2),
        ], JSON_THROW_ON_ERROR).PHP_EOL;
        exit(0);
    }

    throw new InvalidArgumentException("Unknown worker action: {$action}");
} catch (Throwable $exception) {
    echo json_encode([
        'pid' => getmypid(),
        'ok' => false,
        'device_id' => null,
        'exception' => $exception::class,
        'error' => $exception->getMessage(),
        'elapsed_ms' => round((microtime(true) - $started) * 1000, 2),
    ], JSON_THROW_ON_ERROR).PHP_EOL;
    exit(0);
}
