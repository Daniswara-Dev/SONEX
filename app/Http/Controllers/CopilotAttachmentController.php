<?php

namespace App\Http\Controllers;

use App\Models\CopilotMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengelola unggah (chunked) & unduh lampiran multimodal untuk Asisten AI Solve.
 * Mendukung Foto (JPG/PNG/WEBP/GIF), Video (MP4/WEBM/MOV), dan Dokumen (PDF/DOCX/TXT/MD/CSV/JSON).
 */
class CopilotAttachmentController extends Controller
{
    private const MAX_CHUNK_BYTES = 2 * 1024 * 1024; // 2 MB per chunk (aman di bawah post_max_size 8M)

    private const MAX_CHUNKS = 12;

    private const CACHE_PREFIX = 'sonex:copilot-attachment-upload:';

    /** @var array<string, string> mime => kind */
    private const ALLOWED_MIMES = [
        'image/jpeg' => CopilotMessage::ATTACHMENT_IMAGE,
        'image/png' => CopilotMessage::ATTACHMENT_IMAGE,
        'image/webp' => CopilotMessage::ATTACHMENT_IMAGE,
        'image/gif' => CopilotMessage::ATTACHMENT_IMAGE,
        'video/mp4' => CopilotMessage::ATTACHMENT_VIDEO,
        'video/webm' => CopilotMessage::ATTACHMENT_VIDEO,
        'video/quicktime' => CopilotMessage::ATTACHMENT_VIDEO,
        'application/pdf' => CopilotMessage::ATTACHMENT_DOCUMENT,
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => CopilotMessage::ATTACHMENT_DOCUMENT,
        'text/plain' => CopilotMessage::ATTACHMENT_DOCUMENT,
        'text/markdown' => CopilotMessage::ATTACHMENT_DOCUMENT,
        'text/csv' => CopilotMessage::ATTACHMENT_DOCUMENT,
        'application/json' => CopilotMessage::ATTACHMENT_DOCUMENT,
        'application/csv' => CopilotMessage::ATTACHMENT_DOCUMENT,
    ];

    /** @var array<string, string> extension => fallback mime when finfo returns generic text/plain or zip */
    private const EXTENSION_MIME_MAP = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'mov' => 'video/quicktime',
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'txt' => 'text/plain',
        'md' => 'text/markdown',
        'csv' => 'text/csv',
        'json' => 'application/json',
    ];

    public function upload(Request $request): JsonResponse
    {
        $user = Auth::user();
        abort_if($user === null, 403);

        $chunkIndex = (int) $request->header('X-Sonex-Chunk-Index', '0');
        $totalChunks = (int) $request->header('X-Sonex-Total-Chunks', '1');
        $uploadId = trim((string) $request->header('X-Sonex-Upload-Id', ''));
        $rawFilename = rawurldecode((string) $request->header('X-Sonex-File-Name', 'lampiran'));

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
            return response()->json(['message' => 'Ukuran potongan berkas tidak valid (maks. 2 MB per potongan).'], 422);
        }

        $maxTotalBytes = (int) config('sonex.storage.copilot_attachment_max_bytes', 12 * 1024 * 1024);
        $disk = (string) config('sonex.storage.copilot_attachments_disk', 'local');
        $directory = trim((string) config('sonex.storage.copilot_attachments_directory', 'copilot-attachments'), '/');
        $storage = Storage::disk($disk);

        $partRelativePath = "{$directory}/tmp/{$user->id}_{$uploadId}.part";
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

                return response()->json(['message' => 'Ukuran berkas melebihi batas maksimal 12 MB.'], 422);
            }

            file_put_contents($partFullPath, $binary, FILE_APPEND | LOCK_EX);
        }

        $assembledSize = (int) filesize($partFullPath);
        if ($assembledSize > $maxTotalBytes) {
            @unlink($partFullPath);

            return response()->json(['message' => 'Ukuran berkas melebihi batas maksimal 12 MB.'], 422);
        }

        if ($chunkIndex < ($totalChunks - 1)) {
            return response()->json([
                'upload_id' => $uploadId,
                'received_chunk' => $chunkIndex,
                'complete' => false,
            ]);
        }

        $cleanName = self::sanitizeFilename($rawFilename);
        $extension = strtolower(pathinfo($cleanName, PATHINFO_EXTENSION));
        $detectedMime = self::detectValidatedMime($partFullPath, $extension);

        if ($detectedMime === null || ! isset(self::ALLOWED_MIMES[$detectedMime])) {
            @unlink($partFullPath);

            return response()->json([
                'message' => 'Format berkas belum didukung Solve. Gunakan foto (JPG/PNG/WEBP/GIF), video (MP4/WEBM/MOV), atau dokumen (PDF/DOCX/TXT/MD/CSV/JSON).',
            ], 422);
        }

        $kind = self::ALLOWED_MIMES[$detectedMime];
        $safeExt = isset(self::EXTENSION_MIME_MAP[$extension]) ? $extension : self::extensionForMime($detectedMime);
        $finalToken = (string) Str::uuid();
        $finalRelativePath = "{$directory}/{$user->id}/{$finalToken}.{$safeExt}";
        $finalFullPath = $storage->path($finalRelativePath);
        $finalDir = dirname($finalFullPath);

        if (! is_dir($finalDir)) {
            mkdir($finalDir, 0750, true);
        }

        rename($partFullPath, $finalFullPath);

        Cache::put(
            self::CACHE_PREFIX.$finalToken,
            [
                'user_id' => (int) $user->id,
                'path' => $finalRelativePath,
                'name' => $cleanName,
                'mime' => $detectedMime,
                'kind' => $kind,
                'size' => $assembledSize,
            ],
            now()->addMinutes(10)
        );

        return response()->json([
            'complete' => true,
            'attachment_token' => $finalToken,
            'name' => $cleanName,
            'mime' => $detectedMime,
            'kind' => $kind,
            'size' => $assembledSize,
        ], 201);
    }

    public function download(CopilotMessage $message): Response
    {
        abort_unless((int) $message->user_id === (int) Auth::id(), 403, 'Anda tidak berhak mengakses lampiran ini.');
        abort_unless($message->hasAttachment(), 404, 'Lampiran tidak ditemukan.');

        $disk = (string) config('sonex.storage.copilot_attachments_disk', 'local');
        $directory = trim((string) config('sonex.storage.copilot_attachments_directory', 'copilot-attachments'), '/');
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

        $mime = $message->attachment_mime ?: 'application/octet-stream';
        $safeName = self::sanitizeFilename((string) ($message->attachment_name ?: 'lampiran'));
        $disposition = in_array($message->attachment_kind, [CopilotMessage::ATTACHMENT_IMAGE, CopilotMessage::ATTACHMENT_VIDEO], true)
            ? 'inline'
            : 'attachment';

        return response()->file($storage->path($path), [
            'Content-Type' => $mime,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * @return array{path: string, name: string, mime: string, kind: string, size: int}|null
     */
    public static function consumePendingUpload(string $token, int $userId): ?array
    {
        if (! Str::isUuid($token)) {
            return null;
        }

        $record = Cache::pull(self::CACHE_PREFIX.$token);

        if (! is_array($record) || (int) ($record['user_id'] ?? 0) !== $userId) {
            return null;
        }

        if (! is_string($record['path'] ?? null) || ! is_string($record['mime'] ?? null)) {
            return null;
        }

        return [
            'path' => $record['path'],
            'name' => (string) ($record['name'] ?? 'lampiran'),
            'mime' => $record['mime'],
            'kind' => (string) ($record['kind'] ?? CopilotMessage::ATTACHMENT_DOCUMENT),
            'size' => (int) ($record['size'] ?? 0),
        ];
    }

    public static function deleteStoredAttachment(?string $path): void
    {
        if (! is_string($path)) {
            return;
        }

        $normalized = trim($path);
        $disk = (string) config('sonex.storage.copilot_attachments_disk', 'local');
        $directory = trim((string) config('sonex.storage.copilot_attachments_directory', 'copilot-attachments'), '/');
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

    private static function sanitizeFilename(string $raw): string
    {
        $base = basename(str_replace('\\', '/', $raw));
        $clean = preg_replace('/[^\p{L}\p{N}._\-\s]/u', '_', $base) ?? 'lampiran';
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? '');
        $clean = ltrim($clean, '.');

        if ($clean === '') {
            return 'lampiran';
        }

        return mb_substr($clean, 0, 160);
    }

    private static function detectValidatedMime(string $fullPath, string $extension): ?string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detected = strtolower((string) ($finfo->file($fullPath) ?: ''));

        if (isset(self::ALLOWED_MIMES[$detected])) {
            // Khusus text/plain yang berekstensi .md/.csv/.json, jaga MIME tekstual yang tepat
            if ($detected === 'text/plain' && in_array($extension, ['md', 'csv', 'json'], true)) {
                return self::EXTENSION_MIME_MAP[$extension];
            }

            return $detected;
        }

        // DOCX kadang terdeteksi sebagai application/zip oleh libmagic
        if ($detected === 'application/zip' && $extension === 'docx') {
            return 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        }

        // WebM/Matroska kadang terdeteksi sebagai video/x-matroska atau application/octet-stream (EBML header)
        if ($extension === 'webm' && in_array($detected, ['video/x-matroska', 'application/octet-stream'], true)) {
            $head = file_get_contents($fullPath, false, null, 0, 4);
            if ($head === "\x1A\x45\xDF\xA3") {
                return 'video/webm';
            }
        }

        // Beberapa file CSV/MD/JSON pendek terdeteksi sebagai inode/x-empty atau text/x-*
        if (str_starts_with($detected, 'text/') && in_array($extension, ['txt', 'md', 'csv', 'json'], true)) {
            return self::EXTENSION_MIME_MAP[$extension];
        }

        return null;
    }

    private static function extensionForMime(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
            'application/pdf' => 'pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'text/markdown' => 'md',
            'text/csv', 'application/csv' => 'csv',
            'application/json' => 'json',
            default => 'txt',
        };
    }
}
