<?php

namespace App\Services\Agent;

use App\Models\AgentLog;
use Illuminate\Support\Str;

class AgentTraceLogger
{
    private int $nextStep = 1;

    private string $runId;

    /** @var array<string, int> */
    private array $runStepCounters = [];

    public function __construct(?string $runId = null)
    {
        $this->runId = $runId ?? (string) Str::uuid();
    }

    public static function start(?string $runId = null): self
    {
        return new self($runId ?? (string) Str::uuid());
    }

    public function runId(): string
    {
        return $this->runId;
    }

    public function newRunId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * Stateful run-bound log writer (digunakan oleh auditBrief Fase 2).
     *
     * @param  array<string, mixed>  $detail  Jangan pernah menulis PII mentah ke sini.
     */
    public function log(
        string $stepName,
        array $detail = [],
        ?string $toolName = null,
        string $status = 'completed',
        ?int $projectId = null,
        ?int $agentActionId = null,
        ?int $durationMs = null,
    ): AgentLog {
        return AgentLog::query()->create([
            'project_id' => $projectId,
            'agent_action_id' => $agentActionId,
            'run_id' => $this->runId,
            'step_order' => $this->nextStep++,
            'step_name' => $stepName,
            'tool_name' => $toolName,
            'status' => $status,
            'detail' => $detail === [] ? null : $detail,
            'duration_ms' => $durationMs,
            'created_at' => now(),
        ]);
    }

    /**
     * Record a completed/waiting/failed step chronologically for an explicit run_id (digunakan oleh Scope Creep Fase 3).
     *
     * @param  array<string, mixed>|null  $detail
     */
    public function record(
        ?int $projectId,
        string $runId,
        string $stepName,
        ?string $toolName = null,
        string $status = 'completed',
        ?array $detail = null,
        ?int $durationMs = null,
        ?int $agentActionId = null,
    ): AgentLog {
        $nextOrder = $this->nextStepForRun($runId);

        return AgentLog::query()->create([
            'project_id' => $projectId,
            'agent_action_id' => $agentActionId,
            'run_id' => $runId,
            'step_order' => $nextOrder,
            'step_name' => $stepName,
            'tool_name' => $toolName,
            'status' => $status,
            'detail' => $detail,
            'duration_ms' => $durationMs,
            'created_at' => now(),
        ]);
    }

    /**
     * Start a running step that will be finalized via finishStep().
     *
     * @param  array<string, mixed>|null  $detail
     */
    public function startStep(
        ?int $projectId,
        string $runId,
        string $stepName,
        ?string $toolName = null,
        ?array $detail = null,
        ?int $agentActionId = null,
    ): AgentLog {
        return $this->record(
            projectId: $projectId,
            runId: $runId,
            stepName: $stepName,
            toolName: $toolName,
            status: 'running',
            detail: $detail,
            durationMs: null,
            agentActionId: $agentActionId,
        );
    }

    /**
     * Finalize a running trace step with status, duration, and output details.
     *
     * @param  array<string, mixed>|null  $detail
     */
    public function finishStep(
        AgentLog $log,
        string $status = 'completed',
        ?array $detail = null,
        ?int $durationMs = null,
        ?int $agentActionId = null,
    ): AgentLog {
        $mergedDetail = array_merge($log->detail ?? [], $detail ?? []);

        $log->forceFill([
            'status' => $status,
            'detail' => $mergedDetail === [] ? null : $mergedDetail,
            'duration_ms' => $durationMs,
            'agent_action_id' => $agentActionId ?? $log->agent_action_id,
        ])->save();

        return $log->refresh();
    }

    /**
     * Link all existing logs for a run_id to the created AgentAction record.
     */
    public function attachActionToRun(string $runId, int $agentActionId): void
    {
        AgentLog::query()
            ->where('run_id', $runId)
            ->whereNull('agent_action_id')
            ->update(['agent_action_id' => $agentActionId]);
    }

    private function nextStepForRun(string $runId): int
    {
        if (! array_key_exists($runId, $this->runStepCounters)) {
            $this->runStepCounters[$runId] = (int) AgentLog::query()
                ->where('run_id', $runId)
                ->max('step_order');
        }

        return ++$this->runStepCounters[$runId];
    }
}
