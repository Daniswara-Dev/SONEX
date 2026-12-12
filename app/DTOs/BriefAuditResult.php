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
}
