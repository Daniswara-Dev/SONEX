<?php

namespace App\Services\Agent\Tools;

use App\Enums\ActionStatus;
use App\Models\AgentAction;
use App\Services\Execution\ApprovalPayload;
use App\Services\Execution\Exceptions\ApprovalExecutionException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Privileged tool: hanya boleh dipanggil ActionExecutionService setelah
 * status agent_actions berubah menjadi APPROVED.
 *
 * JANGAN daftarkan tool ini ke ToolRegistry / functionDeclarations Gemini.
 */
class GenerateInvoicePdfTool
{
    public function generate(AgentAction $action, ApprovalPayload $payload): string
    {
        if ($action->status !== ActionStatus::APPROVED) {
            throw ApprovalExecutionException::notExecutable($action->status);
        }

        if ($payload->finalFee < 1) {
            throw ApprovalExecutionException::invalid(
                'Invoice resmi tidak dapat diterbitkan dengan nominal Rp0. Tentukan harga fixed-price valid terlebih dahulu.'
            );
        }

        $contents = $this->render($action, $payload);

        $path = 'invoices/'.$payload->fileSafeInvoiceNumber().'.pdf';
        $disk = (string) config('sonex.storage.invoices_disk', 'local');

        if (! Storage::disk($disk)->put($path, $contents)) {
            throw new RuntimeException('Gagal menyimpan PDF invoice ke storage.');
        }

        return $path;
    }

    public function preview(AgentAction $action, ApprovalPayload $payload): Response
    {
        return $this->pdf($action, $payload, true)
            ->stream('preview-'.$payload->fileSafeInvoiceNumber().'.pdf');
    }

    public function render(AgentAction $action, ApprovalPayload $payload, bool $isPreview = false): string
    {
        $contents = $this->pdf($action, $payload, $isPreview)->output();

        if (! is_string($contents) || $contents === '') {
            throw new RuntimeException('Gagal merender PDF invoice.');
        }

        return $contents;
    }

    public function storedPath(AgentAction $action): ?string
    {
        if (blank($action->invoice_pdf_path)) {
            return null;
        }

        $disk = (string) config('sonex.storage.invoices_disk', 'local');

        return Storage::disk($disk)->exists($action->invoice_pdf_path)
            ? $action->invoice_pdf_path
            : null;
    }

    public function download(AgentAction $action): StreamedResponse
    {
        $path = $this->storedPath($action);

        if ($path === null) {
            throw new RuntimeException('File PDF invoice belum tersedia.');
        }

        $disk = (string) config('sonex.storage.invoices_disk', 'local');
        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '-', $action->invoice_number ?: 'invoice') ?: 'invoice';
        $filename .= '.pdf';

        return Storage::disk($disk)->download($path, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function pdf(AgentAction $action, ApprovalPayload $payload, bool $isPreview): \Barryvdh\DomPDF\PDF
    {
        $action->loadMissing('project.user');

        $project = $action->project;
        $items = $payload->items;
        $itemsSubtotal = (int) array_sum(array_column($items, 'subtotal'));
        $adjustment = $payload->finalFee - $itemsSubtotal;
        $invoiceDate = $action->approved_at ?? now();

        return Pdf::setOptions([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
        ])->loadView('pdf.addon-invoice', [
            'action' => $action,
            'project' => $project,
            'freelancer' => $project->user,
            'payload' => $payload,
            'items' => $items,
            'itemsSubtotal' => $itemsSubtotal,
            'adjustment' => $adjustment,
            'finalFee' => $payload->finalFee,
            'invoiceNumber' => $payload->invoiceNumber,
            'invoiceDate' => $invoiceDate->format('d M Y'),
            'dueDate' => $invoiceDate->copy()->addDays(7)->format('d M Y'),
            'notes' => $payload->notes,
            'isPreview' => $isPreview,
        ])->setPaper('a4');
    }
}
