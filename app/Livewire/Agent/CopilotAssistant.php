<?php

namespace App\Livewire\Agent;

use App\Models\CopilotMessage;
use App\Models\Project;
use App\Services\Agent\CopilotService;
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

#[Title('Asisten AI SONEX')]
class CopilotAssistant extends Component
{
    #[Reactive]
    public ?int $projectId = null;

    #[Locked]
    public bool $embedded = false;

    public string $selectedProjectFilter = '';

    public string $prompt = '';

    public bool $maskPii = true;

    public ?string $errorMessage = null;

    public function mount(?int $projectId = null, bool $embedded = false): void
    {
        $this->projectId = $projectId;
        $this->embedded = $embedded;
        $this->selectedProjectFilter = $projectId !== null ? (string) $projectId : '';
        $this->maskPii = (bool) (Auth::user()?->auto_mask_pii ?? true);
    }

    public function updatedSelectedProjectFilter(string $value): void
    {
        if ($this->embedded) {
            return;
        }

        $this->errorMessage = null;

        if ($value === '') {
            return;
        }

        $project = Auth::user()->projects()->whereKey((int) $value)->first();
        $this->selectedProjectFilter = $project !== null ? (string) $project->id : '';
    }

    public function useQuickPrompt(string $text): void
    {
        $this->prompt = $text;
    }

    public function send(CopilotService $copilotService, ?string $submittedPrompt = null): void
    {
        $this->errorMessage = null;

        if ($submittedPrompt !== null) {
            $this->prompt = $submittedPrompt;
        }

        $validated = $this->validate([
            'prompt' => ['required', 'string', 'min:1', 'max:3000'],
            'maskPii' => ['boolean'],
        ], [
            'prompt.required' => 'Ketik pesan atau pertanyaan untuk SONEX AI.',
        ]);

        $user = Auth::user();
        $throttleKey = 'copilot-chat:'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 15)) {
            $this->errorMessage = 'Terlalu banyak pesan ke Asisten AI dalam satu menit. Tunggu sebentar lalu coba lagi.';

            return;
        }

        RateLimiter::hit($throttleKey);

        $activeProject = $this->resolveAuthorizedProject();

        try {
            $copilotService->ask(
                user: $user,
                question: $validated['prompt'],
                project: $activeProject,
                maskPii: (bool) $validated['maskPii'],
            );

            $this->prompt = '';
            $this->dispatch('copilot-message-sent');
        } catch (GeminiApiException|InvalidArgumentException $exception) {
            $this->errorMessage = $exception->getMessage();
        } catch (Throwable $exception) {
            report($exception);
            $this->errorMessage = 'Gagal menghubungi SONEX AI Copilot. Coba lagi beberapa saat.';
        }
    }

    public function clearConversation(): void
    {
        $activeProject = $this->resolveAuthorizedProject();

        CopilotMessage::query()
            ->where('user_id', Auth::id())
            ->when(
                $activeProject !== null,
                fn ($q) => $q->where('project_id', $activeProject->id),
                fn ($q) => $q->whereNull('project_id')
            )
            ->delete();
    }

    public function render(): View
    {
        $user = Auth::user();
        $activeProject = $this->resolveAuthorizedProject();

        $messages = CopilotMessage::query()
            ->where('user_id', $user->id)
            ->when(
                $activeProject !== null,
                fn ($q) => $q->where('project_id', $activeProject->id),
                fn ($q) => $q->whereNull('project_id')
            )
            ->orderBy('id')
            ->limit(60)
            ->get();

        $projects = $this->embedded
            ? collect()
            : $user->projects()->orderBy('title')->get(['id', 'title', 'client_name']);

        return view('livewire.agent.copilot-assistant', [
            'activeProject' => $activeProject,
            'messages' => $messages,
            'projects' => $projects,
            'geminiConfigured' => filled(config('sonex.gemini.api_key')),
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
}
