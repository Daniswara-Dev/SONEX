<?php

namespace App\Services\Agent\Tools;

use App\Enums\ActionStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\Agent\Contracts\AgentToolInterface;
use InvalidArgumentException;

class GetWorkspaceSummaryTool implements AgentToolInterface
{
    public function name(): string
    {
        return 'get_workspace_summary';
    }

    public function label(): string
    {
        return 'Membaca ringkasan seluruh proyek, tenggat, risiko & pendapatan freelancer';
    }

    public function declaration(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Mengambil daftar seluruh proyek milik freelancer yang sedang login beserta nilai kontrak, add-on disetujui, kuota revisi, deadline, skor risiko, jumlah red flags, profil Hybrid Task-Based Pricing, dan jumlah antrean pending approval.',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'status_filter' => [
                        'type' => 'STRING',
                        'description' => 'Opsional filter status proyek: all, active, completed, draft, atau archived.',
                    ],
                ],
            ],
        ];
    }

    public function execute(array $arguments, array $context = []): array
    {
        /** @var User|null $user */
        $user = $context['user'] ?? null;

        if (! $user instanceof User) {
            throw new InvalidArgumentException('Konteks user terotorisasi tidak tersedia untuk get_workspace_summary.');
        }

        $filter = strtolower(trim((string) ($arguments['status_filter'] ?? 'all')));

        $query = $user->projects()
            ->withCount(['baselineScopeItems', 'addonScopeItems', 'pendingActions'])
            ->latest();

        if (in_array($filter, ['active', 'completed', 'draft', 'archived'], true)) {
            $query->where('status', $filter);
        }

        $projects = $query->limit(25)->get();

        $pendingApprovals = $user->agentActions()
            ->where('agent_actions.status', ActionStatus::PENDING_APPROVAL->value)
            ->count();

        $pricingProfile = \App\Services\Pricing\PricingProfile::fromUser($user);
        $hourlyRate = $pricingProfile->legacyHourlyRate;
        $totalContractValue = (int) $projects->sum(fn (Project $p) => $p->total_budget);
        $protectedRevenue = (int) $projects->sum('approved_addon_total');

        return [
            'freelancer' => [
                'name' => $user->name,
                'profession' => $user->profession ?? 'Freelancer Digital',
                'hourly_rate' => $hourlyRate,
                'hourly_rate_formatted' => Project::formatRupiah($hourlyRate),
                'pricing_profile' => $pricingProfile->toToolSummary(),
                'default_tone' => $user->default_tone?->value ?? 'professional',
            ],
            'totals' => [
                'projects_count' => $projects->count(),
                'total_contract_value' => $totalContractValue,
                'total_contract_value_formatted' => Project::formatRupiah($totalContractValue),
                'protected_revenue' => $protectedRevenue,
                'protected_revenue_formatted' => Project::formatRupiah($protectedRevenue),
                'pending_approvals_count' => $pendingApprovals,
            ],
            'projects' => $projects->map(fn (Project $project) => [
                'id' => $project->id,
                'title' => $project->title,
                'client_name' => $project->client_name,
                'status' => $project->status->value,
                'base_budget' => (int) $project->base_budget,
                'base_budget_formatted' => Project::formatRupiah((int) $project->base_budget),
                'approved_addon_total' => (int) $project->approved_addon_total,
                'total_budget_formatted' => Project::formatRupiah($project->total_budget),
                'revisions' => "{$project->used_revisions}/{$project->max_revisions}",
                'deadline' => $project->deadline?->toDateString(),
                'risk_score' => (int) $project->risk_score,
                'risk_level' => $project->risk_level->value,
                'red_flags_count' => count($project->red_flags ?? []),
                'baseline_items_count' => (int) $project->baseline_scope_items_count,
                'addon_items_count' => (int) $project->addon_scope_items_count,
                'pending_approvals' => (int) $project->pending_actions_count,
            ])->values()->all(),
        ];
    }
}
