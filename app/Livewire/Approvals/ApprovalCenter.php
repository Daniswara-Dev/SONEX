<?php

namespace App\Livewire\Approvals;

use App\Enums\ActionStatus;
use App\Models\AgentAction;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Approval Center')]
class ApprovalCenter extends Component
{
    use WithPagination;

    public string $tab = 'pending';

    public string $historyStatus = '';

    public string $historySearch = '';

    public string $historyFrom = '';

    public string $historyTo = '';

    public ?int $selectedActionId = null;

    public function mount(): void
    {
        $openId = request()->integer('open');

        if ($openId > 0) {
            $action = AgentAction::query()
                ->whereKey($openId)
                ->whereHas('project', fn ($query) => $query->where('user_id', Auth::id()))
                ->first();

            if ($action !== null) {
                if ($action->status !== ActionStatus::PENDING_APPROVAL) {
                    $this->tab = 'history';
                }
                $this->selectedActionId = $action->id;
            }
        }
    }

    public function showPending(): void
    {
        $this->tab = 'pending';
        $this->resetPage();
    }

    public function showHistory(): void
    {
        $this->tab = 'history';
        $this->resetPage();
    }

    public function openAction(int $actionId): void
    {
        $exists = AgentAction::query()
            ->whereKey($actionId)
            ->whereHas('project', fn ($query) => $query->where('user_id', Auth::id()))
            ->exists();

        abort_unless($exists, 404);

        $this->selectedActionId = $actionId;
    }

    #[On('approval-completed')]
    #[On('approval-modal-closed')]
    public function closeModal(): void
    {
        $this->selectedActionId = null;
    }

    public function updatedHistoryStatus(): void
    {
        $this->resetPage();
    }

    public function updatedHistorySearch(): void
    {
        $this->resetPage();
    }

    public function updatedHistoryFrom(): void
    {
        $this->resetPage();
    }

    public function updatedHistoryTo(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $user = Auth::user();

        $base = AgentAction::query()
            ->whereHas('project', fn ($query) => $query->where('user_id', $user->id))
            ->with(['project', 'approver']);

        $counts = [
            'pending' => (clone $base)->where('status', ActionStatus::PENDING_APPROVAL->value)->count(),
            'executed' => (clone $base)->where('status', ActionStatus::EXECUTED->value)->count(),
            'rejected' => (clone $base)->where('status', ActionStatus::REJECTED->value)->count(),
            'failed' => (clone $base)->where('status', ActionStatus::FAILED->value)->count(),
        ];

        if ($this->tab === 'history') {
            $statuses = $this->historyStatus !== ''
                ? [ActionStatus::tryFrom($this->historyStatus)]
                : [ActionStatus::EXECUTED, ActionStatus::APPROVED, ActionStatus::REJECTED, ActionStatus::FAILED];

            $statuses = array_values(array_filter($statuses, fn (?ActionStatus $status) => $status !== null));

            $actions = (clone $base)
                ->whereIn('status', array_map(fn (ActionStatus $status) => $status->value, $statuses))
                ->when(trim($this->historySearch) !== '', function ($query) {
                    $term = '%'.addcslashes(trim($this->historySearch), '\\%_').'%';

                    $query->where(function ($outer) use ($term) {
                        $outer->where('agent_actions.invoice_number', 'like', $term)
                            ->orWhereHas('project', function ($project) use ($term) {
                                $project->where(function ($inner) use ($term) {
                                    $inner->where('title', 'like', $term)
                                        ->orWhere('client_name', 'like', $term)
                                        ->orWhere('client_email', 'like', $term);
                                });
                            });
                    });
                })
                ->when($this->isValidHistoryDate($this->historyFrom), fn ($query) => $query->where('agent_actions.created_at', '>=', $this->historyFrom.' 00:00:00'))
                ->when($this->isValidHistoryDate($this->historyTo), fn ($query) => $query->where('agent_actions.created_at', '<=', $this->historyTo.' 23:59:59'))
                ->latest()
                ->paginate(10);
        } else {
            $actions = (clone $base)
                ->where('status', ActionStatus::PENDING_APPROVAL->value)
                ->latest()
                ->paginate(10);
        }

        return view('livewire.approvals.approval-center', [
            'actions' => $actions,
            'counts' => $counts,
        ]);
    }

    private function isValidHistoryDate(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year);
    }
}
