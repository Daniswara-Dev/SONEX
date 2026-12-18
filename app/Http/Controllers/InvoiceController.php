<?php

namespace App\Http\Controllers;

use App\Enums\ActionStatus;
use App\Enums\EmailTone;
use App\Models\AgentAction;
use App\Models\Project;
use App\Services\Chat\ClientPortalAuthService;
use App\Services\Execution\ActionExecutionService;
use App\Services\Execution\ApprovalPayload;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly ActionExecutionService $execution,
    ) {}

    public function preview(Request $request, AgentAction $action): Response
    {
        $this->authorizeAction($action);

        $validated = $request->validate([
            'fee' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'tone' => ['nullable', Rule::enum(EmailTone::class)],
        ]);

        $overrides = [];

        if (array_key_exists('fee', $validated) && $validated['fee'] !== null) {
            $overrides['final_addon_fee'] = (int) $validated['fee'];
        }

        if (array_key_exists('tone', $validated) && $validated['tone'] !== null) {
            $overrides['selected_tone'] = $validated['tone'];
        }

        $resolvedPayload = ApprovalPayload::fromAction($action, $overrides);
        abort_if(
            $resolvedPayload->finalFee < 1,
            422,
            'Masukkan nominal fixed-price valid lebih dari Rp0 untuk melihat pratinjau invoice PDF.'
        );

        return $this->execution->previewInvoicePdf($action, $overrides);
    }

    public function download(AgentAction $action): StreamedResponse
    {
        $this->authorizeAction($action);

        return $this->execution->downloadInvoice($action);
    }

    public function downloadForClient(
        string $token,
        AgentAction $action,
        ClientPortalAuthService $portalAuth
    ): StreamedResponse {
        $project = Project::query()
            ->where('chat_room_token', $token)
            ->where('chat_enabled', true)
            ->firstOrFail();

        abort_if(
            (int) $action->project_id !== (int) $project->id
                || $action->status !== ActionStatus::EXECUTED
                || blank($action->invoice_pdf_path),
            404
        );

        abort_if(
            $portalAuth->resolveVerifiedDevice($project) === null,
            403,
            'Verifikasi perangkat klien diperlukan untuk mengunduh invoice resmi.'
        );

        return $this->execution->downloadInvoice($action);
    }

    private function authorizeAction(AgentAction $action): void
    {
        $action->loadMissing('project');

        abort_unless(
            (int) $action->project?->user_id === (int) Auth::id(),
            403,
            'Anda tidak berhak mengakses invoice aksi ini.'
        );
    }
}
