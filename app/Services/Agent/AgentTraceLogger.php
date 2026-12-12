<?php

namespace App\Services\Agent;

use App\Models\AgentLog;
use Illuminate\Support\Str;

class AgentTraceLogger
{
    private int $nextStep = 1;

    public function __construct(private readonly string $runId) {}

    public static function start(?string $runId = null): self
    {
        return new self($runId ?? (string) Str::uuid());
    }

    public function runId(): string
    {
        return $this->runId;
    }

    /**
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
}
