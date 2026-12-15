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
    public function render(): View
    {
        $user = Auth::user();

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
            ->latest()
            ->get();

        $activeProjectsCount = $projects->where('status', ProjectStatus::ACTIVE)->count();
        $highRiskProjectsCount = $projects->where('risk_level', RiskLevel::HIGH_RISK)->count();
        $totalContractValue = (int) $projects->sum(fn ($project) => $project->total_budget);
        $protectedRevenue = (int) $projects->sum('approved_addon_total');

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
            'activeProjectsCount' => $activeProjectsCount,
            'highRiskProjectsCount' => $highRiskProjectsCount,
            'totalContractValue' => $totalContractValue,
            'protectedRevenue' => $protectedRevenue,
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
