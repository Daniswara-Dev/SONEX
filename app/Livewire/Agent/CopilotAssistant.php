<?php

namespace App\Livewire\Agent;

use App\Http\Controllers\CopilotAttachmentController;
use App\Models\CopilotConversation;
use App\Models\CopilotMessage;
use App\Models\Project;
use App\Services\Agent\CopilotService;
use App\Services\Agent\Exceptions\CopilotCancelledException;
use App\Services\Agent\Exceptions\GeminiApiException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Reactive;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Title('Asisten AI')]
class CopilotAssistant extends Component
{
    #[Reactive]
    public ?int $projectId = null;

    #[Locked]
    public bool $embedded = false;

    #[Locked]
    public bool $canInsertToChat = false;

    public string $selectedProjectFilter = '';

    public ?int $activeConversationId = null;

    public bool $isNewChatDraft = false;

    public string $searchQuery = '';

    public string $prompt = '';

    public bool $maskPii = true;

    public ?string $errorMessage = null;

    public function mount(?int $projectId = null, bool $embedded = false, bool $canInsertToChat = false): void
    {
        $this->projectId = $projectId;
        $this->embedded = $embedded;
        $this->canInsertToChat = $canInsertToChat;
        $this->selectedProjectFilter = $projectId !== null ? (string) $projectId : '';
        $this->maskPii = (bool) (Auth::user()?->auto_mask_pii ?? true);

        $latest = $this->findLatestConversationForProject($this->resolveAuthorizedProject()?->id);
        $this->activeConversationId = $latest?->id;
        $this->isNewChatDraft = false;
    }

    public function updatedSelectedProjectFilter(string $value): void
    {
        if ($this->embedded) {
            return;
        }

        $this->errorMessage = null;

        if ($value === '') {
            $this->selectedProjectFilter = '';
            $latest = $this->findLatestConversationForProject(null);
            $this->activeConversationId = $latest?->id;
            $this->isNewChatDraft = false;

            return;
        }

        $project = Auth::user()->projects()->whereKey((int) $value)->first();
        $this->selectedProjectFilter = $project !== null ? (string) $project->id : '';

        $latest = $this->findLatestConversationForProject($project?->id);
        $this->activeConversationId = $latest?->id;
        $this->isNewChatDraft = false;
    }

    public function startNewChat(): void
    {
        $this->errorMessage = null;
        $this->activeConversationId = null;
        $this->isNewChatDraft = true;
        $this->prompt = '';
        $this->dispatch('copilot-focus-input');
    }

    public function selectConversation(int $conversationId): void
    {
        $this->errorMessage = null;

        $conversation = CopilotConversation::query()
            ->whereKey($conversationId)
            ->where('user_id', Auth::id())
            ->first();

        if ($conversation === null) {
            return;
        }

        if ($this->embedded && $conversation->project_id !== $this->resolveAuthorizedProject()?->id) {
            return;
        }

        $this->activeConversationId = $conversation->id;
        $this->isNewChatDraft = false;

        if (! $this->embedded) {
            $this->selectedProjectFilter = $conversation->project_id !== null
                ? (string) $conversation->project_id
                : '';
        }

        $this->dispatch('copilot-message-sent');
    }

    public function togglePinConversation(int $conversationId): void
    {
        $conversation = CopilotConversation::query()
            ->whereKey($conversationId)
            ->where('user_id', Auth::id())
            ->first();

        if ($conversation === null) {
            return;
        }

        $conversation->forceFill([
            'is_pinned' => ! $conversation->is_pinned,
        ])->save();
    }

    public function renameConversation(int $conversationId, string $title): bool
    {
        $cleanTitle = trim((string) preg_replace('/\s+/', ' ', $title));
        if ($cleanTitle === '') {
            return false;
        }

        $conversation = CopilotConversation::query()
            ->whereKey($conversationId)
            ->where('user_id', Auth::id())
            ->first();

        if ($conversation === null) {
            return false;
        }

        $conversation->forceFill([
            'title' => mb_substr($cleanTitle, 0, 120),
        ])->save();

        return true;
    }

    public function deleteConversation(int $conversationId): void
    {
        $conversation = CopilotConversation::query()
            ->whereKey($conversationId)
            ->where('user_id', Auth::id())
            ->first();

        if ($conversation === null) {
            return;
        }

        $paths = $conversation->messages()
            ->whereNotNull('attachment_path')
            ->pluck('attachment_path')
            ->all();

        $conversation->delete();

        foreach ($paths as $path) {
            CopilotAttachmentController::deleteStoredAttachment(is_string($path) ? $path : null);
        }

        if ($this->activeConversationId === $conversationId) {
            $this->activeConversationId = null;
            $this->isNewChatDraft = true;
        }
    }

    public function useQuickPrompt(string $text): void
    {
        $this->prompt = $text;
    }

    public function send(
        CopilotService $copilotService,
        ?string $submittedPrompt = null,
        ?string $attachmentToken = null,
        ?string $requestId = null,
    ): void {
        $this->errorMessage = null;

        if ($submittedPrompt !== null) {
            $this->prompt = $submittedPrompt;
        }

        $user = Auth::user();
        $cleanRequestId = is_string($requestId) && preg_match('/^[A-Za-z0-9._-]{6,64}$/', trim($requestId)) === 1
            ? trim($requestId)
            : null;
        $attachment = null;
        $cleanToken = is_string($attachmentToken) ? trim($attachmentToken) : '';

        if ($cleanToken !== '') {
            $attachment = CopilotAttachmentController::consumePendingUpload($cleanToken, (int) $user->id);

            if ($attachment === null) {
                $this->errorMessage = 'Sesi unggahan lampiran sudah kedaluwarsa atau tidak valid. Coba unggah ulang.';

                return;
            }
        }

        $validated = $this->validate([
            'prompt' => $attachment !== null
                ? ['nullable', 'string', 'max:3000']
                : ['required', 'string', 'min:1', 'max:3000'],
            'maskPii' => ['boolean'],
        ], [
            'prompt.required' => 'Ketik pesan atau lampirkan berkas untuk Solve.',
        ]);

        $throttleKey = 'copilot-chat:'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 15)) {
            if ($attachment !== null) {
                CopilotAttachmentController::deleteStoredAttachment($attachment['path']);
            }
            $this->errorMessage = 'Terlalu banyak pesan ke Solve dalam satu menit. Tunggu sebentar lalu coba lagi.';

            return;
        }

        RateLimiter::hit($throttleKey);

        $activeProject = $this->resolveAuthorizedProject();
        $activeConversation = $this->resolveActiveConversation($activeProject);

        try {
            $reply = $copilotService->ask(
                user: $user,
                question: (string) ($validated['prompt'] ?? ''),
                project: $activeProject,
                maskPii: (bool) $validated['maskPii'],
                attachment: $attachment,
                conversation: $activeConversation,
                onStatus: fn (string $status) => $this->streamAiStatus($status),
                requestId: $cleanRequestId,
            );

            $this->activeConversationId = $reply->conversation_id;
            $this->isNewChatDraft = false;
            $this->prompt = '';
            $this->dispatch('copilot-message-sent');
        } catch (CopilotCancelledException) {
            if (
                $attachment !== null
                && ! CopilotMessage::query()->where('attachment_path', $attachment['path'])->exists()
            ) {
                CopilotAttachmentController::deleteStoredAttachment($attachment['path']);
            }
            $this->prompt = '';
        } catch (GeminiApiException|InvalidArgumentException $exception) {
            if (
                $attachment !== null
                && ! CopilotMessage::query()->where('attachment_path', $attachment['path'])->exists()
            ) {
                CopilotAttachmentController::deleteStoredAttachment($attachment['path']);
            }
            $this->errorMessage = $exception->getMessage();
        } catch (Throwable $exception) {
            if (
                $attachment !== null
                && ! CopilotMessage::query()->where('attachment_path', $attachment['path'])->exists()
            ) {
                CopilotAttachmentController::deleteStoredAttachment($attachment['path']);
            }
            report($exception);
            $this->errorMessage = 'Gagal menghubungi Solve. Coba lagi beberapa saat.';
        } finally {
            if ($cleanRequestId !== null) {
                CopilotService::clearCancelled((int) $user->id, $cleanRequestId);
            }
        }
    }

    public function clearConversation(): void
    {
        $activeProject = $this->resolveAuthorizedProject();
        $activeConversation = $this->resolveActiveConversation($activeProject);

        if ($activeConversation !== null) {
            $this->deleteConversation($activeConversation->id);

            return;
        }

        $query = CopilotMessage::query()
            ->where('user_id', Auth::id())
            ->whereNull('conversation_id')
            ->when(
                $activeProject !== null,
                fn ($q) => $q->where('project_id', $activeProject->id),
                fn ($q) => $q->whereNull('project_id')
            );

        $paths = (clone $query)
            ->whereNotNull('attachment_path')
            ->pluck('attachment_path')
            ->all();

        $query->delete();

        foreach ($paths as $path) {
            CopilotAttachmentController::deleteStoredAttachment(is_string($path) ? $path : null);
        }
    }

    public function render(): View
    {
        $user = Auth::user();
        $activeProject = $this->resolveAuthorizedProject();
        $activeConversation = $this->resolveActiveConversation($activeProject);

        // Jika tidak sedang mode New Chat dan belum ada sesi aktif (mis. pindah proyek di /chat), muat sesi terbaru konteks ini
        if (! $this->isNewChatDraft && $activeConversation === null) {
            $activeConversation = $this->findLatestConversationForProject($activeProject?->id);
            $this->activeConversationId = $activeConversation?->id;
        }

        if ($activeConversation !== null) {
            $messages = $activeConversation->messages()->limit(60)->get();
        } elseif ($this->isNewChatDraft) {
            $messages = collect();
        } else {
            // Fallback kompatibilitas untuk pesan lama tanpa conversation_id
            $messages = CopilotMessage::query()
                ->where('user_id', $user->id)
                ->whereNull('conversation_id')
                ->when(
                    $activeProject !== null,
                    fn ($q) => $q->where('project_id', $activeProject->id),
                    fn ($q) => $q->whereNull('project_id')
                )
                ->orderBy('id')
                ->limit(60)
                ->get();
        }

        $conversationsQuery = CopilotConversation::query()
            ->where('user_id', $user->id)
            ->with('project:id,title')
            ->when($this->embedded, function ($q) use ($activeProject): void {
                if ($activeProject !== null) {
                    $q->where('project_id', $activeProject->id);
                } else {
                    $q->whereNull('project_id');
                }
            })
            ->when(! $this->embedded && trim($this->searchQuery) !== '', function ($q): void {
                $term = '%'.trim($this->searchQuery).'%';
                $q->where('title', 'like', $term);
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit($this->embedded ? 20 : 60)
            ->get();

        $pinnedConversations = $conversationsQuery->where('is_pinned', true)->values();
        $recentConversations = $conversationsQuery->where('is_pinned', false)->values();

        $projects = $this->embedded
            ? collect()
            : $user->projects()->orderBy('title')->get(['id', 'title', 'client_name', 'status']);

        return view('livewire.agent.copilot-assistant', [
            'activeProject' => $activeProject,
            'activeConversation' => $activeConversation,
            'pinnedConversations' => $pinnedConversations,
            'recentConversations' => $recentConversations,
            'allEmbeddedConversations' => $conversationsQuery,
            'messages' => $messages,
            'projects' => $projects,
            'geminiConfigured' => filled(config('sonex.gemini.api_key')),
            'attachmentUploadUrl' => route('assistant.attachments.upload'),
            'cancelUrl' => route('assistant.cancel'),
            'attachmentMaxBytes' => (int) config('sonex.storage.copilot_attachment_max_bytes', 12 * 1024 * 1024),
        ]);
    }

    private function resolveAuthorizedProject(): ?Project
    {
        $targetId = $this->embedded
            ? $this->projectId
            : ($this->selectedProjectFilter !== '' ? (int) $this->selectedProjectFilter : null);

        if (! $targetId) {
            return null;
        }

        return Auth::user()->projects()->whereKey($targetId)->first();
    }

    private function resolveActiveConversation(?Project $activeProject): ?CopilotConversation
    {
        if ($this->isNewChatDraft || $this->activeConversationId === null) {
            return null;
        }

        $conversation = CopilotConversation::query()
            ->whereKey($this->activeConversationId)
            ->where('user_id', Auth::id())
            ->first();

        if ($conversation === null) {
            $this->activeConversationId = null;

            return null;
        }

        // Di mode embedded (/chat), jika pengguna berpindah proyek maka otomatis pindah ke sesi proyek tersebut
        if ($this->embedded && $conversation->project_id !== $activeProject?->id) {
            $this->activeConversationId = null;

            return null;
        }

        return $conversation;
    }

    private function findLatestConversationForProject(?int $projectId): ?CopilotConversation
    {
        return CopilotConversation::query()
            ->where('user_id', Auth::id())
            ->when(
                $projectId !== null,
                fn ($q) => $q->where('project_id', $projectId),
                fn ($q) => $q->whereNull('project_id')
            )
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->first();
    }

    private function streamAiStatus(string $status): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $this->stream(
            to: 'aiStatus',
            content: e($status),
            replace: true,
        );
    }
}
