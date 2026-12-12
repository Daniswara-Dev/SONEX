<?php

namespace Tests\Unit;

use App\Enums\RiskLevel;
use App\Services\Agent\Tools\AuditBriefRisksTool;
use PHPUnit\Framework\TestCase;

class AuditBriefRisksToolTest extends TestCase
{
    public function test_it_normalizes_payload_and_derives_risk_level_from_score(): void
    {
        $tool = new AuditBriefRisksTool;

        $normalized = $tool->normalize([
            'title' => '  Landing Page Kopi  ',
            'client_name' => 'Budi',
            'client_email' => 'BUDI@EXAMPLE.COM',
            'base_budget' => 'Rp2.000.000',
            'max_revisions' => 2,
            'deadline' => '2027-01-20',
            'scope_items' => [
                ['title' => 'Landing page', 'description' => 'Hero + katalog'],
                ['title' => '', 'description' => 'dibuang'],
            ],
            'red_flags' => [
                [
                    'code' => 'no down payment',
                    'severity' => 'HIGH',
                    'title' => 'Tanpa DP',
                    'explanation' => 'Bayar penuh di akhir.',
                    'recommendation' => 'Minta DP 50%.',
                ],
                ['severity' => 'high', 'title' => ''],
            ],
            'risk_score' => 150,
            'audit_summary' => 'Berisiko tinggi.',
        ]);

        $this->assertSame('Landing Page Kopi', $normalized['title']);
        $this->assertSame('budi@example.com', $normalized['client_email']);
        $this->assertSame(2000000, $normalized['base_budget']);
        $this->assertSame('2027-01-20', $normalized['deadline']);
        $this->assertCount(1, $normalized['scope_items']);
        $this->assertCount(1, $normalized['red_flags']);
        $this->assertSame('NO_DOWN_PAYMENT', $normalized['red_flags'][0]['code']);
        $this->assertSame('high', $normalized['red_flags'][0]['severity']);
        $this->assertSame(100, $normalized['risk_score']);
        $this->assertSame(RiskLevel::HIGH_RISK, $normalized['risk_level']);
    }

    public function test_it_derives_score_from_severities_when_not_provided(): void
    {
        $tool = new AuditBriefRisksTool;

        $normalized = $tool->normalize([
            'title' => 'Kontrak Reels',
            'red_flags' => [
                ['title' => 'Revisi tanpa batas', 'severity' => 'high'],
                ['title' => 'Lisensi permanen', 'severity' => 'medium'],
                ['title' => 'Aset belum jelas', 'severity' => 'low'],
                ['title' => 'Severity aneh', 'severity' => 'critical'],
            ],
            'risk_score' => null,
        ]);

        // high 35 + medium 15 + low 5 + fallback medium 15
        $this->assertSame(70, $normalized['risk_score']);
        $this->assertSame(RiskLevel::HIGH_RISK, $normalized['risk_level']);
    }

    public function test_it_never_lets_ai_score_undercut_a_high_red_flag(): void
    {
        $tool = new AuditBriefRisksTool;

        $normalized = $tool->normalize([
            'title' => 'Kontrak Reels',
            'red_flags' => [
                ['title' => 'Revisi tanpa batas', 'severity' => 'high'],
            ],
            'risk_score' => 10,
        ]);

        $this->assertSame(35, $normalized['risk_score']);
        $this->assertSame(RiskLevel::WARNING, $normalized['risk_level']);
    }

    public function test_it_returns_safe_level_for_clean_brief(): void
    {
        $tool = new AuditBriefRisksTool;

        $normalized = $tool->normalize([
            'title' => 'Desain Logo',
            'base_budget' => 500000,
            'red_flags' => [],
            'risk_score' => 10,
        ]);

        $this->assertSame(10, $normalized['risk_score']);
        $this->assertSame(RiskLevel::SAFE, $normalized['risk_level']);
        $this->assertSame(2, $normalized['max_revisions']);
        $this->assertSame([], $normalized['scope_items']);
    }
}
