<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Services\Chat\ClientPortalAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengelola unggah & unduh lampiran chat terenkripsi E2EE (AES-256-GCM).
 * Server hanya menerima & menyimpan ciphertext biner (.enc) di storage private;
 * dekripsi nama file, isi foto/video/dokumen sepenuhnya terjadi di browser.
 */
class ChatAttachmentController extends Controller
{
    private const MAX_CHUNK_BYTES = 2 * 1024 * 1024; // 2 MB per chunk (aman di bawah post_max_size 8M)

    private const MAX_CHUNKS = 16;

    private const CACHE_PREFIX = 'sonex:chat-attachment-upload:';

    public function uploadForFreelancer(Request $request, Project $project): JsonResponse
    {
        abort_unless($project->user_id === Auth::id(), 403, 'Anda tidak berhak mengunggah lampiran pada proyek ini.');

        return $this->handleEncryptedUpload($request, $project, ChatMessage::SENDER_FREELANCER);
    }

    public function downloadForFreelancer(ChatMessage $message): Response
    {
        $message->loadMissing('project');
        abort_unless(
            $message->project !== null && $message->project->user_id === Auth::id(),
            403,
            'Anda tidak berhak mengakses lampiran ini.'
        );
        abort_if(
            $message->isDeletedForEveryone() || $message->isHiddenFor(ChatMessage::SENDER_FREELANCER),
            404,
            'Lampiran tidak ditemukan.'
        );

        return $this->streamEncryptedAttachment($message);
    }

    public function uploadForClient(Request $request, string $token, ClientPortalAuthService $portalAuth): JsonResponse
    {
        $project = $this->resolveVerifiedClientProject($token, $portalAuth);

        if (in_array($project->status, [ProjectStatus::COMPLETED, ProjectStatus::ARCHIVED], true)) {
            return response()->json([
                'message' => 'Proyek ini telah selesai atau diarsipkan sehingga unggah lampiran ditutup.',
            ], 403);
        }

        return $this->handleEncryptedUpload($request, $project, ChatMessage::SENDER_CLIENT);
    }

    public function downloadForClient(string $token, ChatMessage $message, ClientPortalAuthService $portalAuth): Response
    {
        $project = $this->resolveVerifiedClientProject($token, $portalAuth);

        abort_unless(
            $message->project_id === $project->id,
            403,
            'Lampiran ini tidak termasuk pada ruang chat proyek Anda.'
        );
        abort_if(
            $message->isDeletedForEveryone() || $message->isHiddenFor(ChatMessage::SENDER_CLIENT),
            404,
            'Lampiran tidak ditemukan.'
        );

        return $this->streamEncryptedAttachment($message);
    }

    /**
     * Memverifikasi & mengonsumsi token upload sekali pakai saat pesan E2EE disimpan.
     *
     * @return array{path: string, size: int}|null
     */
    public static function consumePendingUpload(string $token, int $projectId, string $senderRole): ?array
    {
        if (! Str::isUuid($token)) {
            return null;
        }

        $record = Cache::pull(self::CACHE_PREFIX.$token);

        if (! is_array($record)) {
            return null;
        }

        if (
            (int) ($record['project_id'] ?? 0) !== $projectId
            || ($record['sender_role'] ?? null) !== $senderRole
            || ! is_string($record['path'] ?? null)
        ) {
            return null;
        }

        return [
            'path' => $record['path'],
            'size' => (int) ($record['size'] ?? 0),
        ];
    }

    public static function deleteStoredAttachment(?string $path): void
    {
        if (! is_string($path)) {
            return;
        }

        $normalized = trim($path);
        $disk = (string) config('sonex.storage.chat_attachments_disk', 'local');
        $directory = trim((string) config('sonex.storage.chat_attachments_directory', 'chat-attachments'), '/');
        $prefix = $directory.'/';

        if (
            $normalized === ''
            || $prefix === '/'
            || str_starts_with($normalized, '/')
            || str_contains($normalized, '..')
            || str_contains($normalized, '\\')
            || ! str_starts_with($normalized, $prefix)
        ) {
            return;
        }

        $storage = Storage::disk($disk);
        if ($storage->exists($normalized)) {
            $storage->delete($normalized);
        }
    }

    private function resolveVerifiedClientProject(string $token, ClientPortalAuthService $portalAuth): Project
    {
        $project = Project::query()
            ->where('chat_room_token', $token)
            ->where('chat_enabled', true)
            ->first();

        abort_if($project === null, 404, 'Portal proyek tidak ditemukan.');

        $device = $portalAuth->resolveVerifiedDevice($project);
        abort_if($device === null, 403, 'Verifikasi perangkat klien diperlukan untuk mengakses lampiran.');

        return $project;
    }

    private function handleEncryptedUpload(Request $request, Project $project, string $senderRole): JsonResponse
    {
        $chunkIndex = (int) $request->header('X-Sonex-Chunk-Index', '0');
        $totalChunks = (int) $request->header('X-Sonex-Total-Chunks', '1');
        $uploadId = trim((string) $request->header('X-Sonex-Upload-Id', ''));

        if ($totalChunks < 1 || $totalChunks > self::MAX_CHUNKS || $chunkIndex < 0 || $chunkIndex >= $totalChunks) {
            return response()->json(['message' => 'Parameter potongan unggahan tidak valid.'], 422);
        }

        if ($uploadId === '') {
            $uploadId = (string) Str::uuid();
        } elseif (! Str::isUuid($uploadId)) {
            return response()->json(['message' => 'ID unggahan tidak valid.'], 422);
        }

        $binary = $request->getContent();
        $chunkLength = strlen($binary);

        if ($chunkLength === 0 || $chunkLength > self::MAX_CHUNK_BYTES) {
            return response()->json(['message' => 'Ukuran potongan file tidak valid (maks. 2 MB per potongan).'], 422);
        }

        // Batas total file terenkripsi (15 MB + overhead AES-GCM tag 64 byte)
        $maxTotalBytes = (int) config('sonex.storage.chat_attachment_max_bytes', 15 * 1024 * 1024) + 64;
        $disk = (string) config('sonex.storage.chat_attachments_disk', 'local');
        $directory = trim((string) config('sonex.storage.chat_attachments_directory', 'chat-attachments'), '/');
        $storage = Storage::disk($disk);

        $partRelativePath = "{$directory}/tmp/{$project->id}_{$senderRole}_{$uploadId}.part";
        $partFullPath = $storage->path($partRelativePath);
        $partDir = dirname($partFullPath);

        if (! is_dir($partDir)) {
            mkdir($partDir, 0750, true);
        }

        if ($chunkIndex === 0) {
            file_put_contents($partFullPath, $binary, LOCK_EX);
        } else {
            if (! is_file($partFullPath)) {
                return response()->json(['message' => 'Sesi unggahan tidak ditemukan. Coba unggah ulang.'], 422);
            }

            $currentSize = (int) filesize($partFullPath);
            if (($currentSize + $chunkLength) > $maxTotalBytes) {
                @unlink($partFullPath);

                return response()->json(['message' => 'Ukuran file melebihi batas maksimal 15 MB.'], 422);
            }

            file_put_contents($partFullPath, $binary, FILE_APPEND | LOCK_EX);
        }

        $assembledSize = (int) filesize($partFullPath);

        if ($assembledSize > $maxTotalBytes) {
            @unlink($partFullPath);

            return response()->json(['message' => 'Ukuran file melebihi batas maksimal 15 MB.'], 422);
        }

        if ($chunkIndex < ($totalChunks - 1)) {
            return response()->json([
                'upload_id' => $uploadId,
                'received_chunk' => $chunkIndex,
                'complete' => false,
            ]);
        }

        $finalToken = (string) Str::uuid();
        $finalRelativePath = "{$directory}/{$project->id}/{$finalToken}.enc";
        $finalFullPath = $storage->path($finalRelativePath);
        $finalDir = dirname($finalFullPath);

        if (! is_dir($finalDir)) {
            mkdir($finalDir, 0750, true);
        }

        rename($partFullPath, $finalFullPath);

        Cache::put(
            self::CACHE_PREFIX.$finalToken,
            [
                'project_id' => $project->id,
                'sender_role' => $senderRole,
                'path' => $finalRelativePath,
                'size' => $assembledSize,
            ],
            now()->addMinutes(10)
        );

        return response()->json([
            'complete' => true,
            'attachment_token' => $finalToken,
            'size' => $assembledSize,
        ], 201);
    }

    private function streamEncryptedAttachment(ChatMessage $message): Response
    {
        abort_unless($message->hasAttachment(), 404, 'Lampiran tidak ditemukan.');

        $disk = (string) config('sonex.storage.chat_attachments_disk', 'local');
        $directory = trim((string) config('sonex.storage.chat_attachments_directory', 'chat-attachments'), '/');
        $path = trim((string) $message->attachment_path);

        if (
            $path === ''
            || str_starts_with($path, '/')
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || ! str_starts_with($path, $directory.'/')
        ) {
            abort(404, 'Lampiran tidak valid.');
        }

        $storage = Storage::disk($disk);
        abort_unless($storage->exists($path), 404, 'Berkas lampiran tidak tersedia.');

        return response()->file($storage->path($path), [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
