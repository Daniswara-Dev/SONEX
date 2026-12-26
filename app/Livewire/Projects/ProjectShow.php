<?php

namespace App\Livewire\Projects;

use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use App\Enums\ScopeItemStatus;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\ScopeItem;
use App\Services\Projects\ProjectDeletionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Detail Proyek')]
class ProjectShow extends Component
{
    public Project $project;

    public string $title = '';

    public string $clientName = '';

    public string $clientEmail = '';

    public int $baseBudget = 0;

    public int $maxRevisions = 2;

    public int $riskScore = 0;

    public string $status = 'active';

    public ?string $deadline = null;

    public ?string $auditSummary = null;

    public array $scopeForm = [
        'id' => null,
        'title' => '',
        'description' => '',
    ];

    public function mount(Project $project): void
    {
        abort_unless($project->user_id === Auth::id(), 403);

        $project->ensureChatRoomToken();
        $this->project = $project;
        $this->syncFields();
    }

    public function saveProject(): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'clientName' => ['required', 'string', 'max:150'],
            'clientEmail' => ['required', 'email', 'max:180'],
            'baseBudget' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'maxRevisions' => ['required', 'integer', 'between:0,99'],
            'riskScore' => ['required', 'integer', 'between:0,100'],
            'status' => ['required', 'in:'.implode(',', array_column(ProjectStatus::cases(), 'value'))],
            'deadline' => ['nullable', 'date'],
            'auditSummary' => ['nullable', 'string', 'max:2000'],
        ]);

        $usedRevisions = min($this->project->used_revisions, $validated['maxRevisions']);

        $this->project->update([
            'title' => $validated['title'],
            'client_name' => $validated['clientName'],
            'client_email' => $validated['clientEmail'],
            'base_budget' => $validated['baseBudget'],
            'max_revisions' => $validated['maxRevisions'],
            'used_revisions' => $usedRevisions,
            'risk_score' => $validated['riskScore'],
            'risk_level' => RiskLevel::fromScore($validated['riskScore']),
            'status' => $validated['status'],
            'deadline' => $validated['deadline'] ?: null,
            'audit_summary' => $validated['auditSummary'] ?: null,
        ]);

        $this->project->chatMessages()
            ->where('sender_role', ChatMessage::SENDER_CLIENT)
            ->update(['sender_name' => $validated['clientName']]);

        $this->project->refresh();
        $this->syncFields();
        session()->flash('status', 'Data proyek berhasil diperbarui.');
    }

    public function adjustRevisions(int $delta): void
    {
        $max = (int) $this->project->max_revisions;
        $used = max(0, min($max, (int) $this->project->used_revisions + $delta));

        $this->project->update(['used_revisions' => $used]);
        $this->project->refresh();
    }

    public function startCreateScopeItem(): void
    {
        $this->resetValidation('scopeForm.*');
        $this->scopeForm = ['id' => null, 'title' => '', 'description' => ''];
    }

    public function startEditScopeItem(int $id): void
    {
        $item = $this->findBaselineItem($id);

        $this->scopeForm = [
            'id' => $item->id,
            'title' => $item->title,
            'description' => (string) ($item->description ?? ''),
        ];
    }

    public function cancelScopeEdit(): void
    {
        $this->resetValidation();
        $this->scopeForm = ['id' => null, 'title' => '', 'description' => ''];
    }

    public function saveScopeItem(): void
    {
        $validated = $this->validate([
            'scopeForm.id' => ['nullable', 'integer'],
            'scopeForm.title' => ['required', 'string', 'max:200'],
            'scopeForm.description' => ['nullable', 'string', 'max:1000'],
        ])['scopeForm'];

        $data = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?: null,
        ];

        if (! empty($validated['id'])) {
            $this->findBaselineItem((int) $validated['id'])->update($data);
            $message = 'Scope item baseline berhasil diperbarui.';
        } else {
            $this->project->scopeItems()->create($data + [
                'is_addon' => false,
                'addon_fee' => 0,
                'status' => ScopeItemStatus::BASELINE,
            ]);
            $message = 'Scope item baseline berhasil ditambahkan.';
        }

        $this->scopeForm = ['id' => null, 'title' => '', 'description' => ''];
        $this->resetValidation('scopeDelete');
        session()->flash('status', $message);
    }

    public function deleteScopeItem(int $id): void
    {
        if ($this->project->baselineScopeItems()->count() <= 1) {
            $this->addError('scopeDelete', 'Minimal satu scope item baseline harus dipertahankan agar Scope Creep Radar punya pembanding.');

            return;
        }

        $this->findBaselineItem($id)->delete();

        if ((int) ($this->scopeForm['id'] ?? 0) === $id) {
            $this->scopeForm = ['id' => null, 'title' => '', 'description' => ''];
        }

        session()->flash('status', 'Scope item baseline dihapus.');
    }

    public function toggleScopeItemStatus(int $id): void
    {
        /** @var ScopeItem $item */
        $item = $this->project->scopeItems()->findOrFail($id);

        $next = $item->status === ScopeItemStatus::COMPLETED
            ? ($item->is_addon ? ScopeItemStatus::APPROVED_ADDON : ScopeItemStatus::BASELINE)
            : ScopeItemStatus::COMPLETED;

        $item->update(['status' => $next]);
        $this->project->refresh();
    }

    public function deleteProject(ProjectDeletionService $deletionService): void
    {
        $deletionService->deleteForUser($this->project, Auth::user());

        session()->flash('status', 'Proyek dan brief berhasil dihapus.');

        $this->redirectRoute('projects.index', navigate: false);
    }

    public function render(): View
    {
        $project = $this->project->fresh(['baselineScopeItems', 'addonScopeItems']);

        return view('livewire.projects.project-show', [
            'project' => $project,
            'statuses' => ProjectStatus::cases(),
        ]);
    }

    private function findBaselineItem(int $id): ScopeItem
    {
        /** @var ScopeItem $item */
        $item = $this->project->scopeItems()
            ->where('is_addon', false)
            ->findOrFail($id);

        return $item;
    }

    private function syncFields(): void
    {
        $this->title = $this->project->title;
        $this->clientName = $this->project->client_name;
        $this->clientEmail = $this->project->client_email;
        $this->baseBudget = (int) $this->project->base_budget;
        $this->maxRevisions = (int) $this->project->max_revisions;
        $this->riskScore = (int) $this->project->risk_score;
        $this->status = $this->project->status->value;
        $this->deadline = $this->project->deadline?->toDateString();
        $this->auditSummary = $this->project->audit_summary;
    }
}
