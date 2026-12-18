<?php

namespace App\Livewire\Chat;

use App\Enums\ActionStatus;
use App\Enums\ProjectStatus;
use App\Enums\ScopeItemStatus;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\ProjectClientDevice;
use App\Services\Chat\ClientPortalAuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts::client-portal')]
#[Title('Portal Proyek Klien')]
class ClientChatPortal extends Component
{
    #[Locked]
    public int $projectId;

    #[Locked]
    public string $portalToken;

    #[Locked]
    public ?int $deviceId = null;

    public string $emailInput = '';

    public string $otpInput = '';

    public bool $otpSent = false;

    #[Locked]
    public bool $invitationExpired = false;

    public int $resendAvailableIn = 0;

    public int $otpExpiryMinutes = 10;

    public ?string $authError = null;

    public ?string $authNotice = null;

    public ?string $roomError = null;

    /** @var array<string, mixed> */
    public array $e2eeState = [];

    public int $lastSeenMessageId = 0;

    public function mount(string $token, ClientPortalAuthService $portalAuth): void
    {
        $project = Project::query()
            ->where('chat_room_token', $token)
            ->where('chat_enabled', true)
            ->firstOrFail();

        $this->projectId = $project->id;
        $this->portalToken = $token;
        $this->otpExpiryMinutes = $portalAuth->otpExpiryMinutes();

        $device = $portalAuth->resolveVerifiedDevice($project);

        if ($device !== null) {
            $this->deviceId = $device->id;
            $this->markFreelancerMessagesAsRead($project);
            $this->syncE2eeState($project, $device);

            return;
        }

        // Perangkat yang sudah terverifikasi tetap boleh masuk meski link undangan
        // sudah lewat masa berlaku (lihat cabang $device di atas).
        if ($portalAuth->isInvitationExpired($project)) {
            $this->invitationExpired = true;

            return;
        }

        // Jika halaman di-refresh saat OTP masih aktif, langsung tampilkan langkah
        // OTP tanpa mengirim ulang kode (mencegah spam & rate-limit lockout).
        if ($portalAuth->hasActiveOtp($project)) {
            $this->otpSent = true;
            $this->resendAvailableIn = $portalAuth->resendCooldownRemaining($project);
            $this->authNotice = 'Kode verifikasi sudah dikirim ke email resmi klien. Periksa inbox/spam Anda.';
        }
    }

    public function requestOtp(): void
    {
        $this->authError = null;
        $this->authNotice = null;

        if ($this->invitationExpired) {
            return;
        }

        $project = $this->resolvePortalProject();

        if ($project === null) {
            return;
        }

        /** @var ClientPortalAuthService $portalAuth */
        $portalAuth = app(ClientPortalAuthService::class);

        if (! $this->ensureInvitationIsActive($project, $portalAuth)) {
            return;
        }

        $remaining = $portalAuth->resendCooldownRemaining($project);

        if ($remaining > 0) {
            $this->otpSent = true;
            $this->resendAvailableIn = $remaining;
            $this->authNotice = "Kode verifikasi sudah dikirim. Tunggu {$remaining} detik sebelum meminta kode baru.";

            return;
        }

        try {
            $portalAuth->sendVerificationOtp(
                project: $project,
                submittedEmail: $this->emailInput,
                ip: (string) request()->ip()
            );

            $this->otpSent = true;
            $this->resendAvailableIn = $portalAuth->otpResendCooldownSeconds();
            $this->authNotice = 'Kode verifikasi 6 digit telah dikirim ke email Anda. Masukkan kode di bawah (berlaku '.$portalAuth->otpExpiryMinutes().' menit).';

            $this->dispatch('client-portal-otp-sent', retryAfter: $this->resendAvailableIn);
        } catch (InvalidArgumentException $exception) {
            $this->authError = $exception->getMessage();
            $this->resendAvailableIn = $portalAuth->resendCooldownRemaining($project);
        } catch (Throwable $exception) {
            Log::warning('Unexpected error during client portal OTP request.', [
                'project_id' => $project->id,
                'exception' => $exception::class,
            ]);
            $this->authError = 'Gagal memproses permintaan kode verifikasi. Coba lagi beberapa saat.';
        }
    }

    /**
     * Dipicu otomatis oleh JavaScript saat link undangan dibuka.
     * Email tujuan selalu diambil dari database proyek, bukan dari URL/input klien.
     */
    public function requestOtpAutomatically(): void
    {
        $this->requestOtpForRegisteredEmail(forceResend: false);
    }

    /**
     * Tombol "Kirim ulang kode" dengan pembatasan waktu.
     */
    public function resendOtp(): void
    {
        $this->requestOtpForRegisteredEmail(forceResend: true);
    }

    private function requestOtpForRegisteredEmail(bool $forceResend): void
    {
        $this->authError = null;
        $this->authNotice = null;

        if ($this->deviceId !== null || $this->invitationExpired) {
            return;
        }

        $project = $this->resolvePortalProject();

        if ($project === null) {
            return;
        }

        /** @var ClientPortalAuthService $portalAuth */
        $portalAuth = app(ClientPortalAuthService::class);

        if (! $this->ensureInvitationIsActive($project, $portalAuth)) {
            return;
        }

        // Jangan mengirim ulang / membatalkan OTP yang masih aktif saat halaman dibuka.
        if (! $forceResend && $portalAuth->hasActiveOtp($project)) {
            $this->otpSent = true;
            $this->resendAvailableIn = $portalAuth->resendCooldownRemaining($project);
            $this->authNotice = 'Kode verifikasi sudah dikirim ke email resmi klien. Periksa inbox/spam Anda.';

            return;
        }

        $remaining = $portalAuth->resendCooldownRemaining($project);

        if ($remaining > 0) {
            $this->otpSent = true;
            $this->resendAvailableIn = $remaining;
            $this->authNotice = "Kode verifikasi sudah dikirim. Tunggu {$remaining} detik sebelum meminta kode baru.";

            return;
        }

        try {
            // submittedEmail: null = gunakan $project->client_email dari database.
            $portalAuth->sendVerificationOtp(
                project: $project,
                submittedEmail: null,
                ip: (string) request()->ip(),
            );

            $this->otpSent = true;
            $this->resendAvailableIn = $portalAuth->otpResendCooldownSeconds();
            $this->authNotice = 'Kode verifikasi 6 digit telah dikirim ke email resmi klien. Masukkan kode di bawah (berlaku '.$portalAuth->otpExpiryMinutes().' menit).';

            $this->dispatch('client-portal-otp-sent', retryAfter: $this->resendAvailableIn);
        } catch (InvalidArgumentException $exception) {
            $this->authError = $exception->getMessage();
            $this->otpSent = $portalAuth->hasActiveOtp($project);
            $this->resendAvailableIn = $portalAuth->resendCooldownRemaining($project);
        } catch (Throwable $exception) {
            Log::warning('Unexpected error during automated client portal OTP request.', [
                'project_id' => $project->id,
                'exception' => $exception::class,
            ]);
            $this->authError = 'Gagal memproses permintaan kode verifikasi. Coba lagi beberapa saat.';
        }
    }

    public function verifyOtp(): void
    {
        $this->authError = null;
        $this->authNotice = null;

        if ($this->invitationExpired) {
            return;
        }

        $project = $this->resolvePortalProject();

        if ($project === null) {
            return;
        }

        /** @var ClientPortalAuthService $portalAuth */
        $portalAuth = app(ClientPortalAuthService::class);

        if (! $this->ensureInvitationIsActive($project, $portalAuth)) {
            return;
        }

        try {
            $result = $portalAuth->verifyOtpAndBindDevice(
                project: $project,
                // Identitas klien selalu dari database proyek, bukan dari URL/input.
                submittedEmail: (string) $project->client_email,
                submittedCode: $this->otpInput,
                userAgent: request()->userAgent(),
                ip: (string) request()->ip(),
            );

            // Guardrail P2-04: regenerasi session ID pasca-autentikasi OTP untuk mencegah session fixation
            session()->regenerate(true);

            /** @var ProjectClientDevice $device */
            $device = $result['device'];

            $this->deviceId = $device->id;
            $this->lastSeenMessageId = 0;
            $this->otpInput = '';
            $this->otpSent = false;
            $this->resendAvailableIn = 0;
            $this->invitationExpired = false;

            $this->markFreelancerMessagesAsRead($project);
            $this->syncE2eeState($project, $device);
        } catch (InvalidArgumentException $exception) {
            $this->authError = $exception->getMessage();
            $this->resendAvailableIn = $portalAuth->resendCooldownRemaining($project);

            $this->dispatch('client-portal-otp-failed');
        } catch (Throwable $exception) {
            Log::warning('Unexpected error during client portal OTP verification.', [
                'project_id' => $project->id,
                'exception' => $exception::class,
            ]);
            $this->authError = 'Gagal memverifikasi kode OTP. Coba lagi beberapa saat.';
        }
    }

    public function backToEmailStep(): void
    {
        $this->otpSent = false;
        $this->otpInput = '';
        $this->authError = null;
        $this->authNotice = null;
    }

    public function pollRoom(): void
    {
        [$project, $device] = $this->resolveVerifiedSession();

        if ($project === null || $device === null) {
            return;
        }

        $this->markFreelancerMessagesAsRead($project);
        $this->syncE2eeState($project, $device, deltaOnly: true);
    }

    public function publishPublicKey(string $publicKeyJson): void
    {
        [$project, $device] = $this->resolveVerifiedSession();

        if ($project === null || $device === null || strlen($publicKeyJson) > 2048) {
            return;
        }

        $decoded = json_decode($publicKeyJson, true);
        if (! is_array($decoded) || ($decoded['kty'] ?? null) !== 'EC' || ($decoded['crv'] ?? null) !== 'P-256') {
            return;
        }

        $device->forceFill(['public_key' => $publicKeyJson])->save();
        $this->syncE2eeState($project->fresh(), $device->fresh());
    }

    public function requestRoomKeyRewrap(string $newPublicKeyJson): void
    {
        [$project, $device] = $this->resolveVerifiedSession();

        if ($project === null || $device === null || strlen($newPublicKeyJson) > 2048) {
            return;
        }

        $decoded = json_decode($newPublicKeyJson, true);
        if (! is_array($decoded) || ($decoded['kty'] ?? null) !== 'EC' || ($decoded['crv'] ?? null) !== 'P-256') {
            return;
        }

        $device->forceFill([
            'public_key' => $newPublicKeyJson,
            'encrypted_room_key' => null,
            'key_wrap_iv' => null,
            'key_wrapped_by_public_key' => null,
        ])->save();

        $this->syncE2eeState($project->fresh(), $device->fresh());
    }

    public function storeWrappedKeyForFreelancer(
        string $encryptedRoomKey,
        string $iv,
        string $wrappedByPublicKey
    ): void {
        [$project, $device] = $this->resolveVerifiedSession();

        if ($project === null || $device === null) {
            return;
        }

        if (
            filled($project->freelancer_encrypted_room_key)
            || $encryptedRoomKey === ''
            || strlen($encryptedRoomKey) > 1024
            || $iv === ''
            || strlen($iv) > 64
            || $wrappedByPublicKey === ''
            || strlen($wrappedByPublicKey) > 2048
        ) {
            return;
        }

        $project->forceFill([
            'freelancer_encrypted_room_key' => $encryptedRoomKey,
            'freelancer_key_wrap_iv' => $iv,
            'freelancer_key_wrapped_by_public_key' => $wrappedByPublicKey,
        ])->save();

        $this->syncE2eeState($project->fresh(), $device->fresh());
    }

    public function sendEncryptedMessage(string $ciphertext, string $iv): int
    {
        $this->roomError = null;

        [$project, $device] = $this->resolveVerifiedSession();

        if ($project === null || $device === null) {
            return 0;
        }

        if (in_array($project->status, [ProjectStatus::COMPLETED, ProjectStatus::ARCHIVED], true)) {
            $this->roomError = 'Proyek ini telah selesai atau diarsipkan sehingga pengiriman pesan baru ditutup.';

            return 0;
        }

        $ciphertext = trim($ciphertext);
        $iv = trim($iv);

        if (
            $ciphertext === ''
            || strlen($ciphertext) > 20000
            || base64_decode($ciphertext, true) === false
            || $iv === ''
            || strlen($iv) > 64
            || base64_decode($iv, true) === false
        ) {
            $this->roomError = 'Payload pesan terenkripsi tidak valid.';

            return 0;
        }

        $message = ChatMessage::query()->create([
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'sender_name' => $project->client_name,
            'ciphertext' => $ciphertext,
            'iv' => $iv,
            'read_by_client_at' => now(),
            'created_at' => now(),
        ]);

        $device->forceFill(['last_active_at' => now()])->save();
        $project->touch();

        $this->syncE2eeState($project->fresh(), $device->fresh());

        return (int) $message->id;
    }

    public function render(): View
    {
        $project = $this->resolvePortalProject();

        if ($project === null) {
            return view('livewire.chat.client-portal-invalid');
        }

        $project->load(['user:id,name,profession', 'scopeItems']);

        /** @var ClientPortalAuthService $portalAuth */
        $portalAuth = app(ClientPortalAuthService::class);

        $activeDevice = null;
        if ($this->deviceId !== null) {
            $activeDevice = ProjectClientDevice::query()
                ->whereKey($this->deviceId)
                ->where('project_id', $project->id)
                ->whereNull('revoked_at')
                ->first();

            if ($activeDevice === null) {
                $this->deviceId = null;
                $this->e2eeState = [];
                $this->authError = 'Akses perangkat ini telah dicabut. Silakan verifikasi ulang melalui email klien resmi.';
            }
        }

        $isVerified = $activeDevice !== null;

        $totalScopeCount = $project->scopeItems->count();
        $completedScopeCount = $project->scopeItems
            ->where('status', ScopeItemStatus::COMPLETED)
            ->count();
        $progressPercent = $totalScopeCount > 0
            ? (int) round(($completedScopeCount / $totalScopeCount) * 100)
            : 0;

        $chatMessages = $isVerified
            ? $project->chatMessages()->with(['agentAction'])->get()
            : collect();

        $executedInvoices = $isVerified
            ? $project->agentActions()
                ->where('status', ActionStatus::EXECUTED)
                ->whereNotNull('invoice_pdf_path')
                ->get(['id', 'invoice_number', 'final_addon_fee', 'executed_at'])
            : collect();

        $daysRemaining = $project->deadline
            ? (int) now()->startOfDay()->diffInDays($project->deadline->startOfDay(), false)
            : null;

        return view('livewire.chat.client-chat-portal', [
            'project' => $project,
            'isVerified' => $isVerified,
            'activeDevice' => $activeDevice,
            'maskedEmailHint' => $portalAuth->maskEmailHint((string) $project->client_email),
            'resendAvailableIn' => $portalAuth->resendCooldownRemaining($project),
            'otpExpiryMinutes' => $portalAuth->otpExpiryMinutes(),
            'invitationExpired' => $this->invitationExpired,
            'chatMessages' => $chatMessages,
            'executedInvoices' => $executedInvoices,
            'totalScopeCount' => $totalScopeCount,
            'completedScopeCount' => $completedScopeCount,
            'progressPercent' => $progressPercent,
            'daysRemaining' => $daysRemaining,
            'isReadOnlyRoom' => in_array($project->status, [ProjectStatus::COMPLETED, ProjectStatus::ARCHIVED], true),
        ]);
    }

    private function ensureInvitationIsActive(Project $project, ClientPortalAuthService $portalAuth): bool
    {
        if (! $portalAuth->isInvitationExpired($project)) {
            return true;
        }

        $this->invitationExpired = true;
        $this->otpSent = false;
        $this->otpInput = '';
        $this->resendAvailableIn = 0;
        $this->authError = 'Link undangan proyek ini sudah kedaluwarsa. Minta freelancer mengirim ulang undangan portal.';

        return false;
    }

    private function resolvePortalProject(): ?Project
    {
        return Project::query()
            ->whereKey($this->projectId)
            ->where('chat_room_token', $this->portalToken)
            ->where('chat_enabled', true)
            ->first();
    }

    /**
     * @return array{0: ?Project, 1: ?ProjectClientDevice}
     */
    private function resolveVerifiedSession(): array
    {
        $project = $this->resolvePortalProject();

        if ($project === null) {
            return [null, null];
        }

        if ($this->deviceId === null) {
            return [null, null];
        }

        $device = ProjectClientDevice::query()
            ->whereKey($this->deviceId)
            ->where('project_id', $project->id)
            ->whereNull('revoked_at')
            ->first();

        if ($device === null) {
            $this->deviceId = null;
            $this->e2eeState = [];
            $this->authError = 'Sesi perangkat ini telah diputus. Silakan verifikasi ulang melalui email klien resmi.';

            return [null, null];
        }

        return [$project, $device];
    }

    private function markFreelancerMessagesAsRead(Project $project): void
    {
        ChatMessage::query()
            ->where('project_id', $project->id)
            ->where('sender_role', ChatMessage::SENDER_FREELANCER)
            ->whereNull('read_by_client_at')
            ->update(['read_by_client_at' => now()]);
    }

    private function syncE2eeState(Project $project, ProjectClientDevice $device, bool $deltaOnly = false): void
    {
        $query = $project->chatMessages();
        if ($deltaOnly && $this->lastSeenMessageId > 0) {
            $query->where('id', '>', $this->lastSeenMessageId);
        }

        $messages = $query
            ->get(['id', 'sender_role', 'ciphertext', 'iv'])
            ->map(fn (ChatMessage $msg): array => [
                'id' => $msg->id,
                'sender_role' => $msg->sender_role,
                'ciphertext' => $msg->ciphertext,
                'iv' => $msg->iv,
            ])
            ->values()
            ->all();

        $maxFetchedId = (int) collect($messages)->max('id');
        if ($maxFetchedId > $this->lastSeenMessageId) {
            $this->lastSeenMessageId = $maxFetchedId;
        }

        $hasEncryptedMessages = $project->chatMessages()
            ->whereIn('sender_role', [ChatMessage::SENDER_FREELANCER, ChatMessage::SENDER_CLIENT])
            ->exists();

        $roomInitialized = filled($project->freelancer_chat_public_key)
            || filled($project->freelancer_encrypted_room_key)
            || $project->clientDevices()->whereNotNull('encrypted_room_key')->exists()
            || $hasEncryptedMessages;

        $needsWrapForFreelancer = filled($project->freelancer_chat_public_key)
            && blank($project->freelancer_encrypted_room_key)
            && blank($device->encrypted_room_key);

        $this->e2eeState = [
            'role' => 'client',
            'scope' => 'client_'.$device->id,
            'projectId' => $project->id,
            'myStoredPublicKey' => $device->public_key,
            'roomInitialized' => $roomInitialized,
            'incomingWrappedKey' => $device->encrypted_room_key,
            'incomingWrapIv' => $device->key_wrap_iv,
            'incomingWrappedByPublicKey' => $device->key_wrapped_by_public_key,
            'pendingDevices' => [],
            'needsWrapForFreelancer' => $needsWrapForFreelancer,
            'freelancerPublicKey' => $project->freelancer_chat_public_key,
            'messages' => $messages,
        ];

        $this->dispatch('sonex-e2ee-state', state: $this->e2eeState);
    }
}
