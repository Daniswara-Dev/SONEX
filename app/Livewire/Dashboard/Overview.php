<?php

namespace App\Livewire\Dashboard;

use App\Enums\ActionStatus;
use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use App\Enums\ScopeItemStatus;
use App\Models\ChatMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Overview extends Component
{
    public string $filter = 'all';

    public function setFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'active', 'high_risk', 'closed'], true)) {
            $this->filter = $filter;
        }
    }

    public function render(): View
    {
        $user = Auth::user();
        $activeFilter = in_array($this->filter, ['all', 'active', 'high_risk', 'closed'], true)
            ? $this->filter
            : 'all';

        $statusPriority = [
            ProjectStatus::ACTIVE->value => 0,
            ProjectStatus::DRAFT->value => 1,
            ProjectStatus::COMPLETED->value => 2,
            ProjectStatus::ARCHIVED->value => 3,
        ];

        $projects = $user->projects()
            ->withCount([
                'scopeItems',
                'scopeItems as completed_scope_items_count' => fn ($q) => $q->where('status', ScopeItemStatus::COMPLETED->value),
                'baselineScopeItems',
                'addonScopeItems',
                'pendingActions',
                'chatMessages as unread_client_messages_count' => fn ($q) => $q
                    ->where('sender_role', ChatMessage::SENDER_CLIENT)
                    ->whereNull('read_by_freelancer_at'),
                'activeClientDevices',
            ])
            ->get()
            ->sort(function ($a, $b) use ($statusPriority): int {
                $rankA = $statusPriority[$a->status?->value ?? ProjectStatus::ARCHIVED->value] ?? 9;
                $rankB = $statusPriority[$b->status?->value ?? ProjectStatus::ARCHIVED->value] ?? 9;

                if ($rankA !== $rankB) {
                    return $rankA <=> $rankB;
                }

                $deadlineA = $a->deadline?->timestamp ?? PHP_INT_MAX;
                $deadlineB = $b->deadline?->timestamp ?? PHP_INT_MAX;

                if ($deadlineA !== $deadlineB) {
                    return $deadlineA <=> $deadlineB;
                }

                $updatedDiff = ($b->updated_at?->timestamp ?? 0) <=> ($a->updated_at?->timestamp ?? 0);

                return $updatedDiff !== 0 ? $updatedDiff : ($b->id <=> $a->id);
            })
            ->values();

        $todayStart = now()->startOfDay();
        $activeProjectsCount = $projects->where('status', ProjectStatus::ACTIVE)->count();
        $highRiskProjectsCount = $projects->where('risk_level', RiskLevel::HIGH_RISK)->count();
        $overdueProjectsCount = $projects
            ->filter(fn ($project) => $project->status === ProjectStatus::ACTIVE
                && $project->deadline !== null
                && $project->deadline->startOfDay()->lt($todayStart))
            ->count();
        $closedCount = $projects
            ->filter(fn ($project) => in_array($project->status, [ProjectStatus::COMPLETED, ProjectStatus::ARCHIVED], true))
            ->count();

        $totalContractValue = (int) $projects->sum(fn ($project) => $project->total_budget);
        $baseBudgetTotal = (int) $projects->sum('base_budget');
        $protectedRevenue = (int) $projects->sum('approved_addon_total');
        $protectedSharePercent = $totalContractValue > 0
            ? (int) round(($protectedRevenue / $totalContractValue) * 100)
            : 0;
        $baseSharePercent = $totalContractValue > 0
            ? max(0, 100 - $protectedSharePercent)
            : 0;

        $filteredProjects = match ($activeFilter) {
            'active' => $projects->where('status', ProjectStatus::ACTIVE)->values(),
            'high_risk' => $projects->where('risk_level', RiskLevel::HIGH_RISK)->values(),
            'closed' => $projects
                ->filter(fn ($project) => in_array($project->status, [ProjectStatus::COMPLETED, ProjectStatus::ARCHIVED], true))
                ->values(),
            default => $projects,
        };

        $filteredTotalValue = (int) $filteredProjects->sum(fn ($project) => $project->total_budget);
        $filteredProtectedRevenue = (int) $filteredProjects->sum('approved_addon_total');
        $filterCounts = [
            'all' => $projects->count(),
            'active' => $activeProjectsCount,
            'high_risk' => $highRiskProjectsCount,
            'closed' => $closedCount,
        ];

        $pendingActions = $user->agentActions()
            ->with('project:id,title,client_name')
            ->where('agent_actions.status', ActionStatus::PENDING_APPROVAL->value)
            ->latest('agent_actions.created_at')
            ->limit(4)
            ->get();

        $pendingApprovalsCount = $user->agentActions()
            ->where('agent_actions.status', ActionStatus::PENDING_APPROVAL->value)
            ->count();

        $executedAddonsCount = $user->agentActions()
            ->where('agent_actions.status', ActionStatus::EXECUTED->value)
            ->count();

        $unreadChatCount = (int) $projects->sum('unread_client_messages_count');
        $activeClientDevicesCount = (int) $projects->sum('active_client_devices_count');

        $upcomingDeadlines = $projects
            ->filter(fn ($project) => $project->deadline !== null && $project->status === ProjectStatus::ACTIVE)
            ->sortBy(fn ($project) => $project->deadline->timestamp)
            ->take(4)
            ->values();

        return view('livewire.dashboard.overview', [
            'user' => $user,
            'projects' => $projects,
            'filteredProjects' => $filteredProjects,
            'activeFilter' => $activeFilter,
            'filterCounts' => $filterCounts,
            'filteredTotalValue' => $filteredTotalValue,
            'filteredProtectedRevenue' => $filteredProtectedRevenue,
            'activeProjectsCount' => $activeProjectsCount,
            'highRiskProjectsCount' => $highRiskProjectsCount,
            'overdueProjectsCount' => $overdueProjectsCount,
            'totalContractValue' => $totalContractValue,
            'baseBudgetTotal' => $baseBudgetTotal,
            'protectedRevenue' => $protectedRevenue,
            'protectedSharePercent' => $protectedSharePercent,
            'baseSharePercent' => $baseSharePercent,
            'pendingApprovalsCount' => $pendingApprovalsCount,
            'executedAddonsCount' => $executedAddonsCount,
            'pendingActions' => $pendingActions,
            'upcomingDeadlines' => $upcomingDeadlines,
            'unreadChatCount' => $unreadChatCount,
            'activeClientDevicesCount' => $activeClientDevicesCount,
            'geminiConfigured' => filled(config('sonex.gemini.api_key')),
        ]);
    }
}
