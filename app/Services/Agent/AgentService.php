<?php

namespace App\Services\Agent;

use App\DTOs\BriefAuditResult;
use App\Models\User;
use App\Services\Agent\Exceptions\GeminiApiException;
use App\Services\Agent\Tools\AuditBriefRisksTool;
use InvalidArgumentException;

class AgentService
{
    public function __construct(
        private ?GeminiClient $client = null,
        private ?AuditBriefRisksTool $riskTool = null,
    ) {
        $this->client ??= new GeminiClient;
        $this->riskTool ??= new AuditBriefRisksTool;
    }

    /**
     * Modul 1 — audit brief/kontrak awal. Hanya membaca & mengekstrak,
     * tidak pernah menyentuh database proyek maupun aksi eksternal.
     */
    public function auditBrief(
        User $user,
        string $rawText,
        ?string $briefFilePath = null,
        ?bool $maskPii = null,
    ): BriefAuditResult {
        $rawText = trim($rawText);

        if ($rawText === '') {
            throw new InvalidArgumentException('Teks brief masih kosong. Paste chat kesepakatan atau unggah PDF terlebih dahulu.');
        }

        $this->client->ensureConfigured();

        $trace = AgentTraceLogger::start();
        $trace->log('brief_received', [
            'characters' => mb_strlen($rawText),
            'source' => $briefFilePath !== null ? 'pdf' : 'paste',
        ]);

        $masker = new PiiMasker;
        $shouldMask = $maskPii ?? (bool) $user->auto_mask_pii;
        $sendText = $shouldMask ? $masker->mask($rawText) : $rawText;

        $trace->log('pii_masking', [
            'enabled' => $shouldMask,
            'tokens' => $masker->summary(),
        ], durationMs: 0);

        $startedAt = hrtime(true);

        try {
            $payload = $this->requestAuditPayload($sendText);
        } catch (GeminiApiException $exception) {
            $trace->log('gemini_failed', [
                'message' => $exception->getMessage(),
            ], status: 'failed', durationMs: $this->elapsedMs($startedAt));

            throw $exception;
        }

        $elapsed = $this->elapsedMs($startedAt);

        $payload = $masker->unmaskArray($payload);
        $normalized = $this->riskTool->normalize($payload);

        $trace->log('gemini_completed', [
            'characters' => mb_strlen($sendText),
        ], durationMs: $elapsed);

        $trace->log('audit_normalized', [
            'risk_score' => $normalized['risk_score'],
            'risk_level' => $normalized['risk_level']->value,
            'red_flags' => count($normalized['red_flags']),
            'scope_items' => count($normalized['scope_items']),
        ]);

        return new BriefAuditResult(
            runId: $trace->runId(),
            title: $normalized['title'],
            clientName: $normalized['client_name'],
            clientEmail: $normalized['client_email'],
            baseBudget: $normalized['base_budget'],
            maxRevisions: $normalized['max_revisions'],
            deadline: $normalized['deadline'],
            scopeItems: $normalized['scope_items'],
            redFlags: $normalized['red_flags'],
            riskScore: $normalized['risk_score'],
            riskLevel: $normalized['risk_level'],
            auditSummary: $normalized['audit_summary'],
            briefFilePath: $briefFilePath,
        );
    }

    /**
     * Satu percobaan ulang tambahan jika Gemini mengembalikan JSON rusak.
     *
     * @return array<string, mixed>
     */
    private function requestAuditPayload(string $briefText): array
    {
        $lastError = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $response = $this->client->generateContent(
                $this->systemInstruction(),
                [[
                    'role' => 'user',
                    'parts' => [[
                        'text' => 'Tanggal hari ini: '.now()->toDateString()."\n\nAudit teks kesepakatan berikut:\n\n".$briefText,
                    ]],
                ]],
                generationConfig: ['responseMimeType' => 'application/json'],
            );

            try {
                return GeminiClient::decodeJson(GeminiClient::extractText($response));
            } catch (GeminiApiException $exception) {
                $lastError = $exception;
            }
        }

        throw $lastError ?? GeminiApiException::invalidJson('');
    }

    private function systemInstruction(): string
    {
        return <<<'PROMPT'
Kamu adalah analis kontrak freelance untuk SONEX. Tugasmu mengaudit brief/kontrak awal dari teks chat kesepakatan atau PDF, lalu mengembalikan data terstruktur. Balas HANYA dengan JSON valid tanpa markdown.

Aturan:
1. Ekstrak hanya informasi yang benar-benar ada di teks. Jangan mengarang nama, email, nominal, atau tanggal.
2. Semua nominal uang dalam Rupiah penuh (integer, tanpa titik/koma). Contoh: Rp2.000.000 menjadi 2000000.
3. Deadline harus format YYYY-MM-DD. Jika hanya disebut durasi (misal "14 hari sejak DP"), hitung dari tanggal hari ini. Jika tidak jelas, isi null.
4. max_revisions = batas revisi yang tertulis. Jika "revisi sampai cocok" atau tanpa batas, isi 99.
5. scope_items = daftar deliverable awal yang eksplisit, ringkas, maksimal 20 item.
6. red_flags = risiko nyata pada kesepakatan. Fokus pada: revisi tanpa batas, tanpa DP/pembayaran penuh di akhir, termin tidak jelas, lisensi iklan permanen, kepemilikan aset ambigu, scope tidak terukur, harga di bawah beban kerja, klausul refund sepihak, deadline tidak realistis, dan permintaan di luar keahlian.
7. risk_score 0-100 dihitung dari red flags: high=30, medium=15, low=5, akumulatif lalu dibatasi 100.
8. severity hanya "low", "medium", atau "high". code singkat kapital dengan garis bawah, contoh UNLIMITED_REVISIONS.
9. audit_summary 1-3 kalimat, bahasa Indonesia, menjelaskan inti risiko dan langkah negosiasi paling penting.

Skema JSON:
{
  "title": string,
  "client_name": string,
  "client_email": string,
  "base_budget": integer,
  "max_revisions": integer,
  "deadline": "YYYY-MM-DD" atau null,
  "scope_items": [{"title": string, "description": string}],
  "red_flags": [{"code": string, "severity": string, "title": string, "explanation": string, "recommendation": string}],
  "risk_score": integer,
  "audit_summary": string
}
PROMPT;
    }

    private function elapsedMs(int $startedAt): int
    {
        return (int) round((hrtime(true) - $startedAt) / 1_000_000);
    }
}
