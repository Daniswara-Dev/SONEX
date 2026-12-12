<?php

namespace App\Livewire\Agent;

use App\Models\AgentLog;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class LiveAgentTrace extends Component
{
    public ?int $projectId = null;

    #[Reactive]
    public ?string $runId = null;

    public ?string $selectedRunId = null;

    public function mount(?int $projectId = null, ?string $runId = null): void
    {
        $this->projectId = $projectId;
        $this->runId = $runId;
    }

    #[On('agent-trace-updated')]
    public function syncRun(?string $runId = null): void
    {
        if (filled($runId)) {
            $this->selectedRunId = $runId;
        }
    }

    public function selectRun(string $runId): void
    {
        $this->selectedRunId = $runId;
    }

    public function render(): View
    {
        $authorizedProjectId = null;

        if ($this->projectId !== null) {
            $ownsProject = Project::query()
                ->whereKey($this->projectId)
                ->where('user_id', Auth::id())
                ->exists();

            if ($ownsProject) {
                $authorizedProjectId = $this->projectId;
            }
        }

        $recentRuns = collect();
        if ($authorizedProjectId !== null) {
            $recentRuns = AgentLog::query()
                ->where('project_id', $authorizedProjectId)
                ->selectRaw('run_id, MAX(created_at) as last_seen_at, COUNT(*) as steps_count')
                ->groupBy('run_id')
                ->orderByDesc('last_seen_at')
                ->limit(8)
                ->get();
        }

        $effectiveRunId = $this->selectedRunId
            ?: $this->runId
            ?: $recentRuns->first()?->run_id;

        // If reactive runId changed externally (new analysis), prioritize it over stale selection
        if (filled($this->runId) && $this->selectedRunId === null) {
            $effectiveRunId = $this->runId;
        }

        $logs = collect();
        if (filled($effectiveRunId) && $authorizedProjectId !== null) {
            $logs = AgentLog::query()
                ->where('project_id', $authorizedProjectId)
                ->where('run_id', $effectiveRunId)
                ->orderBy('step_order')
                ->orderBy('id')
                ->get();
        }

        $totalDurationMs = (int) $logs->sum(fn (AgentLog $log) => (int) ($log->duration_ms ?? 0));
        $lastLog = $logs->last();
        $hasHitlPause = $lastLog !== null && $lastLog->status === 'waiting_hitl';
        $hasFailure = $lastLog !== null && $lastLog->status === 'failed';

        return view('livewire.agent.live-agent-trace', [
            'logs' => $logs,
            'recentRuns' => $recentRuns,
            'effectiveRunId' => $effectiveRunId,
            'totalDurationMs' => $totalDurationMs,
            'hasHitlPause' => $hasHitlPause,
            'hasFailure' => $hasFailure,
        ]);
    }
}
