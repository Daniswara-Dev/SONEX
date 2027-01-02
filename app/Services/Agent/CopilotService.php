<?php

namespace App\Services\Agent;

use App\Models\CopilotConversation;
use App\Models\CopilotMessage;
use App\Models\Project;
use App\Models\User;
use App\Services\Agent\Exceptions\CopilotCancelledException;
use App\Services\Agent\Tools\CalculateAddonPriceTool;
use App\Services\Agent\Tools\GetProjectBaselineTool;
use App\Services\Agent\Tools\GetWorkspaceSummaryTool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use ZipArchive;

class CopilotService
{
    public function __construct(
        private ?GeminiClient $geminiClient = null,
        private ?GetWorkspaceSummaryTool $workspaceSummaryTool = null,
        private ?GetProjectBaselineTool $projectBaselineTool = null,
        private ?CalculateAddonPriceTool $calculateAddonPriceTool = null,
    ) {
        $this->geminiClient ??= new GeminiClient;
        $this->workspaceSummaryTool ??= new GetWorkspaceSummaryTool;
        $this->projectBaselineTool ??= new GetProjectBaselineTool;
        $this->calculateAddonPriceTool ??= new CalculateAddonPriceTool;
    }

    /**
     * Build safe read/calculator ToolRegistry for interactive Copilot conversations.
     * External side-effect tools (PDF & email) are strictly forbidden.
     */
    public function buildRegistry(?Project $project = null): ToolRegistry
    {
        $registry = (new ToolRegistry)
            ->register($this->workspaceSummaryTool)
            ->register($this->calculateAddonPriceTool);

        if ($project !== null) {
            $registry->register($this->projectBaselineTool);
        }

        return $registry;
    }

    public static function cancelCacheKey(int $userId, string $requestId): string
    {
        return "copilot:cancel:{$userId}:{$requestId}";
    }

    public static function markCancelled(int $userId, string $requestId): void
    {
        $cleanId = trim($requestId);
        if ($cleanId === '') {
            return;
        }

        Cache::put(self::cancelCacheKey($userId, $cleanId), true, now()->addMinutes(5));
    }

    public static function isCancelled(int $userId, ?string $requestId): bool
    {
        if (! is_string($requestId) || trim($requestId) === '') {
            return false;
        }

        return Cache::get(self::cancelCacheKey($userId, trim($requestId))) === true;
    }

    public static function clearCancelled(int $userId, ?string $requestId): void
    {
        if (! is_string($requestId) || trim($requestId) === '') {
            return;
        }

        Cache::forget(self::cancelCacheKey($userId, trim($requestId)));
    }

    /**
     * Interactive multi-turn conversation between the authenticated freelancer and SONEX AI Copilot.
     * Strictly on-demand (never runs automatically on client chat messages).
     *
     * @param  array{path: string, name: string, mime: string, kind: string, size: int}|null  $attachment
     */
    public function ask(
        User $user,
        string $question,
        ?Project $project = null,
        ?bool $maskPii = null,
        ?array $attachment = null,
        ?CopilotConversation $conversation = null,
        ?callable $onStatus = null,
        ?string $requestId = null,
    ): CopilotMessage {
        $emit = static function (string $status) use ($onStatus): void {
            if ($onStatus !== null) {
                $onStatus($status);
            }
        };

        $assertNotCancelled = static function () use ($user, $requestId): void {
            if (self::isCancelled((int) $user->id, $requestId)) {
                throw new CopilotCancelledException;
            }
        };

        $trimmedQuestion = trim($question);

        if ($trimmedQuestion === '' && $attachment === null) {
            throw new InvalidArgumentException('Tulis pertanyaan atau lampirkan berkas untuk Solve terlebih dahulu.');
        }

        if ($project !== null && (int) $project->user_id !== (int) $user->id) {
            throw new InvalidArgumentException('Anda tidak berhak mengakses konteks proyek ini.');
        }

        if ($conversation !== null && (int) $conversation->user_id !== (int) $user->id) {
            throw new InvalidArgumentException('Anda tidak berhak mengakses sesi percakapan ini.');
        }

        $assertNotCancelled();
        $this->geminiClient->ensureConfigured();

        $shouldMask = $maskPii ?? (bool) $user->auto_mask_pii;
        $masker = new PiiMasker;

        // Load recent conversation history strictly for this conversation thread (before mutating DB so cancel leaves zero stray records)
        $history = $conversation !== null
            ? CopilotMessage::query()
                ->where('user_id', $user->id)
                ->where('conversation_id', $conversation->id)
                ->latest('id')
                ->limit(10)
                ->get()
                ->reverse()
                ->values()
            : collect();

        $userSentAt = now();
        $contents = [];

        foreach ($history as $past) {
            $pastBody = (string) $past->content;
            if ($past->hasAttachment()) {
                $prefix = "[Pengguna melampirkan {$past->attachment_kind}: {$past->attachment_name}]";
                $pastBody = $pastBody !== '' ? "{$prefix}\n{$pastBody}" : $prefix;
            }
            $text = $shouldMask ? $masker->mask($pastBody) : $pastBody;
            $contents[] = [
                'role' => $past->role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $text]],
            ];
        }

        $effectiveQuestion = $trimmedQuestion !== ''
            ? $trimmedQuestion
            : 'Tolong analisis lampiran yang saya kirimkan dan berikan masukan yang relevan untuk proyek saya.';

        $promptText = $shouldMask ? $masker->mask($effectiveQuestion) : $effectiveQuestion;
        if ($project !== null) {
            $promptText = "[Konteks Proyek Aktif: ID {$project->id} — \"{$project->title}\"]\n\n".$promptText;
        }

        $userParts = [];
        if ($attachment !== null) {
            $assertNotCancelled();
            $emit(match ($attachment['kind'] ?? 'document') {
                CopilotMessage::ATTACHMENT_IMAGE => 'Menganalisis gambar lampiran…',
                CopilotMessage::ATTACHMENT_VIDEO => 'Menganalisis video lampiran…',
                default => 'Membaca isi dokumen lampiran…',
            });

            [$attachmentTextNote, $inlinePart] = $this->prepareAttachmentForGemini($attachment, $shouldMask, $masker);
            if ($attachmentTextNote !== null) {
                $promptText = $attachmentTextNote."\n\n".$promptText;
            }
            if ($inlinePart !== null) {
                $userParts[] = $inlinePart;
            }
        }
        $userParts[] = ['text' => $promptText];

        if ($shouldMask && $masker->tokenCount() > 0) {
            $emit('Menyamarkan data sensitif (PII)…');
        }

        $contents[] = [
            'role' => 'user',
            'parts' => $userParts,
        ];

        $registry = $this->buildRegistry($project);
        $declarations = $registry->declarations();
        $systemInstruction = $this->systemInstruction($user, $project);

        // Bind a lightweight project holder for CalculateAddonPriceTool when in global workspace mode
        $pricingContextProject = $project;
        if ($pricingContextProject === null) {
            $pricingContextProject = new Project;
            $pricingContextProject->setRelation('user', $user);
        } else {
            $pricingContextProject->loadMissing('user');
        }

        $toolContext = [
            'user' => $user,
            'project' => $pricingContextProject,
            'mask_pii' => $shouldMask,
            'pii_masker' => $masker,
        ];

        $invokedTools = [];
        $finalReply = '';
        $maxIterations = 4;

        for ($iteration = 1; $iteration <= $maxIterations; $iteration++) {
            $assertNotCancelled();

            if ($iteration === 1) {
                $emit($attachment !== null ? 'Memahami pertanyaan & lampiran…' : 'Memahami pertanyaan…');
            } else {
                $emit('Menyusun jawaban berdasarkan data proyek…');
            }

            $response = $this->geminiClient->generateContent(
                systemInstruction: $systemInstruction,
                contents: $contents,
                functionDeclarations: $declarations,
                generationConfig: ['temperature' => 0.35],
            );

            $assertNotCancelled();

            $contents[] = $response['candidate_content'];
            $functionCalls = $response['function_calls'];

            if ($functionCalls === []) {
                $finalReply = $shouldMask ? $masker->unmask($response['text']) : $response['text'];
                break;
            }

            $responseParts = [];

            foreach ($functionCalls as $call) {
                $assertNotCancelled();

                $toolName = $call['name'];
                $toolArgs = $call['args'];
                $callId = $call['id'] ?? null;

                if (! $registry->has($toolName)) {
                    $errPayload = [
                        'name' => $toolName,
                        'response' => ['error' => "Tool [{$toolName}] tidak diizinkan dalam mode diskusi Solve."],
                    ];
                    if (is_string($callId) && $callId !== '') {
                        $errPayload['id'] = $callId;
                    }
                    $responseParts[] = ['functionResponse' => $errPayload];
                    continue;
                }

                $emit($this->statusMessageForTool($toolName));

                $execution = $registry->execute($toolName, $toolArgs, $toolContext);
                $invokedTools[] = $toolName;

                $fnPayload = [
                    'name' => $toolName,
                    'response' => ['result' => $execution['result']],
                ];
                if (is_string($callId) && $callId !== '') {
                    $fnPayload['id'] = $callId;
                }

                $responseParts[] = ['functionResponse' => $fnPayload];
            }

            $contents[] = [
                'role' => 'user',
                'parts' => $responseParts,
            ];
        }

        $assertNotCancelled();

        $finalReply = trim($finalReply);
        if ($finalReply === '') {
            $finalReply = 'Saya sudah memeriksa data proyek Anda. Silakan beri detail lebih spesifik agar saya dapat menyusun saran atau perhitungan yang tepat.';
        }

        if ($conversation === null) {
            $conversation = CopilotConversation::query()->create([
                'user_id' => $user->id,
                'project_id' => $project?->id,
                'title' => CopilotConversation::deriveTitle($trimmedQuestion, $attachment['name'] ?? null),
                'is_pinned' => false,
                'last_message_at' => $userSentAt,
            ]);
        }

        CopilotMessage::query()->create([
            'user_id' => $user->id,
            'project_id' => $project?->id,
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $trimmedQuestion,
            'attachment_path' => $attachment['path'] ?? null,
            'attachment_name' => $attachment['name'] ?? null,
            'attachment_mime' => $attachment['mime'] ?? null,
            'attachment_kind' => $attachment['kind'] ?? null,
            'attachment_size' => $attachment['size'] ?? null,
            'created_at' => $userSentAt,
        ]);

        $replyTimestamp = now();
        $assistantMessage = CopilotMessage::query()->create([
            'user_id' => $user->id,
            'project_id' => $project?->id,
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $finalReply,
            'tool_calls' => $invokedTools === [] ? null : array_values(array_unique($invokedTools)),
            'created_at' => $replyTimestamp,
        ]);

        $conversation->forceFill(['last_message_at' => $replyTimestamp])->save();

        return $assistantMessage;
    }

    private function statusMessageForTool(string $toolName): string
    {
        return match ($toolName) {
            'get_workspace_summary' => 'Membaca ringkasan seluruh proyek Anda…',
            'get_project_baseline' => 'Memeriksa baseline proyek & sisa revisi…',
            'calculate_addon_price' => 'Menghitung estimasi biaya add-on…',
            default => 'Memeriksa data workspace…',
        };
    }

    private function systemInstruction(User $user, ?Project $project): string
    {
        $projectNote = $project !== null
            ? "Saat ini Anda sedang mendampingi proyek ID {$project->id} (\"{$project->title}\"). Panggil `get_project_baseline` dengan project_id = {$project->id} bila butuh detail deliverable, revisi, budget, atau brief proyek ini."
            : 'Saat ini Anda berada di mode Workspace Global. Panggil `get_workspace_summary` bila user bertanya tentang daftar proyek, deadline, risiko, atau pendapatan.';

        return <<<INSTRUCTION
Anda adalah Solve — asisten AI manajer bisnis interaktif di dalam platform SONEX untuk freelancer & kreator digital Indonesia ({$user->name}).

{$projectNote}

ATURAN KERJA & INTEGRITAS DATA:
1. Selalu gunakan data nyata dari tool (`get_workspace_summary`, `get_project_baseline`, `calculate_addon_price`) sebelum menjawab pertanyaan soal proyek, tenggat, revisi, red flags, atau simulasi harga. Jangan mengarang angka tarif sendiri; panggil `calculate_addon_price` dengan parameter Hybrid Task-Based Pricing (`task_type`, `task_scope`, `complexity`, `effort_band`/`estimated_hours`, `project_context`) untuk menghitung estimasi biaya tambahan fixed-price secara kontekstual (bukan sistem argo per jam).
2. Jika pengguna melampirkan foto/screenshot, dokumen (PDF/DOCX/teks), atau video, analisis isi lampiran tersebut secara akurat untuk membantu freelancer (misalnya membaca screenshot chat klien, meninjau desain UI, memeriksa dokumen brief/kontrak, atau menganalisis rekaman bug/fitur).
3. Jika freelancer meminta draf balasan chat untuk klien, tulis draf yang natural, sopan, siap dikirim di chat, dan selaras dengan kesepakatan proyek. JANGAN pernah menyuruh klien menekan tombol internal freelancer seperti "Cek Scope AI" — tombol itu hanya ada di sisi freelancer.
4. Anda TIDAK memiliki akses untuk mengirim email atau menerbitkan PDF invoice secara langsung. Alur resmi SONEX: freelancer menekan tombol **"Cek Scope AI"** pada pesan klien di ruang chat (atau memakai halaman Scope Creep Radar) → agen mengunci rencana di **Approval Center (Human-in-the-Loop)** → **freelancer** meninjau dan menekan **Approve & Execute** → SONEX otomatis menerbitkan **PDF Invoice**, mengirim **Email Negosiasi** ke klien, dan memunculkan kartu invoice di ruang chat.

ATURAN PENYUSUNAN JAWABAN & MARKDOWN (ADAPTIF SESUAI KONTEKS):
- Hindari dinding teks (paragraf panjang yang padat). Gunakan Bahasa Indonesia yang ringkas, profesional, dan mudah dipindai (scannable).
- Pilih struktur format yang PALING SESUAI dengan maksud pertanyaan — JANGAN memaksakan semua bagian jika pertanyaannya sederhana (misalnya sapaan singkat cukup dijawab ramah dalam 1–2 kalimat pendek).
- **Saat menyampaikan informasi / ringkasan:** gunakan paragraf pendek (1–2 kalimat), **tebalkan** angka/istilah penting, dan gunakan bullet list (`-`) untuk merinci beberapa poin atau tabel Markdown bila membandingkan beberapa proyek/nominal.
- **Saat melakukan analisis (kontrak, scope, atau strategi):** pisahkan secara jelas menggunakan heading `###` atau bullet terstruktur untuk **Fakta**, **Temuan**, **Asumsi** (jika ada), dan **Rekomendasi**, sertakan alasan singkat di balik kesimpulan, dan jangan mencampur beberapa masalah berbeda dalam satu paragraf.
- **Saat menyampaikan peringatan / risiko tinggi:** gunakan blockquote (`>`) atau struktur yang mudah dikenali berisi **Jenis Peringatan**, **Tingkat Risiko**, **Masalah**, **Dampak ke Proyek**, dan **Tindakan Disarankan**.
- **Saat memberikan instruksi / langkah kerja:** gunakan daftar bernomor (`1.`, `2.`, ...), satu langkah untuk satu tindakan nyata, dan jelaskan hasil yang diharapkan dari setiap langkah.
- **Aturan sintaks Markdown ketat:** gunakan `**teks**` untuk **bold** (penekanan utama), `*teks*` hanya untuk *italic* (istilah asing/penekanan ringan), `` `kode` `` untuk istilah teknis/tool/nominal kode, dan blok ` ``` ` untuk cuplikan kode/template. JANGAN pernah mengeluarkan tag HTML mentah (`<div>`, `<br>`, `<b>`, dll.).
INSTRUCTION;
    }

    /**
     * Menyiapkan lampiran multimodal (foto, video, PDF, DOCX, teks) menjadi part Gemini API.
     *
     * @param  array{path: string, name: string, mime: string, kind: string, size: int}  $attachment
     * @return array{0: ?string, 1: ?array<string, mixed>}
     */
    private function prepareAttachmentForGemini(array $attachment, bool $shouldMask, PiiMasker $masker): array
    {
        $disk = (string) config('sonex.storage.copilot_attachments_disk', 'local');
        $storage = Storage::disk($disk);
        $path = $attachment['path'];

        if (! $storage->exists($path)) {
            throw new InvalidArgumentException('Berkas lampiran tidak ditemukan. Silakan unggah ulang.');
        }

        $mime = strtolower($attachment['mime']);
        $name = $attachment['name'];

        // Foto, Video, dan PDF dikirim langsung sebagai inlineData multimodal ke Gemini
        if (str_starts_with($mime, 'image/') || str_starts_with($mime, 'video/') || $mime === 'application/pdf') {
            $rawBytes = (string) $storage->get($path);

            return [
                "[Lampiran {$attachment['kind']}: {$name} ({$mime})]",
                [
                    'inlineData' => [
                        'mimeType' => $mime,
                        'data' => base64_encode($rawBytes),
                    ],
                ],
            ];
        }

        // DOCX diekstrak teksnya dari word/document.xml agar dapat dibaca akurat oleh model
        if ($mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
            $extracted = $this->extractDocxText($storage->path($path));
            if ($extracted === '') {
                throw new InvalidArgumentException('Dokumen DOCX tidak memiliki teks yang dapat dibaca.');
            }
            $clipped = mb_substr($extracted, 0, 25000);
            $safeText = $shouldMask ? $masker->mask($clipped) : $clipped;

            return [
                "[Lampiran Dokumen DOCX: {$name}]\n\"\"\"\n{$safeText}\n\"\"\"",
                null,
            ];
        }

        // Dokumen teks/markdown/CSV/JSON dibaca langsung & dimasking jika Auto-Mask PII aktif
        $rawText = (string) $storage->get($path);
        $clipped = mb_substr(trim($rawText), 0, 25000);
        $safeText = $shouldMask ? $masker->mask($clipped) : $clipped;

        return [
            "[Lampiran Dokumen ({$mime}): {$name}]\n\"\"\"\n{$safeText}\n\"\"\"",
            null,
        ];
    }

    private function extractDocxText(string $fullPath): string
    {
        if (! class_exists(ZipArchive::class)) {
            return '';
        }

        $zip = new ZipArchive;
        if ($zip->open($fullPath) !== true) {
            return '';
        }

        try {
            $xml = $zip->getFromName('word/document.xml');
            if (! is_string($xml) || $xml === '') {
                return '';
            }

            $withBreaks = preg_replace('/<\/(w:p|w:tr)>/i', "\n", $xml) ?? $xml;
            $withTabs = preg_replace('/<\/w:tc>/i', "\t", $withBreaks) ?? $withBreaks;
            $plain = html_entity_decode(strip_tags($withTabs), ENT_QUOTES | ENT_XML1, 'UTF-8');

            return trim((string) preg_replace("/\n{3,}/", "\n\n", $plain));
        } finally {
            $zip->close();
        }
    }
}
