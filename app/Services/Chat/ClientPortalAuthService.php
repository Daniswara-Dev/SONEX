<?php

namespace App\Services\Chat;

use App\Mail\ClientPortalOtpMail;
use App\Models\Project;
use App\Models\ProjectClientDevice;
use App\Models\ProjectClientOtp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ClientPortalAuthService
{
    private const OTP_EXPIRY_MINUTES = 10;

    private const OTP_RESEND_COOLDOWN_SECONDS = 60;

    private const COOKIE_DAYS = 30;

    private const MAX_SEND_PER_IP = 5;

    private const MAX_SEND_PER_PROJECT = 5;

    private const MAX_VERIFY_PER_IP = 8;

    private const MAX_FAILURES_LOCKOUT = 5;

    private const LOCKOUT_SECONDS = 600;

    private const DEFAULT_SMTP_TIMEOUT_SECONDS = 10;

    private const SEND_LOCK_BUFFER_SECONDS = 20;

    private const MIN_SEND_LOCK_TTL_SECONDS = 30;

    public function cookieName(Project $project): string
    {
        return 'sonex_client_device_'.$project->id;
    }

    public function maskEmailHint(string $email): string
    {
        $trimmed = trim($email);

        if (! str_contains($trimmed, '@')) {
            return '******';
        }

        [$local, $domain] = explode('@', $trimmed, 2);
        $firstChar = mb_substr($local, 0, 1);

        return ($firstChar !== '' ? $firstChar : '').'******@'.$domain;
    }

    public function resolveVerifiedDevice(Project $project, ?string $rawToken = null): ?ProjectClientDevice
    {
        $token = $rawToken ?? (string) request()->cookie($this->cookieName($project), '');

        if (strlen($token) < 32) {
            return null;
        }

        $device = ProjectClientDevice::query()
            ->where('project_id', $project->id)
            ->where('device_token_hash', hash('sha256', $token))
            ->whereNull('revoked_at')
            ->where('verified_at', '>=', now()->subDays(self::COOKIE_DAYS))
            ->first();

        if ($device === null) {
            return null;
        }

        if ($device->last_active_at === null || $device->last_active_at->lt(now()->subMinute())) {
            $device->forceFill(['last_active_at' => now()])->save();
        }

        return $device;
    }

    public function sendVerificationOtp(Project $project, ?string $submittedEmail = null, string $ip = '127.0.0.1'): void
    {
        $ipThrottleKey = "client-otp-send:{$project->id}:{$ip}";

        if (RateLimiter::tooManyAttempts($ipThrottleKey, self::MAX_SEND_PER_IP)) {
            throw new InvalidArgumentException('Terlalu banyak permintaan kode verifikasi. Tunggu beberapa menit lalu coba lagi.');
        }

        RateLimiter::hit($ipThrottleKey, self::LOCKOUT_SECONDS);

        if ($this->isInvitationExpired($project)) {
            throw new InvalidArgumentException('Link undangan sudah kedaluwarsa. Minta freelancer mengirim ulang undangan portal.');
        }

        $normalizedExpected = mb_strtolower(trim((string) $project->client_email));

        if ($normalizedExpected === '') {
            throw new InvalidArgumentException('Proyek ini belum memiliki email klien resmi. Hubungi freelancer Anda.');
        }

        // Mode otomatis ($submittedEmail === null) memakai email dari database.
        // Email dari URL/parameter frontend tidak pernah dipercaya sebagai tujuan pengiriman.
        if ($submittedEmail !== null) {
            $normalizedSubmitted = mb_strtolower(trim($submittedEmail));

            if ($normalizedSubmitted === '' || ! hash_equals($normalizedExpected, $normalizedSubmitted)) {
                throw new InvalidArgumentException('Alamat email tidak sesuai dengan email klien resmi yang terdaftar pada proyek ini.');
            }
        }

        $lockoutRemaining = $this->projectLockoutRemainingSeconds($project);
        if ($lockoutRemaining > 0) {
            throw $this->lockoutException($lockoutRemaining);
        }

        $projectSendKey = $this->projectSendLimitKey($project);
        if (RateLimiter::tooManyAttempts($projectSendKey, self::MAX_SEND_PER_PROJECT)) {
            throw new InvalidArgumentException('Batas pengiriman kode verifikasi untuk proyek ini telah tercapai. Tunggu beberapa menit lalu coba lagi.');
        }

        $cooldownKey = $this->projectSendCooldownKey($project);
        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            $availableIn = RateLimiter::availableIn($cooldownKey);

            throw new InvalidArgumentException("Tunggu {$availableIn} detik sebelum meminta kode verifikasi baru.");
        }

        // Guardrail W1R-02: TTL cache lock selalu lebih panjang daripada SMTP timeout eksplisit.
        $lockTtlSeconds = $this->otpSendLockTtlSeconds();
        $lock = Cache::lock($this->projectSendLockKey($project), $lockTtlSeconds);
        if (! $lock->get()) {
            throw new InvalidArgumentException('Permintaan kode verifikasi sedang diproses. Tunggu beberapa detik lalu coba lagi.');
        }

        try {
            // Re-check inside lock to serialize concurrent OTP send requests
            $lockoutRemaining = $this->projectLockoutRemainingSeconds($project);
            if ($lockoutRemaining > 0) {
                throw $this->lockoutException($lockoutRemaining);
            }

            if (RateLimiter::tooManyAttempts($projectSendKey, self::MAX_SEND_PER_PROJECT)) {
                throw new InvalidArgumentException('Batas pengiriman kode verifikasi untuk proyek ini telah tercapai. Tunggu beberapa menit lalu coba lagi.');
            }

            if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
                $availableIn = RateLimiter::availableIn($cooldownKey);

                throw new InvalidArgumentException("Tunggu {$availableIn} detik sebelum meminta kode verifikasi baru.");
            }

            $fenceKey = $this->projectSendFenceKey($project);
            $fenceToken = (string) $lock->owner();
            $lockDeadline = now()->getTimestamp() + $lockTtlSeconds;
            Cache::put($fenceKey, $fenceToken, $lockTtlSeconds + 60);

            $project->loadMissing('user');

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $codeHash = $this->hashOtpCode($project, $code);

            // Guardrail P2-08: kirim email dulu sebelum menulis OTP baru atau menghanguskan OTP lama.
            // Jika SMTP gagal, tidak ada OTP aktif yatim di DB dan tidak ada detail sensitif yang dicatat ke log.
            try {
                Mail::to($project->client_email)->send(new ClientPortalOtpMail(
                    code: $code,
                    projectTitle: $project->title,
                    clientName: $project->client_name,
                    freelancerName: $project->user?->name ?? 'Freelancer SONEX',
                    expiresInMinutes: self::OTP_EXPIRY_MINUTES,
                ));
            } catch (Throwable $exception) {
                Log::warning('Client portal OTP email delivery failed.', [
                    'project_id' => $project->id,
                    'exception' => $exception::class,
                ]);

                throw new InvalidArgumentException('Gagal mengirim email verifikasi. Coba lagi beberapa saat.');
            }

            // Guardrail W1R-02: verifikasi ulang fencing token, deadline lock, lockout, dan cooldown
            // di dalam transaksi terkunci sebelum menulis OTP baru agar request lambat tidak menimpa OTP terbaru.
            $sendOutcome = DB::transaction(function () use (
                $project,
                $codeHash,
                $fenceKey,
                $fenceToken,
                $lockDeadline,
                $projectSendKey,
                $cooldownKey,
            ): array {
                Project::query()
                    ->whereKey($project->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (Cache::get($fenceKey) !== $fenceToken || now()->getTimestamp() >= $lockDeadline) {
                    return ['status' => 'stale_lock'];
                }

                $lockoutRemaining = $this->projectLockoutRemainingSeconds($project);
                if ($lockoutRemaining > 0) {
                    return ['status' => 'locked_out', 'retry_after' => $lockoutRemaining];
                }

                if (RateLimiter::tooManyAttempts($projectSendKey, self::MAX_SEND_PER_PROJECT)) {
                    return ['status' => 'send_cap'];
                }

                if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
                    return ['status' => 'cooldown', 'retry_after' => RateLimiter::availableIn($cooldownKey)];
                }

                ProjectClientOtp::query()
                    ->where('project_id', $project->id)
                    ->whereNull('consumed_at')
                    ->update(['consumed_at' => now()]);

                ProjectClientOtp::query()->create([
                    'project_id' => $project->id,
                    'email' => $project->client_email,
                    'code_hash' => $codeHash,
                    'attempts' => 0,
                    'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                ]);

                RateLimiter::hit($projectSendKey, self::LOCKOUT_SECONDS);
                RateLimiter::hit($cooldownKey, self::OTP_RESEND_COOLDOWN_SECONDS);

                return ['status' => 'stored'];
            });

            if ($sendOutcome['status'] === 'stale_lock') {
                Log::warning('Discarded stale client portal OTP send after lock expiry or supersession.', [
                    'project_id' => $project->id,
                ]);

                throw new InvalidArgumentException('Permintaan kode verifikasi sebelumnya kedaluwarsa karena proses terlalu lama. Silakan gunakan kode terbaru atau coba lagi.');
            }

            if ($sendOutcome['status'] === 'locked_out') {
                throw $this->lockoutException((int) $sendOutcome['retry_after']);
            }

            if ($sendOutcome['status'] === 'send_cap') {
                throw new InvalidArgumentException('Batas pengiriman kode verifikasi untuk proyek ini telah tercapai. Tunggu beberapa menit lalu coba lagi.');
            }

            if ($sendOutcome['status'] === 'cooldown') {
                $availableIn = (int) $sendOutcome['retry_after'];

                throw new InvalidArgumentException("Tunggu {$availableIn} detik sebelum meminta kode verifikasi baru.");
            }
        } finally {
            $lock->release();
        }
    }

    public function latestActiveOtp(Project $project): ?ProjectClientOtp
    {
        $normalizedEmail = mb_strtolower(trim((string) $project->client_email));

        if ($normalizedEmail === '') {
            return null;
        }

        $otp = ProjectClientOtp::query()
            ->where('project_id', $project->id)
            ->whereNull('consumed_at')
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->latest('id')
            ->first();

        return ($otp !== null && $otp->isUsable()) ? $otp : null;
    }

    public function hasActiveOtp(Project $project): bool
    {
        return $this->latestActiveOtp($project) !== null;
    }

    public function resendCooldownRemaining(Project $project): int
    {
        $cacheRemaining = RateLimiter::tooManyAttempts($this->projectSendCooldownKey($project), 1)
            ? RateLimiter::availableIn($this->projectSendCooldownKey($project))
            : 0;

        $latest = $this->latestActiveOtp($project);
        $dbRemaining = 0;

        if ($latest !== null && $latest->created_at !== null) {
            $availableAt = $latest->created_at->copy()->addSeconds(self::OTP_RESEND_COOLDOWN_SECONDS);
            $dbRemaining = max(0, (int) ceil(now()->diffInSeconds($availableAt, false)));
        }

        return max($cacheRemaining, $dbRemaining);
    }

    public function otpResendCooldownSeconds(): int
    {
        return self::OTP_RESEND_COOLDOWN_SECONDS;
    }

    public function otpExpiryMinutes(): int
    {
        return self::OTP_EXPIRY_MINUTES;
    }

    public function isInvitationExpired(Project $project): bool
    {
        return $project->client_portal_invitation_expires_at !== null
            && $project->client_portal_invitation_expires_at->isPast();
    }

    /**
     * @return array{device: ProjectClientDevice, raw_token: string}
     */
    public function verifyOtpAndBindDevice(
        Project $project,
        string $submittedEmail,
        string $submittedCode,
        ?string $userAgent = null,
        string $ip = '127.0.0.1',
    ): array {
        $ipThrottleKey = "client-otp-verify:{$project->id}:{$ip}";

        if (RateLimiter::tooManyAttempts($ipThrottleKey, self::MAX_VERIFY_PER_IP)) {
            throw new InvalidArgumentException('Terlalu banyak percobaan kode OTP. Tunggu beberapa menit lalu minta kode baru.');
        }

        RateLimiter::hit($ipThrottleKey, self::LOCKOUT_SECONDS);

        if ($this->isInvitationExpired($project)) {
            throw new InvalidArgumentException('Link undangan sudah kedaluwarsa. Minta freelancer mengirim ulang undangan portal.');
        }

        $normalizedSubmitted = mb_strtolower(trim($submittedEmail));
        $normalizedExpected = mb_strtolower(trim((string) $project->client_email));

        if ($normalizedSubmitted === '' || $normalizedExpected === '' || ! hash_equals($normalizedExpected, $normalizedSubmitted)) {
            throw new InvalidArgumentException('Alamat email tidak sesuai dengan email klien proyek ini.');
        }

        // Fast-path pre-check sebelum memasuki transaksi terkunci
        $lockoutRemaining = $this->projectLockoutRemainingSeconds($project);
        if ($lockoutRemaining > 0) {
            throw $this->lockoutException($lockoutRemaining);
        }

        $cleanCode = preg_replace('/\D+/', '', $submittedCode) ?? '';

        if (strlen($cleanCode) !== 6) {
            throw new InvalidArgumentException('Masukkan 6 digit kode verifikasi yang dikirim ke email Anda.');
        }

        // Guardrail P2-01, W1R-01 & W1R-04: serialisasi verifikasi OTP sekaligus cek & increment
        // project-wide lockout di dalam DB transaction + Project::lockForUpdate().
        $outcome = DB::transaction(function () use ($project, $normalizedExpected, $cleanCode, $userAgent): array {
            Project::query()
                ->whereKey($project->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockoutRemaining = $this->projectLockoutRemainingSeconds($project);
            if ($lockoutRemaining > 0) {
                return [
                    'status' => 'locked_out',
                    'retry_after' => $lockoutRemaining,
                ];
            }

            $otp = ProjectClientOtp::query()
                ->where('project_id', $project->id)
                ->whereNull('consumed_at')
                ->whereRaw('LOWER(email) = ?', [$normalizedExpected])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($otp === null || ! $otp->isUsable()) {
                return ['status' => 'expired'];
            }

            if (! $this->verifyOtpCodeHash($project, $cleanCode, $otp->code_hash)) {
                $otp->forceFill(['attempts' => $otp->attempts + 1])->save();
                $this->recordProjectVerificationFailure($project);

                return ['status' => 'invalid'];
            }

            $otp->forceFill(['consumed_at' => now()])->save();

            $rawToken = bin2hex(random_bytes(32));

            $device = ProjectClientDevice::query()->create([
                'project_id' => $project->id,
                'verified_email' => $project->client_email,
                'device_label' => $this->describeDevice($userAgent),
                'device_token_hash' => hash('sha256', $rawToken),
                'verified_at' => now(),
                'last_active_at' => now(),
            ]);

            $this->clearProjectLockout($project);

            return [
                'status' => 'verified',
                'device' => $device,
                'raw_token' => $rawToken,
            ];
        });

        if ($outcome['status'] === 'locked_out') {
            throw $this->lockoutException((int) $outcome['retry_after']);
        }

        if ($outcome['status'] === 'expired') {
            throw new InvalidArgumentException('Kode verifikasi sudah kedaluwarsa atau tidak berlaku. Silakan kirim ulang kode baru.');
        }

        if ($outcome['status'] === 'invalid') {
            throw new InvalidArgumentException('Kode verifikasi salah. Periksa kembali email terbaru di kotak masuk Anda.');
        }

        Cookie::queue(cookie(
            name: $this->cookieName($project),
            value: $outcome['raw_token'],
            minutes: 60 * 24 * self::COOKIE_DAYS,
            path: '/',
            domain: null,
            secure: app()->environment('production') || request()->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'Lax',
        ));

        return [
            'device' => $outcome['device'],
            'raw_token' => $outcome['raw_token'],
        ];
    }

    public function projectLockoutKey(Project $project): string
    {
        return "client-otp-lockout:{$project->id}:".hash('sha256', mb_strtolower(trim((string) $project->client_email)));
    }

    public function projectLockoutRemainingSeconds(Project $project): int
    {
        $state = Cache::get($this->projectLockoutKey($project));

        if (! is_array($state)) {
            return 0;
        }

        $lockedUntil = (int) ($state['locked_until'] ?? 0);
        $now = now()->getTimestamp();

        if ($lockedUntil <= $now) {
            return 0;
        }

        return $lockedUntil - $now;
    }

    public function clearProjectLockout(Project $project): void
    {
        Cache::forget($this->projectLockoutKey($project));
    }

    public function projectSendLockKey(Project $project): string
    {
        return "client-otp-send-lock:{$project->id}";
    }

    public function projectSendFenceKey(Project $project): string
    {
        return "client-otp-send-fence:{$project->id}";
    }

    public function otpSendLockTtlSeconds(): int
    {
        $smtpTimeout = (int) config('mail.mailers.smtp.timeout', self::DEFAULT_SMTP_TIMEOUT_SECONDS);
        if ($smtpTimeout <= 0) {
            $smtpTimeout = self::DEFAULT_SMTP_TIMEOUT_SECONDS;
        }

        return max(self::MIN_SEND_LOCK_TTL_SECONDS, $smtpTimeout + self::SEND_LOCK_BUFFER_SECONDS);
    }

    public function projectSendLimitKey(Project $project): string
    {
        return "client-otp-send-project:{$project->id}:".hash('sha256', mb_strtolower(trim((string) $project->client_email)));
    }

    public function projectSendCooldownKey(Project $project): string
    {
        return "client-otp-cooldown:{$project->id}:".hash('sha256', mb_strtolower(trim((string) $project->client_email)));
    }

    private function recordProjectVerificationFailure(Project $project): int
    {
        $lockoutKey = $this->projectLockoutKey($project);
        $now = now()->getTimestamp();
        $state = Cache::get($lockoutKey);

        $failures = 0;
        $windowExpiresAt = $now + self::LOCKOUT_SECONDS;

        if (is_array($state)) {
            $existingWindow = (int) ($state['window_expires_at'] ?? 0);
            if ($existingWindow > $now) {
                $failures = (int) ($state['failures'] ?? 0);
                $windowExpiresAt = $existingWindow;
            }
        }

        $failures++;

        if ($failures >= self::MAX_FAILURES_LOCKOUT) {
            // Guardrail W1R-04: kunci aktif selama 600 detik penuh sejak kegagalan kelima.
            Cache::put($lockoutKey, [
                'failures' => 0,
                'window_expires_at' => 0,
                'locked_until' => $now + self::LOCKOUT_SECONDS,
            ], self::LOCKOUT_SECONDS);

            return self::LOCKOUT_SECONDS;
        }

        Cache::put($lockoutKey, [
            'failures' => $failures,
            'window_expires_at' => $windowExpiresAt,
            'locked_until' => 0,
        ], max(1, $windowExpiresAt - $now));

        return 0;
    }

    private function lockoutException(int $remainingSeconds): InvalidArgumentException
    {
        $remainingMinutes = max(1, (int) ceil($remainingSeconds / 60));

        return new InvalidArgumentException(
            "Verifikasi portal sedang dikunci sementara karena terlalu banyak percobaan gagal. Tunggu {$remainingMinutes} menit ({$remainingSeconds} detik) lalu coba lagi."
        );
    }

    public function describeDevice(?string $userAgent): string
    {
        $ua = (string) $userAgent;

        if ($ua === '') {
            return 'Browser Terverifikasi';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Web',
        };

        return "{$browser} · {$os}";
    }

    private function hashOtpCode(Project $project, string $code): string
    {
        return Hash::make($this->otpHmacDigest($project, $code));
    }

    private function verifyOtpCodeHash(Project $project, string $code, string $storedHash): bool
    {
        return Hash::check($this->otpHmacDigest($project, $code), $storedHash);
    }

    private function otpHmacDigest(Project $project, string $code): string
    {
        $secret = (string) config('app.key');

        if ($secret === '') {
            throw new RuntimeException('APP_KEY wajib dikonfigurasi untuk keamanan hashing OTP.');
        }

        // Base64 HMAC-SHA256 = 44 byte (< 72 byte batas bcrypt) dan mengikat project_id + secret server
        return base64_encode(hash_hmac('sha256', "sonex-client-otp-v1|{$project->id}|{$code}", $secret, true));
    }
}
