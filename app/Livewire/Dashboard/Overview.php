<?php

namespace App\Livewire\Dashboard;

use App\Enums\ActionStatus;
use App\Enums\ProjectStatus;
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
            ->withCount(['baselineScopeItems', 'addonScopeItems', 'pendingActions'])
            ->latest()
            ->get();

        $activeProjectsCount = $projects->where('status', ProjectStatus::ACTIVE)->count();
        $totalContractValue = $projects->sum(fn ($project) => $project->total_budget);
        $protectedRevenue = $projects->sum('approved_addon_total');
        $pendingApprovalsCount = $user->agentActions()
            ->where('agent_actions.status', ActionStatus::PENDING_APPROVAL->value)
            ->count();

        return view('livewire.dashboard.overview', [
            'user' => $user,
            'projects' => $projects,
            'activeProjectsCount' => $activeProjectsCount,
            'totalContractValue' => $totalContractValue,
            'protectedRevenue' => $protectedRevenue,
            'pendingApprovalsCount' => $pendingApprovalsCount,
            'geminiConfigured' => filled(config('sonex.gemini.api_key')),
            'mailer' => config('mail.default'),
        ]);
    }
}
