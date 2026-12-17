<?php

namespace App\Services\Chat;

use App\Mail\ClientPortalOtpMail;
use App\Models\Project;
use App\Models\ProjectClientDevice;
use App\Models\ProjectClientOtp;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Throwable;

class ClientPortalAuthService
{
    private const OTP_EXPIRY_MINUTES = 10;

    private const OTP_RESEND_COOLDOWN_SECONDS = 60;

    private const COOKIE_DAYS = 30;

    public function cookieName(Project $project): string
    {
        return 'sonex_client_device_'.$project->id;
    }

    public function maskEmailHint(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);
        $visibleStart = mb_substr($local, 0, min(2, mb_strlen($local)));
        $visibleEnd = mb_strlen($local) > 3 ? mb_substr($local, -1) : '';

        return $visibleStart.'***'.$visibleEnd.'@'.$domain;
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
        $throttleKey = "client-otp-send:{$project->id}:{$ip}";

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw new InvalidArgumentException('Terlalu banyak permintaan kode verifikasi. Tunggu beberapa menit lalu coba lagi.');
        }

        RateLimiter::hit($throttleKey, 600);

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

            if ($normalizedSubmitted === '' || $normalizedSubmitted !== $normalizedExpected) {
                throw new InvalidArgumentException('Alamat email tidak sesuai dengan email klien resmi yang terdaftar pada proyek ini.');
            }
        }

        $project->loadMissing('user');

        // Hanguskan OTP lama yang belum terpakai
        ProjectClientOtp::query()
            ->where('project_id', $project->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = ProjectClientOtp::query()->create([
            'project_id' => $project->id,
            'email' => $project->client_email,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
        ]);

        // Guardrail: selalu kirim ke $project->client_email dari database
        try {
            Mail::to($project->client_email)->send(new ClientPortalOtpMail(
                code: $code,
                projectTitle: $project->title,
                clientName: $project->client_name,
                freelancerName: $project->user?->name ?? 'Freelancer SONEX',
                expiresInMinutes: self::OTP_EXPIRY_MINUTES,
            ));
        } catch (Throwable $exception) {
            // Jangan tinggalkan OTP yang tidak pernah sampai ke inbox klien.
            $otp->delete();
            report($exception);

            throw new InvalidArgumentException('Kode verifikasi gagal dikirim ke email klien. Periksa konfigurasi email server lalu coba kirim ulang.');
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
        $latest = $this->latestActiveOtp($project);

        if ($latest === null || $latest->created_at === null) {
            return 0;
        }

        $availableAt = $latest->created_at->copy()->addSeconds(self::OTP_RESEND_COOLDOWN_SECONDS);

        return max(0, (int) ceil(now()->diffInSeconds($availableAt, false)));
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
        $throttleKey = "client-otp-verify:{$project->id}:{$ip}";

        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            throw new InvalidArgumentException('Terlalu banyak percobaan kode OTP. Tunggu beberapa menit lalu minta kode baru.');
        }

        RateLimiter::hit($throttleKey, 600);

        if ($this->isInvitationExpired($project)) {
            throw new InvalidArgumentException('Link undangan sudah kedaluwarsa. Minta freelancer mengirim ulang undangan portal.');
        }

        $normalizedSubmitted = mb_strtolower(trim($submittedEmail));
        $normalizedExpected = mb_strtolower(trim((string) $project->client_email));

        if ($normalizedSubmitted === '' || $normalizedSubmitted !== $normalizedExpected) {
            throw new InvalidArgumentException('Alamat email tidak sesuai dengan email klien proyek ini.');
        }

        $cleanCode = preg_replace('/\D+/', '', $submittedCode) ?? '';

        if (strlen($cleanCode) !== 6) {
            throw new InvalidArgumentException('Masukkan 6 digit kode verifikasi yang dikirim ke email Anda.');
        }

        // Konsumsi OTP secara atomik agar kode sekali pakai tidak bisa dipakai dua request paralel.
        $outcome = DB::transaction(function () use ($project, $normalizedExpected, $cleanCode, $userAgent): array {
            $otp = ProjectClientOtp::query()
                ->where('project_id', $project->id)
                ->whereNull('consumed_at')
                ->whereRaw('LOWER(email) = ?', [$normalizedExpected])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($otp === null || ! $otp->isUsable()) {
                throw new InvalidArgumentException('Kode verifikasi sudah kedaluwarsa atau tidak berlaku. Silakan kirim ulang kode baru.');
            }

            if (! Hash::check($cleanCode, $otp->code_hash)) {
                $otp->increment('attempts');

                return ['error' => 'Kode verifikasi salah. Periksa kembali email terbaru di kotak masuk Anda.'];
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

            return [
                'device' => $device,
                'raw_token' => $rawToken,
            ];
        });

        if (isset($outcome['error'])) {
            throw new InvalidArgumentException((string) $outcome['error']);
        }

        /** @var ProjectClientDevice $device */
        $device = $outcome['device'];
        $rawToken = (string) $outcome['raw_token'];

        Cookie::queue(cookie(
            name: $this->cookieName($project),
            value: $rawToken,
            minutes: 60 * 24 * self::COOKIE_DAYS,
            path: '/',
            domain: null,
            secure: request()->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'Lax',
        ));

        return [
            'device' => $device,
            'raw_token' => $rawToken,
        ];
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
}
