<?php

namespace App\Services\Execution;

use App\Models\AgentAction;
use App\Models\AgentLog;

/**
 * Penulis jejak eksekusi HITL ke tabel agent_logs.
 *
 * Fase 3 memiliki AgentTraceLogger untuk fase analisis. Kelas ini khusus
 * mencatat langkah pasca-approval agar panel Live Agent Trace tetap utuh.
 */
class ExecutionTrace
{
    /** @var array<string, int> */
    private array $runStepCounters = [];

    /**
     * @param  array<string, mixed>  $detail
     */
    public function log(
        AgentAction $action,
        string $stepName,
        string $status = 'completed',
        ?string $toolName = null,
        array $detail = [],
        ?int $durationMs = null,
    ): AgentLog {
        $runId = (string) $action->run_id;

        if (! array_key_exists($runId, $this->runStepCounters)) {
            $this->runStepCounters[$runId] = (int) AgentLog::query()
                ->where('run_id', $runId)
                ->max('step_order');
        }

        $nextStep = ++$this->runStepCounters[$runId];

        return AgentLog::query()->create([
            'project_id' => $action->project_id,
            'agent_action_id' => $action->getKey(),
            'run_id' => $action->run_id,
            'step_order' => $nextStep,
            'step_name' => $stepName,
            'tool_name' => $toolName,
            'status' => $status,
            'detail' => $detail,
            'duration_ms' => $durationMs,
        ]);
    }

    public function hasCompletedStep(AgentAction $action, string $stepName, ?string $contentHash = null): bool
    {
        $logs = AgentLog::query()
            ->where('agent_action_id', $action->getKey())
            ->where('step_name', $stepName)
            ->where('status', 'completed')
            ->get();

        if ($contentHash === null) {
            return $logs->isNotEmpty();
        }

        return $logs->contains(
            fn (AgentLog $log) => data_get($log->detail, 'content_hash') === $contentHash
        );
    }
}
