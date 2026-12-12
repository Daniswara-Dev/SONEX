<?php

namespace App\Services\Agent;

use App\Models\AgentLog;
use Illuminate\Support\Str;

class AgentTraceLogger
{
    public function newRunId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * Record a completed/waiting/failed step chronologically for a run_id.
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
        $nextOrder = ((int) AgentLog::query()->where('run_id', $runId)->max('step_order')) + 1;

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
}
