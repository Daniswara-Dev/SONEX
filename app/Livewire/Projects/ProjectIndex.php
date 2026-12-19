<?php

namespace App\Livewire\Projects;

use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use App\Models\Project;
use App\Services\Projects\ProjectDeletionService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Proyek & Brief')]
class ProjectIndex extends Component
{
    public string $search = '';

    public string $status = '';

    public string $riskLevel = '';

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->riskLevel = '';
    }

    public function deleteProject(int $projectId, ProjectDeletionService $deletionService): void
    {
        $project = Project::query()->whereKey($projectId)->firstOrFail();

        $deletionService->deleteForUser($project, Auth::user());

        session()->flash('status', 'Proyek dan brief berhasil dihapus.');
    }

    public function render(): View
    {
        $projects = Auth::user()
            ->projects()
            ->withCount(['baselineScopeItems', 'addonScopeItems'])
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $term = '%'.trim($this->search).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('title', 'like', $term)
                        ->orWhere('client_name', 'like', $term);
                });
            })
            ->when(ProjectStatus::tryFrom($this->status), fn (Builder $query, ProjectStatus $status) => $query->where('status', $status))
            ->when(RiskLevel::tryFrom($this->riskLevel), fn (Builder $query, RiskLevel $risk) => $query->where('risk_level', $risk))
            ->latest()
            ->get();

        return view('livewire.projects.project-index', [
            'projects' => $projects,
            'statuses' => ProjectStatus::cases(),
            'riskLevels' => RiskLevel::cases(),
        ]);
    }
}
