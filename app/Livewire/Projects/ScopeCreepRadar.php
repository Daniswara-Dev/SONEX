<?php

namespace App\Livewire\Projects;

use App\Enums\ActionStatus;
use App\Enums\EmailTone;
use App\Models\AgentAction;
use App\Models\AgentLog;
use App\Models\Project;
use App\Services\Agent\AgentService;
use App\Services\Agent\Exceptions\GeminiApiException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Title('Scope Creep Radar')]
class ScopeCreepRadar extends Component
{
    public Project $project;

    public bool $embedded = false;

    public string $clientMessage = '';

    public bool $maskPii = true;

    public ?string $activeRunId = null;

    /** @var array<string, mixed>|null */
    public ?array $analysisResult = null;

    public string $previewTone = 'professional';

    public ?string $errorMessage = null;

    public function mount(Project $project, bool $embedded = false): void
    {
        abort_unless($project->user_id === Auth::id(), 403);

        $this->project = $project->load(['user', 'baselineScopeItems', 'addonScopeItems']);
        $this->embedded = $embedded;
        $this->maskPii = (bool) (Auth::user()?->auto_mask_pii ?? true);
        $this->previewTone = Auth::user()?->default_tone?->value ?? EmailTone::PROFESSIONAL->value;

        $latestAction = $this->project->agentActions()->first();
        if ($latestAction !== null) {
            $this->hydrateFromAction($latestAction);
        } else {
            $this->activeRunId = AgentLog::query()
                ->where('project_id', $this->project->id)
                ->latest('created_at')
                ->value('run_id');
        }
    }

    public function fillSampleMessage(string $type): void
    {
        $this->errorMessage = null;

        $this->clientMessage = match ($type) {
            'out_of_scope' => 'Mas, sekalian bikinin dashboard admin buat kelola produk sama ubah semua ilustrasi ya, deadline tetep besok.',
            'in_scope' => 'Mas, minta tolong ganti warna tombol WhatsApp jadi hijau kopi yang lebih gelap dan perbaiki typo di bagian Tentang Kami ya, ini masuk revisi ke-2.',
            default => '',
        };
    }

    public function analyze(AgentService $agentService): void
    {
        $this->errorMessage = null;

        $validated = $this->validate([
            'clientMessage' => ['required', 'string', 'min:10', 'max:5000'],
            'maskPii' => ['boolean'],
        ], [
            'clientMessage.required' => 'Tempelkan chat atau pesan permintaan baru dari klien terlebih dahulu.',
            'clientMessage.min' => 'Pesan klien minimal 10 karakter agar agen dapat membandingkan dengan baseline proyek.',
        ]);

        $throttleKey = 'scope-creep:'.Auth::id();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $this->errorMessage = 'Terlalu banyak analisis Scope Creep dalam satu menit. Tunggu sebentar lalu coba lagi.';

            return;
        }

        RateLimiter::hit($throttleKey);

        try {
            $result = $agentService->analyzeScopeCreep(
                project: $this->project,
                clientMessage: $validated['clientMessage'],
                maskPii: (bool) $validated['maskPii'],
            );

            $this->activeRunId = $result->runId;
            $this->analysisResult = $result->toLivewireArray();
            $this->analysisResult['trigger_message'] = $validated['clientMessage'];
            $this->previewTone = $result->action?->selected_tone?->value
                ?? Auth::user()?->default_tone?->value
                ?? EmailTone::PROFESSIONAL->value;

            $this->dispatch('agent-trace-updated', runId: $result->runId);
        } catch (GeminiApiException $exception) {
            $this->errorMessage = $exception->getMessage();
            $this->syncLatestFailedTrace();
        } catch (Throwable $exception) {
            report($exception);
            $this->errorMessage = 'Terjadi kesalahan saat menjalankan agen Scope Creep Radar: '.$exception->getMessage();
            $this->syncLatestFailedTrace();
        }
    }

    public function selectAction(int $actionId): void
    {
        $this->errorMessage = null;

        $action = $this->project->agentActions()->whereKey($actionId)->firstOrFail();
        $this->hydrateFromAction($action);
        $this->dispatch('agent-trace-updated', runId: $action->run_id);
    }

    public function setPreviewTone(string $tone): void
    {
        if (in_array($tone, array_column(EmailTone::cases(), 'value'), true)) {
            $this->previewTone = $tone;
        }
    }

    public function render(): View
    {
        $this->project->load(['baselineScopeItems', 'addonScopeItems']);

        $recentActions = $this->project->agentActions()
            ->limit(10)
            ->get();

        $pendingCount = $this->project->agentActions()
            ->where('status', ActionStatus::PENDING_APPROVAL->value)
            ->count();

        return view('livewire.projects.scope-creep-radar', [
            'recentActions' => $recentActions,
            'pendingCount' => $pendingCount,
            'tones' => EmailTone::cases(),
            'geminiConfigured' => filled(config('sonex.gemini.api_key')),
        ]);
    }

    private function hydrateFromAction(AgentAction $action): void
    {
        $this->activeRunId = $action->run_id;
        $this->previewTone = $action->selected_tone?->value ?? EmailTone::PROFESSIONAL->value;

        $this->analysisResult = [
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

    private function syncLatestFailedTrace(): void
    {
        $latestRunId = AgentLog::query()
            ->where('project_id', $this->project->id)
            ->latest('created_at')
            ->value('run_id');

        if (filled($latestRunId)) {
            $this->activeRunId = $latestRunId;
            $this->dispatch('agent-trace-updated', runId: $latestRunId);
        }
    }
}
