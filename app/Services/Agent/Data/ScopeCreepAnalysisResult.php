<?php

namespace App\Services\Agent\Data;

use App\Models\AgentAction;

readonly class ScopeCreepAnalysisResult
{
    /**
     * @param  array<string, mixed>  $comparisonData
     */
    public function __construct(
        public string $runId,
        public bool $isOutOfScope,
        public string $verdict,
        public string $aiReasoning,
        public array $comparisonData,
        public ?AgentAction $action = null,
        public ?string $suggestedReply = null,
        public int $piiMaskedCount = 0,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toLivewireArray(): array
    {
        return [
            'run_id' => $this->runId,
            'is_out_of_scope' => $this->isOutOfScope,
            'verdict' => $this->verdict,
            'ai_reasoning' => $this->aiReasoning,
            'comparison_data' => $this->comparisonData,
            'action_id' => $this->action?->id,
            'invoice_number' => $this->action?->invoice_number,
            'final_addon_fee' => $this->action?->final_addon_fee ?? 0,
            'status' => $this->action?->status?->value,
            'tool_payload' => $this->action?->tool_payload ?? [],
            'selected_tone' => $this->action?->selected_tone?->value ?? 'professional',
            'suggested_reply' => $this->suggestedReply,
            'pii_masked_count' => $this->piiMaskedCount,
            'trigger_message' => $this->action?->trigger_message,
        ];
    }
}
