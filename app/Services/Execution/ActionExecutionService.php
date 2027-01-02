<?php

namespace App\Services\Execution;

use App\Enums\ActionStatus;
use App\Enums\ScopeItemStatus;
use App\Models\AgentAction;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\ScopeItem;
use App\Models\User;
use App\Services\Agent\PiiMasker;
use App\Services\Agent\Tools\GenerateInvoicePdfTool;
use App\Services\Agent\Tools\SendClientEmailTool;
use App\Services\Execution\Exceptions\ApprovalExecutionException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * State machine HITL untuk eksekusi aksi agen yang berdampak eksternal.
 *
 * PENDING_APPROVAL -> APPROVED -> (PDF + Email + mutasi proyek) -> EXECUTED
 *                                                        \-> FAILED -> retry
 * PENDING_APPROVAL / FAILED -> REJECTED (tanpa aksi eksternal)
 */
class ActionExecutionService
{
    public function __construct(
        private readonly GenerateInvoicePdfTool $invoiceTool,
        private readonly SendClientEmailTool $emailTool,
        private readonly ExecutionTrace $trace,
    ) {}

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function previewInvoicePdf(AgentAction $action, array $overrides = []): Response
    {
        return $this->invoiceTool->preview(
            $action,
            ApprovalPayload::fromAction($action, $overrides)
        );
    }

    public function downloadInvoice(AgentAction $action): StreamedResponse
    {
        return $this->invoiceTool->download($action);
    }

    /**
     * @param  array<string, mixed>  $userEdits
     */
    public function approveAndExecute(AgentAction $action, User $approver, array $userEdits = []): AgentAction
    {
        $this->assertOwnership($action, $approver);

        $startedAt = microtime(true);

        [$action, $payload] = DB::transaction(function () use ($action, $approver, $userEdits): array {
            /** @var AgentAction $locked */
            $locked = AgentAction::query()
                ->whereKey($action->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->loadMissing('project.user');

            if (! $locked->status->canBeExecuted()) {
                throw ApprovalExecutionException::notExecutable($locked->status);
            }

            $this->assertValidExplicitFeeEdit($userEdits);

            $payload = ApprovalPayload::fromAction($locked, $userEdits);

            $this->assertValidResolvedFee($payload);

            $locked->forceFill([
                'status' => ActionStatus::APPROVED,
                'approved_by' => $approver->getKey(),
                'approved_at' => $locked->approved_at ?? now(),
                'selected_tone' => $payload->tone,
                'final_addon_fee' => $payload->finalFee,
                'invoice_number' => $locked->invoice_number ?: $payload->invoiceNumber,
                'rejected_at' => null,
                'rejection_reason' => null,
                'execution_error' => null,
                'tool_payload' => $payload->applyToPayload(
                    is_array($locked->tool_payload) ? $locked->tool_payload : []
                ),
            ])->save();

            $this->trace->log($locked, 'hitl_approved', 'completed', null, [
                'approver_id' => $approver->getKey(),
                'approver_name' => $approver->name,
                'selected_tone' => $payload->tone->value,
                'final_addon_fee' => $payload->finalFee,
            ]);

            return [$locked->fresh(['project.user']), $payload];
        });

        try {
            $pdfStartedAt = microtime(true);
            $pdfPath = $this->invoiceTool->generate($action, $payload);

            // Simpan path lebih awal agar retry setelah kegagalan SMTP tidak
            // perlu kehilangan jejak PDF yang sudah berhasil dibuat.
            $action->forceFill(['invoice_pdf_path' => $pdfPath])->save();

            $this->trace->log(
                $action,
                'invoice_pdf_generated',
                'completed',
                'generate_invoice_pdf',
                [
                    'invoice_number' => $action->invoice_number,
                    'path' => $pdfPath,
                ],
                (int) ((microtime(true) - $pdfStartedAt) * 1000)
            );

            $contentHash = $this->emailContentHash($action, $payload, $pdfPath);

            if ($this->trace->hasCompletedStep($action, 'client_email_sent', $contentHash)) {
                $this->trace->log($action, 'client_email_skipped', 'completed', 'send_client_email', [
                    'reason' => 'Retry idempotent: email dengan konten yang sama sudah pernah terkirim.',
                    'content_hash' => $contentHash,
                ]);
            } else {
                $mailStartedAt = microtime(true);

                $this->emailTool->send($action, $payload, $pdfPath);

                $this->trace->log(
                    $action,
                    'client_email_sent',
                    'completed',
                    'send_client_email',
                    [
                        'recipient' => $action->project->client_email,
                        'subject' => $payload->subject,
                        'invoice_number' => $action->invoice_number,
                        'content_hash' => $contentHash,
                    ],
                    (int) ((microtime(true) - $mailStartedAt) * 1000)
                );
            }

            return DB::transaction(function () use ($action, $approver, $pdfPath, $payload, $startedAt): AgentAction {
                /** @var AgentAction $locked */
                $locked = AgentAction::query()
                    ->whereKey($action->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== ActionStatus::APPROVED) {
                    throw ApprovalExecutionException::notExecutable($locked->status);
                }

                /** @var Project $project */
                $project = Project::query()
                    ->whereKey($locked->project_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $alreadyApplied = ScopeItem::query()
                    ->where('agent_action_id', $locked->getKey())
                    ->exists();

                if (! $alreadyApplied) {
                    $scopeItem = ScopeItem::query()->create([
                        'project_id' => $locked->project_id,
                        'agent_action_id' => $locked->getKey(),
                        'title' => $payload->scopeTitle,
                        'description' => $payload->scopeDescription,
                        'is_addon' => true,
                        'estimated_hours' => $payload->totalHours > 0 ? $payload->totalHours : null,
                        'addon_fee' => $payload->finalFee,
                        'status' => ScopeItemStatus::APPROVED_ADDON,
                    ]);

                    $project->increment('approved_addon_total', $payload->finalFee);
                    $project->refresh();

                    $this->trace->log($locked, 'scope_item_added', 'completed', null, [
                        'scope_item_id' => $scopeItem->getKey(),
                        'addon_fee' => $payload->finalFee,
                        'project_approved_addon_total' => (int) $project->approved_addon_total,
                    ]);
                }

                $locked->forceFill([
                    'status' => ActionStatus::EXECUTED,
                    'invoice_pdf_path' => $pdfPath,
                    'executed_at' => now(),
                    'execution_error' => null,
                ])->save();

                $invoiceCardPosted = ChatMessage::query()
                    ->where('project_id', $locked->project_id)
                    ->where('agent_action_id', $locked->getKey())
                    ->where('sender_role', ChatMessage::SENDER_SYSTEM_INVOICE)
                    ->exists();

                if (! $invoiceCardPosted) {
                    ChatMessage::query()->create([
                        'project_id' => $locked->project_id,
                        'sender_role' => ChatMessage::SENDER_SYSTEM_INVOICE,
                        'sender_name' => $approver->name,
                        'ciphertext' => 'SYSTEM_INVOICE',
                        'iv' => 'SYSTEM_INVOICE',
                        'agent_action_id' => $locked->getKey(),
                        'read_by_freelancer_at' => now(),
                        'created_at' => now(),
                    ]);
                }

                $this->trace->log($locked, 'execution_completed', 'completed', null, [
                    'invoice_pdf_path' => $pdfPath,
                    'final_addon_fee' => $payload->finalFee,
                    'duration_ms' => (int) ((microtime(true) - $startedAt) * 1000),
                ]);

                return $locked->fresh(['project.user']);
            });
        } catch (Throwable $exception) {
            $this->markFailed($action, $exception);

            if ($exception instanceof ApprovalExecutionException) {
                throw $exception;
            }

            throw ApprovalExecutionException::executionFailed($exception);
        }
    }

    public function reject(AgentAction $action, User $user, ?string $reason = null): AgentAction
    {
        $this->assertOwnership($action, $user);

        return DB::transaction(function () use ($action, $user, $reason): AgentAction {
            /** @var AgentAction $locked */
            $locked = AgentAction::query()
                ->whereKey($action->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->loadMissing('project.user');

            if (! in_array($locked->status, [ActionStatus::PENDING_APPROVAL, ActionStatus::APPROVED, ActionStatus::FAILED], true)) {
                throw ApprovalExecutionException::notRejectable($locked->status);
            }

            $reason = $reason !== null ? trim($reason) : null;

            $locked->forceFill([
                'status' => ActionStatus::REJECTED,
                'rejected_at' => now(),
                'rejection_reason' => ($reason !== null && $reason !== '') ? $reason : 'Ditolak oleh '.$user->name.'.',
                'execution_error' => null,
            ])->save();

            $this->trace->log($locked, 'hitl_rejected', 'completed', null, [
                'rejected_by' => $user->getKey(),
                'reason' => $locked->rejection_reason,
            ]);

            return $locked->fresh(['project.user']);
        });
    }

    private function assertOwnership(AgentAction $action, User $user): void
    {
        $action->loadMissing('project');

        if ((int) $action->project?->user_id !== (int) $user->getKey()) {
            throw new AuthorizationException('Anda tidak berhak mengakses aksi agen ini.');
        }
    }

    /**
     * Guardrail Manual Pricing: tolak nilai eksplisit null, kosong, non-integer, negatif, atau Rp0
     * pada setiap jalur eksekusi (termasuk pemanggilan service langsung di luar Livewire).
     *
     * @param  array<string, mixed>  $userEdits
     */
    private function assertValidExplicitFeeEdit(array $userEdits): void
    {
        if (! array_key_exists('final_addon_fee', $userEdits)) {
            return;
        }

        $raw = $userEdits['final_addon_fee'];

        if ($raw === null || is_bool($raw) || is_array($raw) || is_object($raw)) {
            throw ApprovalExecutionException::invalid(
                'Nominal fixed-price add-on wajib diisi dengan angka valid lebih dari Rp0.'
            );
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '' || preg_match('/^-?\d+$/', $trimmed) !== 1) {
                throw ApprovalExecutionException::invalid(
                    'Nominal fixed-price add-on tidak valid. Masukkan bilangan bulat Rupiah lebih dari Rp0.'
                );
            }
            $value = (int) $trimmed;
        } elseif (is_int($raw)) {
            $value = $raw;
        } else {
            throw ApprovalExecutionException::invalid(
                'Nominal fixed-price add-on harus berupa bilangan bulat Rupiah.'
            );
        }

        if ($value < 1 || $value > 1_000_000_000) {
            throw ApprovalExecutionException::invalid(
                'Nominal fixed-price add-on harus berada antara Rp1 hingga Rp1.000.000.000.'
            );
        }
    }

    private function assertValidResolvedFee(ApprovalPayload $payload): void
    {
        if ($payload->finalFee < 1 || $payload->finalFee > 1_000_000_000) {
            if ($payload->requiresManualPricing) {
                throw ApprovalExecutionException::invalid(
                    'Nominal fixed-price add-on wajib diisi lebih dari Rp0 sebelum persetujuan dan penerbitan invoice.'
                );
            }

            throw ApprovalExecutionException::invalid(
                'Nominal biaya add-on final harus lebih dari Rp0 sebelum persetujuan dapat dieksekusi.'
            );
        }
    }

    private function emailContentHash(AgentAction $action, ApprovalPayload $payload, string $pdfPath): string
    {
        return hash('sha256', implode('|', [
            (string) $action->project->client_email,
            $payload->subject,
            $payload->body,
            $payload->invoiceNumber,
            $pdfPath,
        ]));
    }

    private function markFailed(AgentAction $action, Throwable $exception): void
    {
        try {
            $current = AgentAction::query()->whereKey($action->getKey())->first();

            if (! $current || in_array($current->status, [ActionStatus::EXECUTED, ActionStatus::REJECTED], true)) {
                return;
            }

            $message = Str::limit($exception->getMessage(), 1000, '');

            $current->forceFill([
                'status' => ActionStatus::FAILED,
                'execution_error' => $message !== '' ? $message : 'Eksekusi gagal tanpa pesan error.',
            ])->save();

            $safeTraceError = (new PiiMasker)->mask($message);

            $this->trace->log($current, 'execution_failed', 'failed', null, [
                'exception' => $exception::class,
                'error' => $safeTraceError,
            ]);
        } catch (Throwable $traceException) {
            report($traceException);
        }
    }
}
