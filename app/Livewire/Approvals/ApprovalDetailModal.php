<?php

namespace App\Livewire\Approvals;

use App\Enums\ActionStatus;
use App\Enums\EmailTone;
use App\Models\AgentAction;
use App\Services\Execution\ActionExecutionService;
use App\Services\Execution\ApprovalPayload;
use App\Services\Execution\EmailDraftRegenerator;
use App\Services\Execution\Exceptions\ApprovalExecutionException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class ApprovalDetailModal extends Component
{
    #[Locked]
    public int $actionId;

    public string $tone = EmailTone::PROFESSIONAL->value;

    public string $emailSubject = '';

    public string $emailBody = '';

    /** @var int|string */
    public $finalAddonFee = 0;

    public string $rejectionReason = '';

    public bool $showRejectForm = false;

    public string $regenerationInstruction = '';

    public ?string $statusMessage = null;

    public int $previewVersion = 0;

    public function mount(int $actionId): void
    {
        $this->actionId = $actionId;

        $action = $this->action;

        abort_unless(
            (int) $action->project->user_id === (int) Auth::id(),
            403,
            'Anda tidak berhak membuka aksi agen ini.'
        );

        $payload = ApprovalPayload::fromAction($action);

        $this->tone = $payload->tone->value;
        $this->emailSubject = $payload->subject;
        $this->emailBody = $payload->body;
        $this->finalAddonFee = $payload->finalFee;
        $this->rejectionReason = (string) ($action->rejection_reason ?? '');
    }

    #[Computed]
    public function action(): AgentAction
    {
        return AgentAction::query()
            ->with(['project.user', 'approver'])
            ->findOrFail($this->actionId);
    }

    #[Computed]
    public function payload(): ApprovalPayload
    {
        return ApprovalPayload::fromAction($this->action);
    }

    #[Computed]
    public function itemsSubtotal(): int
    {
        return (int) array_sum(array_column($this->payload->items, 'subtotal'));
    }

    #[Computed]
    public function adjustment(): int
    {
        return max(0, (int) $this->finalAddonFee) - $this->itemsSubtotal;
    }

    #[Computed]
    public function hasValidPreviewFee(): bool
    {
        return is_numeric($this->finalAddonFee) && (int) $this->finalAddonFee >= 1;
    }

    #[Computed]
    public function previewUrl(): string
    {
        return route('approvals.preview-pdf', [
            'action' => $this->actionId,
            'fee' => max(1, (int) $this->finalAddonFee),
            'tone' => $this->tone,
            'v' => $this->previewVersion,
        ]);
    }

    #[Computed]
    public function isEditable(): bool
    {
        return in_array($this->action->status, [ActionStatus::PENDING_APPROVAL, ActionStatus::APPROVED, ActionStatus::FAILED], true);
    }

    public function updatedTone(string $value): void
    {
        if (EmailTone::tryFrom($value) === null) {
            $this->tone = EmailTone::PROFESSIONAL->value;

            return;
        }

        $payload = ApprovalPayload::fromAction($this->action, ['selected_tone' => $value]);

        $this->emailSubject = $payload->subject;
        $this->emailBody = $payload->body;
        $this->statusMessage = null;
        $this->previewVersion++;
    }

    public function updatedFinalAddonFee(mixed $value): void
    {
        if (is_numeric($value) && (int) $value >= 1) {
            $this->finalAddonFee = min(1000000000, (int) $value);
        }
        $this->previewVersion++;
    }

    public function refreshPreview(): void
    {
        $this->previewVersion++;
    }

    public function toggleRejectForm(): void
    {
        $this->showRejectForm = ! $this->showRejectForm;
        $this->resetErrorBag('rejectionReason');
    }

    public function approve(ActionExecutionService $execution): void
    {
        $this->execute($execution, false);
    }

    public function retry(ActionExecutionService $execution): void
    {
        $this->execute($execution, true);
    }

    public function reject(ActionExecutionService $execution): void
    {
        $this->validate([
            'rejectionReason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $execution->reject(
                $this->action,
                Auth::user(),
                $this->rejectionReason !== '' ? $this->rejectionReason : null
            );
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ApprovalExecutionException $exception) {
            $this->addError('execution', $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('execution', 'Aksi gagal ditolak. Silakan coba lagi.');

            return;
        }

        session()->flash('status', 'Aksi agen berhasil ditolak. Tidak ada invoice atau email yang dikirim.');
        $this->dispatch('approval-completed');
    }

    public function regenerate(EmailDraftRegenerator $regenerator): void
    {
        $this->validate([
            'tone' => ['required', Rule::enum(EmailTone::class)],
            'regenerationInstruction' => ['nullable', 'string', 'max:500'],
        ]);

        $throttleKey = 'email-regenerate:'.Auth::id();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $this->addError('regeneration', 'Terlalu banyak regenerasi draf AI dalam satu menit. Tunggu sebentar lalu coba lagi.');

            return;
        }

        RateLimiter::hit($throttleKey);

        try {
            $draft = $regenerator->regenerate(
                $this->action,
                EmailTone::from($this->tone),
                trim($this->regenerationInstruction),
                max(0, (int) $this->finalAddonFee),
                fn (string $status) => $this->streamAiStatus($status),
            );
        } catch (ApprovalExecutionException $exception) {
            $this->addError('regeneration', $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('regeneration', 'Gagal meminta regenerasi email ke layanan AI.');

            return;
        }

        $this->emailSubject = $draft['subject'];
        $this->emailBody = $draft['body'];
        $this->regenerationInstruction = '';
        $this->statusMessage = 'Draf email berhasil diperbarui oleh AI.';
        $this->resetErrorBag('regeneration');
    }

    public function close(): void
    {
        $this->dispatch('approval-modal-closed');
    }

    private function streamAiStatus(string $status): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $this->stream(
            to: 'aiStatus',
            content: e($status),
            replace: true,
        );
    }

    public function render(): View
    {
        $itemsSubtotal = $this->itemsSubtotal;

        return view('livewire.approvals.approval-detail-modal', [
            'action' => $this->action,
            'payload' => $this->payload,
            'tones' => EmailTone::cases(),
            'itemsSubtotal' => $itemsSubtotal,
            'adjustment' => max(0, (int) $this->finalAddonFee) - $itemsSubtotal,
            'previewUrl' => $this->previewUrl,
            'hasValidPreviewFee' => $this->hasValidPreviewFee,
            'isEditable' => $this->isEditable,
        ]);
    }

    private function execute(ActionExecutionService $execution, bool $isRetry): void
    {
        $this->validate([
            'tone' => ['required', Rule::enum(EmailTone::class)],
            'emailSubject' => ['required', 'string', 'max:180'],
            'emailBody' => ['required', 'string', 'max:10000'],
            'finalAddonFee' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ]);

        $action = $this->action;

        if (! $action->status->canBeExecuted()) {
            $this->addError('execution', 'Aksi tidak dapat dieksekusi karena statusnya '.$action->status->label().'.');

            return;
        }

        try {
            $execution->approveAndExecute(
                $action,
                Auth::user(),
                [
                    'selected_tone' => $this->tone,
                    'email_subject' => $this->emailSubject,
                    'email_body' => $this->emailBody,
                    'final_addon_fee' => (int) $this->finalAddonFee,
                ]
            );
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ApprovalExecutionException $exception) {
            $this->addError('execution', $exception->getMessage());
            $this->refreshPreview();

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('execution', 'Eksekusi gagal. Periksa konfigurasi SMTP/PDF lalu coba lagi.');
            $this->refreshPreview();

            return;
        }

        session()->flash(
            'status',
            $isRetry
                ? 'Retry berhasil. Invoice tersimpan dan email negosiasi sudah dikirim ke klien.'
                : 'Approved & Execute berhasil. Invoice tersimpan dan email negosiasi sudah dikirim ke klien.'
        );

        $this->dispatch('approval-completed');
    }
}
