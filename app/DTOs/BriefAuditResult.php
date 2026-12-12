<?php

namespace App\DTOs;

use App\Enums\RiskLevel;

class BriefAuditResult
{
    /**
     * @param  array<int, array{title: string, description: string}>  $scopeItems
     * @param  array<int, array{code: string, severity: string, title: string, explanation: string, recommendation: string}>  $redFlags
     */
    public function __construct(
        public readonly string $runId,
        public readonly string $title,
        public readonly string $clientName,
        public readonly string $clientEmail,
        public readonly int $baseBudget,
        public readonly int $maxRevisions,
        public readonly ?string $deadline,
        public readonly array $scopeItems,
        public readonly array $redFlags,
        public readonly int $riskScore,
        public readonly RiskLevel $riskLevel,
        public readonly string $auditSummary,
        public readonly ?string $briefFilePath = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'run_id' => $this->runId,
            'title' => $this->title,
            'client_name' => $this->clientName,
            'client_email' => $this->clientEmail,
            'base_budget' => $this->baseBudget,
            'max_revisions' => $this->maxRevisions,
            'deadline' => $this->deadline,
            'scope_items' => $this->scopeItems,
            'red_flags' => $this->redFlags,
            'risk_score' => $this->riskScore,
            'risk_level' => $this->riskLevel->value,
            'risk_level_label' => $this->riskLevel->label(),
            'audit_summary' => $this->auditSummary,
            'brief_file_path' => $this->briefFilePath,
        ];
    }
}
