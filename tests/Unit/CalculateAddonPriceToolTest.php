<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Models\User;
use App\Services\Agent\Tools\CalculateAddonPriceTool;
use Tests\TestCase;

class CalculateAddonPriceToolTest extends TestCase
{
    public function test_it_calculates_prd_demo_scenario_fee_deterministically(): void
    {
        $tool = new CalculateAddonPriceTool();

        // 4 jam × Rp150.000 × 1.25 (medium) = Rp750.000
        $result = $tool->execute([
            'estimated_hours' => 4,
            'hourly_rate' => 150000,
            'complexity' => 'medium',
            'line_items' => [
                ['title' => 'Dashboard Admin Kelola Produk', 'estimated_hours' => 3],
                ['title' => 'Redesign Seluruh Ilustrasi Kustom', 'estimated_hours' => 1],
            ],
        ]);

        $this->assertSame(750000, $result['raw_amount']);
        $this->assertSame(750000, $result['recommended_addon_fee']);
        $this->assertSame('Rp750.000', $result['recommended_addon_fee_formatted']);
        $this->assertCount(2, $result['line_items']);
        $this->assertSame(750000, array_sum(array_column($result['line_items'], 'fee')));
    }

    public function test_it_rounds_up_to_rounding_increment_for_high_complexity(): void
    {
        $tool = new CalculateAddonPriceTool();

        // 3 jam × Rp150.000 × 1.5 (high) = Rp675.000 -> dibulatkan ke Rp700.000
        $result = $tool->execute([
            'estimated_hours' => 3,
            'hourly_rate' => 150000,
            'complexity' => 'high',
        ]);

        $this->assertSame(675000, $result['raw_amount']);
        $this->assertSame(700000, $result['recommended_addon_fee']);
        $this->assertSame(1.5, $result['complexity_multiplier']);
    }

    public function test_it_prefers_authenticated_freelancer_db_hourly_rate_over_llm_argument(): void
    {
        $tool = new CalculateAddonPriceTool();

        $user = new User(['hourly_rate' => 200000]);
        $project = new Project();
        $project->setRelation('user', $user);

        // LLM mistakenly passes 100000, tool must enforce DB hourly_rate = 200000
        $result = $tool->execute([
            'estimated_hours' => 2,
            'hourly_rate' => 100000,
            'complexity' => 'low',
        ], ['project' => $project]);

        $this->assertSame(200000, $result['hourly_rate']);
        $this->assertSame(400000, $result['recommended_addon_fee']);
    }
}
