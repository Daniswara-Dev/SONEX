<?php

namespace App\Services\Agent\Tools;

use App\Mail\ClientNegotiationMail;
use App\Models\AgentAction;
use App\Services\Execution\ApprovalPayload;
use App\Services\Execution\Exceptions\ApprovalExecutionException;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Privileged tool: hanya boleh dipanggil ActionExecutionService setelah
 * status agent_actions berubah menjadi APPROVED.
 *
 * JANGAN daftarkan tool ini ke ToolRegistry / functionDeclarations Gemini.
 */
class SendClientEmailTool
{
    public function send(AgentAction $action, ApprovalPayload $payload, string $invoicePath): void
    {
        $action->loadMissing('project.user');

        $project = $action->project;

        if (! filter_var($project->client_email, FILTER_VALIDATE_EMAIL)) {
            throw ApprovalExecutionException::invalid(
                'Email klien tidak valid: '.$project->client_email
            );
        }

        try {
            Mail::to($project->client_email)->send(new ClientNegotiationMail(
                recipient: $project->client_email,
                subjectLine: $payload->subject,
                bodyText: $payload->body,
                invoicePath: $invoicePath,
                invoiceNumber: $payload->invoiceNumber,
                clientName: $project->client_name,
                projectTitle: $project->title,
                freelancerName: $project->user->name,
                freelancerEmail: $project->user->email,
                items: $payload->items,
                finalFee: $payload->finalFee,
                notes: $payload->notes,
            ));
        } catch (Throwable $exception) {
            throw ApprovalExecutionException::executionFailed($exception);
        }
    }
}
