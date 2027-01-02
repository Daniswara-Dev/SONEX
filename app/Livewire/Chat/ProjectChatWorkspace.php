<?php

namespace App\Livewire\Chat;

use App\Enums\ActionStatus;
use App\Enums\EmailTone;
use App\Enums\ScopeItemStatus;
use App\Http\Controllers\ChatAttachmentController;
use App\Mail\ClientPortalInvitationMail;
use App\Models\AgentAction;
use App\Models\AgentLog;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Services\Agent\AgentService;
use App\Services\Agent\Exceptions\GeminiApiException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Title('Chat Klien')]
class ProjectChatWorkspace extends Component
{
    #[Url(as: 'project')]
    public ?int $selectedProjectId = null;

    public string $projectSearch = '';

    public string $rightTab = 'copilot';

    public bool $maskPii = true;

    public ?string $activeRunId = null;

    /** @var array<string, mixed>|null */
    public ?array $scopeAnalysis = null;

    public ?int $reviewingActionId = null;

    public ?string $errorMessage = null;

    public ?string $statusBanner = null;

    /** @var array<string, mixed> */
    public array $e2eeState = [];

    public int $lastSeenMessageId = 0;

    public ?string $lastSyncedEditedAt = null;

    public bool $roomVisible = false;

    public function mount(): void
    {
        $user = Auth::user();
        $this->maskPii = (bool) ($user?->auto_mask_pii ?? true);

        if ($this->selectedProjectId !== null) {
            $project = Project::query()
                ->whereKey($this->selectedProjectId)
                ->where('user_id', $user->id)
                ->first();

            abort_if($project === null, 403, 'Anda tidak berhak mengakses ruang chat proyek ini.');
        } else {
            $project = $user->projects()
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->latest('updated_at')
                ->first();

            $this->selectedProjectId = $project?->id;
        }

        if ($project !== null) {
            $this->initializeActiveProjectState($project, markAsRead: false, dispatchEvent: false);
        }
    }

    public function selectProject(int $projectId, bool $markAsRead = true): void
    {
        $project = Auth::user()->projects()->whereKey($projectId)->firstOrFail();

        $this->selectedProjectId = $project->id;
        $this->roomVisible = $markAsRead;
        $this->reviewingActionId = null;
        $this->errorMessage = null;
        $this->statusBanner = null;

        $this->initializeActiveProjectState($project, markAsRead: $markAsRead);
        $this->dispatchNotificationCounts();
    }

    public function setRoomVisibility(bool $visible): void
    {
        $this->roomVisible = $visible;

        if (! $visible) {
            return;
        }

        $project = $this->resolveAuthorizedProject();
        if ($project === null) {
            return;
        }

        $updated = $this->markClientMessagesAsRead($project);
        if ($updated > 0) {
            $this->dispatchNotificationCounts();
        }
    }

    public function setRightTab(string $tab): void
    {
        if (in_array($tab, ['copilot', 'radar', 'baseline'], true)) {
            $this->rightTab = $tab;
        }
    }

    public function pollRoom(): void
    {
        $project = $this->resolveAuthorizedProject();

        if ($project === null) {
            $this->dispatchNotificationCounts();

            return;
        }

        if ($this->roomVisible) {
            $this->markClientMessagesAsRead($project);
        }

        $this->syncE2eeState($project, deltaOnly: true);
        $this->dispatchNotificationCounts();
    }

    public function publishPublicKey(string $publicKeyJson): void
    {
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        if (strlen($publicKeyJson) > 2048) {
            return;
        }

        $decoded = json_decode($publicKeyJson, true);
        if (! is_array($decoded) || ($decoded['kty'] ?? null) !== 'EC' || ($decoded['crv'] ?? null) !== 'P-256') {
            return;
        }

        $project->forceFill([
            'freelancer_chat_public_key' => $publicKeyJson,
        ])->save();

        $this->syncE2eeState($project->fresh());
    }

    public function resetE2eeRoomKeys(string $newPublicKeyJson): void
    {
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        if (strlen($newPublicKeyJson) > 2048) {
            return;
        }

        $decoded = json_decode($newPublicKeyJson, true);
        if (! is_array($decoded) || ($decoded['kty'] ?? null) !== 'EC' || ($decoded['crv'] ?? null) !== 'P-256') {
            return;
        }

        $project->forceFill([
            'freelancer_chat_public_key' => $newPublicKeyJson,
            'freelancer_encrypted_room_key' => null,
            'freelancer_key_wrap_iv' => null,
            'freelancer_key_wrapped_by_public_key' => null,
        ])->save();

        $project->activeClientDevices()->update([
            'encrypted_room_key' => null,
            'key_wrap_iv' => null,
            'key_wrapped_by_public_key' => null,
        ]);

        $this->statusBanner = 'Kunci ruang E2EE di-reset. Sesi baru akan disinkronkan otomatis ke perangkat klien aktif.';
        $this->syncE2eeState($project->fresh());
    }

    public function storeWrappedKeyForDevice(
        int $deviceId,
        string $encryptedRoomKey,
        string $iv,
        string $wrappedByPublicKey
    ): void {
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        if (
            $encryptedRoomKey === ''
            || strlen($encryptedRoomKey) > 1024
            || $iv === ''
            || strlen($iv) > 64
            || $wrappedByPublicKey === ''
            || strlen($wrappedByPublicKey) > 2048
        ) {
            return;
        }

        $device = $project->activeClientDevices()->whereKey($deviceId)->first();
        if ($device === null) {
            return;
        }

        $device->forceFill([
            'encrypted_room_key' => $encryptedRoomKey,
            'key_wrap_iv' => $iv,
            'key_wrapped_by_public_key' => $wrappedByPublicKey,
        ])->save();

        $this->syncE2eeState($project->fresh());
    }

    /**
     * @param  array{token?: string, iv?: string, kind?: string}|null  $attachment
     */
    public function sendEncryptedMessage(
        string $ciphertext,
        string $iv,
        ?int $replyToMessageId = null,
        ?array $attachment = null
    ): int {
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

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
            $this->errorMessage = 'Payload pesan terenkripsi tidak valid.';

            return 0;
        }

        $attachmentPath = null;
        $attachmentIv = null;
        $attachmentKind = null;
        $attachmentSize = null;

        if ($attachment !== null) {
            $uploadToken = trim((string) ($attachment['token'] ?? ''));
            $attIv = trim((string) ($attachment['iv'] ?? ''));
            $attKind = (string) ($attachment['kind'] ?? '');

            if (
                $uploadToken === ''
                || $attIv === ''
                || strlen($attIv) > 64
                || base64_decode($attIv, true) === false
                || ! in_array($attKind, [ChatMessage::ATTACHMENT_IMAGE, ChatMessage::ATTACHMENT_VIDEO, ChatMessage::ATTACHMENT_DOCUMENT], true)
            ) {
                $this->errorMessage = 'Metadata lampiran terenkripsi tidak valid.';

                return 0;
            }

            $consumed = ChatAttachmentController::consumePendingUpload(
                $uploadToken,
                $project->id,
                ChatMessage::SENDER_FREELANCER
            );

            if ($consumed === null) {
                $this->errorMessage = 'Sesi unggahan lampiran sudah kedaluwarsa atau tidak valid. Coba unggah ulang.';

                return 0;
            }

            $attachmentPath = $consumed['path'];
            $attachmentIv = $attIv;
            $attachmentKind = $attKind;
            $attachmentSize = $consumed['size'];
        }

        $verifiedReplyId = null;
        if ($replyToMessageId !== null) {
            $verifiedReplyId = ChatMessage::query()
                ->whereKey($replyToMessageId)
                ->where('project_id', $project->id)
                ->value('id');
        }

        $message = ChatMessage::query()->create([
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_FREELANCER,
            'sender_name' => Auth::user()->name,
            'ciphertext' => $ciphertext,
            'iv' => $iv,
            'attachment_path' => $attachmentPath,
            'attachment_iv' => $attachmentIv,
            'attachment_kind' => $attachmentKind,
            'attachment_size' => $attachmentSize,
            'reply_to_message_id' => $verifiedReplyId,
            'read_by_freelancer_at' => now(),
            'created_at' => now(),
        ]);

        $project->touch();
        $this->syncE2eeState($project->fresh());

        return (int) $message->id;
    }

    public function editEncryptedMessage(int $messageId, string $ciphertext, string $iv): bool
    {
        $this->errorMessage = null;
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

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
            $this->errorMessage = 'Payload edit pesan terenkripsi tidak valid.';

            return false;
        }

        $message = ChatMessage::query()
            ->whereKey($messageId)
            ->where('project_id', $project->id)
            ->where('sender_role', ChatMessage::SENDER_FREELANCER)
            ->whereNull('deleted_for_everyone_at')
            ->whereNull('hidden_for_freelancer_at')
            ->first();

        if ($message === null) {
            $this->errorMessage = 'Anda hanya dapat mengedit pesan Anda sendiri.';

            return false;
        }

        $now = now();
        $message->forceFill([
            'ciphertext' => $ciphertext,
            'iv' => $iv,
            'edited_at' => $now,
            'state_updated_at' => $now,
        ])->save();

        $project->touch();
        $this->syncE2eeState($project->fresh());

        return true;
    }

    public function deleteMessage(int $messageId, string $scope = 'everyone'): bool
    {
        $this->errorMessage = null;
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        if (! in_array($scope, ['me', 'everyone'], true)) {
            $this->errorMessage = 'Mode penghapusan pesan tidak valid.';

            return false;
        }

        $message = ChatMessage::query()
            ->whereKey($messageId)
            ->where('project_id', $project->id)
            ->whereIn('sender_role', [ChatMessage::SENDER_FREELANCER, ChatMessage::SENDER_CLIENT])
            ->first();

        if ($message === null) {
            $this->errorMessage = 'Pesan tidak ditemukan.';

            return false;
        }

        if ($scope === 'me') {
            $message->forceFill([
                'hidden_for_freelancer_at' => now(),
            ])->save();

            $this->syncE2eeState($project->fresh());

            return true;
        }

        if ($message->sender_role !== ChatMessage::SENDER_FREELANCER) {
            $this->errorMessage = 'Anda hanya dapat menghapus untuk semua orang pada pesan Anda sendiri.';

            return false;
        }

        $now = now();
        $message->forceFill([
            'deleted_for_everyone_at' => $now,
            'state_updated_at' => $now,
        ])->save();

        $project->touch();
        $this->syncE2eeState($project->fresh());

        return true;
    }

    public function undoDeleteMessage(int $messageId, string $scope): bool
    {
        $this->errorMessage = null;
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        if (! in_array($scope, ['me', 'everyone'], true)) {
            return false;
        }

        $message = ChatMessage::query()
            ->whereKey($messageId)
            ->where('project_id', $project->id)
            ->first();

        if ($message === null) {
            return false;
        }

        if ($scope === 'me') {
            if (! $message->canUndoDeleteForMe(ChatMessage::SENDER_FREELANCER)) {
                $this->errorMessage = 'Batas waktu untuk mengurungkan penghapusan pesan sudah berakhir.';

                return false;
            }

            $message->forceFill([
                'hidden_for_freelancer_at' => null,
            ])->save();

            $this->syncE2eeState($project->fresh(), deltaOnly: false);

            return true;
        }

        if (
            $message->sender_role !== ChatMessage::SENDER_FREELANCER
            || ! $message->canUndoDeleteForEveryone()
        ) {
            $this->errorMessage = 'Batas waktu untuk mengurungkan penghapusan pesan sudah berakhir.';

            return false;
        }

        $message->forceFill([
            'deleted_for_everyone_at' => null,
            'state_updated_at' => now(),
        ])->save();

        $project->touch();
        $this->syncE2eeState($project->fresh(), deltaOnly: false);

        return true;
    }

    public function finalizeDeleteForEveryone(int $messageId): void
    {
        $project = $this->resolveAuthorizedProject();
        if ($project === null) {
            return;
        }

        $message = ChatMessage::query()
            ->whereKey($messageId)
            ->where('project_id', $project->id)
            ->where('sender_role', ChatMessage::SENDER_FREELANCER)
            ->whereNotNull('deleted_for_everyone_at')
            ->first();

        if ($message === null) {
            return;
        }

        $attachmentPath = $message->attachment_path;
        $message->forceFill([
            'ciphertext' => '',
            'iv' => '',
            'attachment_path' => null,
            'attachment_iv' => null,
            'attachment_kind' => null,
            'attachment_size' => null,
        ])->save();

        ChatAttachmentController::deleteStoredAttachment($attachmentPath);
    }

    /**
     * On-demand ONLY: Freelancer explicitly selects client bubble(s) to check Scope Creep.
     *
     * @param  array<int, int|string>  $messageIds
     */
    public function analyzeSelectedMessagesOnDemand(array $messageIds, string $combinedPlaintext): void
    {
        $this->errorMessage = null;
        $this->statusBanner = null;

        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        $combinedPlaintext = trim($combinedPlaintext);

        if (mb_strlen($combinedPlaintext) < 5) {
            $this->errorMessage = 'Pilih pesan klien yang sudah terdekripsi (minimal 5 karakter) untuk dianalisis AI.';

            return;
        }

        if (mb_strlen($combinedPlaintext) > 5000) {
            $combinedPlaintext = mb_substr($combinedPlaintext, 0, 5000);
        }

        $throttleKey = 'scope-creep:'.Auth::id();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $this->errorMessage = 'Terlalu banyak analisis Scope Creep dalam satu menit. Tunggu sebentar lalu coba lagi.';

            return;
        }

        RateLimiter::hit($throttleKey);

        $cleanIds = $project->chatMessages()
            ->where('sender_role', ChatMessage::SENDER_CLIENT)
            ->whereNull('deleted_for_everyone_at')
            ->whereNull('hidden_for_freelancer_at')
            ->whereIn('id', array_map('intval', $messageIds))
            ->pluck('id')
            ->all();

        try {
            /** @var AgentService $agentService */
            $agentService = app(AgentService::class);

            $result = $agentService->analyzeScopeCreep(
                project: $project->load(['user', 'baselineScopeItems', 'addonScopeItems']),
                clientMessage: $combinedPlaintext,
                maskPii: $this->maskPii,
            );

            $this->activeRunId = $result->runId;
            $this->scopeAnalysis = $result->toLivewireArray();
            $this->scopeAnalysis['trigger_message'] = $combinedPlaintext;
            $this->rightTab = 'radar';

            if ($result->action !== null && $cleanIds !== []) {
                ChatMessage::query()
                    ->where('project_id', $project->id)
                    ->whereIn('id', $cleanIds)
                    ->update(['flagged_action_id' => $result->action->id]);
            }

            $this->syncE2eeState($project->fresh());
            $this->dispatch('agent-trace-updated', runId: $result->runId);
            $this->dispatch('sonex-open-right-panel');
            $this->dispatchNotificationCounts();
        } catch (GeminiApiException $exception) {
            $this->errorMessage = $exception->getMessage();
            $this->rightTab = 'radar';
            $this->dispatch('sonex-open-right-panel');
        } catch (Throwable $exception) {
            report($exception);
            $this->errorMessage = 'Gagal menjalankan analisis Scope Creep: '.$exception->getMessage();
            $this->rightTab = 'radar';
            $this->dispatch('sonex-open-right-panel');
        }
    }

    public function openApprovalModal(int $actionId): void
    {
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        $action = $project->agentActions()->whereKey($actionId)->firstOrFail();
        $this->reviewingActionId = $action->id;
    }

    #[On('approval-completed')]
    public function handleApprovalCompleted(): void
    {
        $completedActionId = $this->reviewingActionId;
        $this->reviewingActionId = null;

        $project = $this->resolveAuthorizedProject();
        if ($project === null) {
            return;
        }

        if ($completedActionId !== null) {
            $action = $project->agentActions()->whereKey($completedActionId)->first();
            if ($action !== null) {
                $this->hydrateFromAction($action);
            }
        }

        $this->statusBanner = session('status') ?? 'Aksi persetujuan berhasil diproses.';
        $this->syncE2eeState($project->fresh());
        $this->dispatchNotificationCounts();
    }

    #[On('approval-modal-closed')]
    public function handleApprovalClosed(): void
    {
        $this->reviewingActionId = null;
    }

    public function toggleScopeItemStatus(int $scopeItemId): void
    {
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        $item = $project->scopeItems()->whereKey($scopeItemId)->firstOrFail();

        $nextStatus = $item->status === ScopeItemStatus::COMPLETED
            ? ($item->is_addon ? ScopeItemStatus::APPROVED_ADDON : ScopeItemStatus::BASELINE)
            : ScopeItemStatus::COMPLETED;

        $item->update(['status' => $nextStatus]);
    }

    public function revokeClientDevice(int $deviceId): void
    {
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        $device = $project->clientDevices()->whereKey($deviceId)->firstOrFail();
        $device->forceFill(['revoked_at' => now()])->save();

        $this->statusBanner = "Akses perangkat \"{$device->device_label}\" berhasil dicabut.";
        $this->syncE2eeState($project->fresh());
    }

    public function resetPortalLink(): void
    {
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        $project->rotateChatRoomToken(revokeDevices: true);

        $ttlDays = (int) config('sonex.client_portal.invitation_ttl_days', 14);
        $project->forceFill([
            'client_portal_invitation_expires_at' => now()->addDays($ttlDays),
        ])->save();

        $this->statusBanner = "Link Portal Klien berhasil di-reset (berlaku {$ttlDays} hari) dan seluruh perangkat lama telah diputus.";
        $this->syncE2eeState($project->fresh());
    }

    public function sendClientPortalInvitation(): void
    {
        $project = $this->resolveAuthorizedProject();
        abort_if($project === null, 403);

        $this->errorMessage = null;
        $this->statusBanner = null;

        if (blank($project->client_email)) {
            $this->errorMessage = 'Proyek ini belum memiliki email klien resmi. Lengkapi data klien terlebih dahulu.';

            return;
        }

        $throttleKey = 'client-invitation-send:'.$project->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $this->errorMessage = 'Terlalu banyak pengiriman undangan. Tunggu beberapa menit lalu coba lagi.';

            return;
        }

        RateLimiter::hit($throttleKey, 300);

        $token = $project->ensureChatRoomToken();
        $ttlDays = (int) config('sonex.client_portal.invitation_ttl_days', 14);

        $project->forceFill([
            'client_portal_invitation_expires_at' => now()->addDays($ttlDays),
        ])->save();

        try {
            // Guardrail: email tujuan selalu diambil dari database proyek.
            Mail::to($project->client_email)->send(new ClientPortalInvitationMail(
                portalUrl: route('client.portal', ['token' => $token]),
                projectTitle: $project->title,
                clientName: $project->client_name,
                freelancerName: Auth::user()?->name ?? 'Freelancer SONEX',
                expiresInDays: $ttlDays,
            ));

            $this->statusBanner = "Undangan portal berhasil dikirim ke {$project->client_email} (berlaku {$ttlDays} hari).";
        } catch (Throwable $exception) {
            report($exception);
            $this->errorMessage = 'Undangan portal gagal dikirim. Periksa konfigurasi email server lalu coba lagi.';
        }

        $this->syncE2eeState($project->fresh());
    }

    public function render(): View
    {
        $user = Auth::user();

        $projects = $user->projects()
            ->when(trim($this->projectSearch) !== '', function ($query): void {
                $term = '%'.trim($this->projectSearch).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', $term)
                        ->orWhere('client_name', 'like', $term);
                });
            })
            ->withCount([
                'chatMessages as unread_client_messages_count' => fn ($q) => $q
                    ->where('sender_role', ChatMessage::SENDER_CLIENT)
                    ->whereNull('read_by_freelancer_at')
                    ->whereNull('deleted_for_everyone_at')
                    ->whereNull('hidden_for_freelancer_at'),
                'pendingActions as pending_actions_count',
            ])
            ->orderByDesc('unread_client_messages_count')
            ->latest('updated_at')
            ->get();

        $activeProject = $this->resolveAuthorizedProject();

        $chatMessages = collect();
        $activeDevices = collect();

        if ($activeProject !== null) {
            $activeProject->load(['user:id,name', 'scopeItems', 'activeClientDevices']);
            $chatMessages = $activeProject->chatMessages()
                ->whereNull('hidden_for_freelancer_at')
                ->with(['agentAction', 'flaggedAction', 'replyTo'])
                ->reorder('id', 'desc')
                ->limit(120)
                ->get()
                ->reverse()
                ->values();
            $activeDevices = $activeProject->activeClientDevices;
        }

        return view('livewire.chat.project-chat-workspace', [
            'projects' => $projects,
            'activeProject' => $activeProject,
            'chatMessages' => $chatMessages,
            'activeDevices' => $activeDevices,
            'portalUrl' => $activeProject?->chat_room_token
                ? route('client.portal', ['token' => $activeProject->chat_room_token])
                : null,
        ]);
    }

    private function resolveAuthorizedProject(): ?Project
    {
        if ($this->selectedProjectId === null) {
            return null;
        }

        return Project::query()
            ->whereKey($this->selectedProjectId)
            ->where('user_id', Auth::id())
            ->first();
    }

    private function initializeActiveProjectState(Project $project, bool $markAsRead = false, bool $dispatchEvent = true): void
    {
        $this->lastSeenMessageId = 0;
        $this->lastSyncedEditedAt = null;
        $project->ensureChatRoomToken();

        if ($markAsRead) {
            $this->markClientMessagesAsRead($project);
        }

        $latestAction = $project->agentActions()->first();
        if ($latestAction !== null) {
            $this->hydrateFromAction($latestAction);
        } else {
            $this->scopeAnalysis = null;
            $this->activeRunId = AgentLog::query()
                ->where('project_id', $project->id)
                ->latest('created_at')
                ->value('run_id');
        }

        $this->syncE2eeState($project->fresh(), deltaOnly: false, dispatchEvent: $dispatchEvent);
    }

    private function dispatchNotificationCounts(): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $unreadChat = $user->chatMessages()
            ->where('chat_messages.sender_role', ChatMessage::SENDER_CLIENT)
            ->whereNull('chat_messages.read_by_freelancer_at')
            ->whereNull('chat_messages.deleted_for_everyone_at')
            ->whereNull('chat_messages.hidden_for_freelancer_at')
            ->count();

        $pendingApprovals = $user->agentActions()
            ->where('agent_actions.status', ActionStatus::PENDING_APPROVAL->value)
            ->count();

        $this->dispatch(
            'sonex-notification-counts',
            unreadChat: $unreadChat,
            pendingApprovals: $pendingApprovals,
        );
    }

    private function markClientMessagesAsRead(Project $project): int
    {
        return ChatMessage::query()
            ->where('project_id', $project->id)
            ->where('sender_role', ChatMessage::SENDER_CLIENT)
            ->whereNull('read_by_freelancer_at')
            ->whereNull('deleted_for_everyone_at')
            ->whereNull('hidden_for_freelancer_at')
            ->update(['read_by_freelancer_at' => now()]);
    }

    private function syncE2eeState(Project $project, bool $deltaOnly = false, bool $dispatchEvent = true): void
    {
        $project->loadMissing(['activeClientDevices']);

        $query = $project->chatMessages()->whereNull('hidden_for_freelancer_at');
        if ($deltaOnly && $this->lastSeenMessageId > 0) {
            $query->where(function ($sub): void {
                $sub->where('id', '>', $this->lastSeenMessageId);
                if ($this->lastSyncedEditedAt !== null) {
                    $sub->orWhere('edited_at', '>=', $this->lastSyncedEditedAt)
                        ->orWhere('state_updated_at', '>=', $this->lastSyncedEditedAt);
                } else {
                    $sub->orWhereNotNull('edited_at')
                        ->orWhereNotNull('state_updated_at');
                }
            });
            $rawMessages = $query->get(['id', 'sender_role', 'ciphertext', 'iv', 'attachment_path', 'attachment_iv', 'attachment_kind', 'attachment_size', 'edited_at', 'deleted_for_everyone_at']);
        } else {
            $rawMessages = $query
                ->reorder('id', 'desc')
                ->limit(120)
                ->get(['id', 'sender_role', 'ciphertext', 'iv', 'attachment_path', 'attachment_iv', 'attachment_kind', 'attachment_size', 'edited_at', 'deleted_for_everyone_at'])
                ->reverse()
                ->values();
        }

        $messages = $rawMessages
            ->map(function (ChatMessage $msg): array {
                $isDeleted = $msg->isDeletedForEveryone();

                return [
                    'id' => $msg->id,
                    'sender_role' => $msg->sender_role,
                    'ciphertext' => $isDeleted ? '' : $msg->ciphertext,
                    'iv' => $isDeleted ? '' : $msg->iv,
                    'attachment_url' => (! $isDeleted && $msg->hasAttachment())
                        ? route('chat.attachments.download', ['message' => $msg->id])
                        : null,
                    'attachment_iv' => $isDeleted ? null : $msg->attachment_iv,
                    'attachment_kind' => $isDeleted ? null : $msg->attachment_kind,
                    'attachment_size' => $isDeleted ? null : $msg->attachment_size,
                    'edited_at' => $isDeleted ? null : $msg->edited_at?->toIso8601String(),
                    'is_deleted_for_everyone' => $isDeleted,
                ];
            })
            ->values()
            ->all();

        $maxFetchedId = (int) collect($messages)->max('id');
        if ($maxFetchedId > $this->lastSeenMessageId) {
            $this->lastSeenMessageId = $maxFetchedId;
        }
        $this->lastSyncedEditedAt = now()->subSecond()->toDateTimeString();

        $pendingDevices = $project->activeClientDevices
            ->filter(fn ($dev) => filled($dev->public_key) && blank($dev->encrypted_room_key))
            ->map(fn ($dev): array => [
                'id' => $dev->id,
                'publicKey' => $dev->public_key,
            ])
            ->values()
            ->all();

        $hasEncryptedMessages = $project->chatMessages()
            ->whereIn('sender_role', [ChatMessage::SENDER_FREELANCER, ChatMessage::SENDER_CLIENT])
            ->exists();

        $roomInitialized = filled($project->freelancer_encrypted_room_key)
            || $project->clientDevices()->whereNotNull('encrypted_room_key')->exists()
            || $hasEncryptedMessages;

        $this->e2eeState = [
            'role' => 'freelancer',
            'scope' => 'freelancer_'.$project->id,
            'projectId' => $project->id,
            'myStoredPublicKey' => $project->freelancer_chat_public_key,
            'roomInitialized' => $roomInitialized,
            'incomingWrappedKey' => $project->freelancer_encrypted_room_key,
            'incomingWrapIv' => $project->freelancer_key_wrap_iv,
            'incomingWrappedByPublicKey' => $project->freelancer_key_wrapped_by_public_key,
            'pendingDevices' => $pendingDevices,
            'needsWrapForFreelancer' => false,
            'freelancerPublicKey' => $project->freelancer_chat_public_key,
            'attachmentUploadUrl' => route('chat.attachments.upload', ['project' => $project->id]),
            'attachmentMaxBytes' => (int) config('sonex.storage.chat_attachment_max_bytes', 15 * 1024 * 1024),
            'messages' => $messages,
        ];

        if ($dispatchEvent) {
            $this->dispatch('sonex-e2ee-state', state: $this->e2eeState);
        }
    }

    private function hydrateFromAction(AgentAction $action): void
    {
        $this->activeRunId = $action->run_id;

        $this->scopeAnalysis = [
            'run_id' => $action->run_id,
            'is_out_of_scope' => (bool) $action->is_out_of_scope,
            'verdict' => $action->is_out_of_scope ? 'OUT_OF_SCOPE' : 'IN_SCOPE',
            'ai_reasoning' => $action->ai_reasoning,
            'comparison_data' => $action->comparison_data ?? [],
            'action_id' => $action->id,
            'invoice_number' => $action->invoice_number,
            'final_addon_fee' => (int) $action->final_addon_fee,
            'status' => $action->status?->value,
            'tool_payload' => $action->tool_payload ?? [],
            'selected_tone' => $action->selected_tone?->value ?? EmailTone::PROFESSIONAL->value,
            'suggested_reply' => null,
            'pii_masked_count' => 0,
            'trigger_message' => $action->trigger_message,
        ];
    }
}
