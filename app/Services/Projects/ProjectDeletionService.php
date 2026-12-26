<?php

namespace App\Services\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Menghapus proyek & brief milik freelancer beserta file PDF private terkait secara aman.
 */
class ProjectDeletionService
{
    public function deleteForUser(Project $project, User $user): void
    {
        abort_unless(
            $project->user_id === $user->id,
            403,
            'Anda tidak berhak menghapus proyek ini.'
        );

        [$briefPath, $invoicePaths, $attachmentPaths, $copilotAttachmentPaths] = DB::transaction(function () use ($project, $user): array {
            /** @var Project $locked */
            $locked = Project::query()
                ->whereKey($project->getKey())
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $briefPath = $locked->brief_file_path;
            $invoicePaths = $locked->agentActions()
                ->whereNotNull('invoice_pdf_path')
                ->pluck('invoice_pdf_path')
                ->all();
            $attachmentPaths = $locked->chatMessages()
                ->whereNotNull('attachment_path')
                ->pluck('attachment_path')
                ->all();
            $copilotAttachmentPaths = \App\Models\CopilotMessage::query()
                ->where('project_id', $locked->id)
                ->whereNotNull('attachment_path')
                ->pluck('attachment_path')
                ->all();

            $locked->delete();

            return [$briefPath, $invoicePaths, $attachmentPaths, $copilotAttachmentPaths];
        });

        $this->deleteScopedFile(
            (string) config('sonex.storage.briefs_disk', 'local'),
            (string) config('sonex.storage.briefs_directory', 'briefs'),
            is_string($briefPath) ? $briefPath : null
        );

        $invoicesDisk = (string) config('sonex.storage.invoices_disk', 'local');
        $invoicesDirectory = (string) config('sonex.storage.invoices_directory', 'invoices');

        foreach (array_unique($invoicePaths) as $invoicePath) {
            $this->deleteScopedFile(
                $invoicesDisk,
                $invoicesDirectory,
                is_string($invoicePath) ? $invoicePath : null
            );
        }

        $attachmentsDisk = (string) config('sonex.storage.chat_attachments_disk', 'local');
        $attachmentsDirectory = (string) config('sonex.storage.chat_attachments_directory', 'chat-attachments');

        foreach (array_unique($attachmentPaths) as $attachmentPath) {
            $this->deleteScopedFile(
                $attachmentsDisk,
                $attachmentsDirectory,
                is_string($attachmentPath) ? $attachmentPath : null
            );
        }

        $copilotDisk = (string) config('sonex.storage.copilot_attachments_disk', 'local');
        $copilotDirectory = (string) config('sonex.storage.copilot_attachments_directory', 'copilot-attachments');

        foreach (array_unique($copilotAttachmentPaths) as $copilotPath) {
            $this->deleteScopedFile(
                $copilotDisk,
                $copilotDirectory,
                is_string($copilotPath) ? $copilotPath : null
            );
        }
    }

    private function deleteScopedFile(string $disk, string $directory, ?string $path): void
    {
        if (! is_string($path)) {
            return;
        }

        $normalizedPath = trim($path);
        $prefix = trim($directory, '/').'/';

        if (
            $normalizedPath === ''
            || $prefix === '/'
            || str_starts_with($normalizedPath, '/')
            || str_contains($normalizedPath, '..')
            || str_contains($normalizedPath, '\\')
            || ! str_starts_with($normalizedPath, $prefix)
        ) {
            return;
        }

        try {
            $storage = Storage::disk($disk);

            if ($storage->exists($normalizedPath)) {
                $storage->delete($normalizedPath);
            }
        } catch (Throwable $exception) {
            Log::warning('Gagal menghapus file proyek dari storage private.', [
                'disk' => $disk,
                'exception' => $exception::class,
            ]);
        }
    }
}
