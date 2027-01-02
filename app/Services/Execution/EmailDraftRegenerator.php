<?php

namespace App\Services\Execution;

use App\Enums\EmailTone;
use App\Models\AgentAction;
use App\Models\Project;
use App\Services\Agent\PiiMasker;
use App\Services\Execution\Exceptions\ApprovalExecutionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Regenerasi draf email negosiasi via Gemini.
 *
 * Hanya teks email yang dihasilkan. Tool privileged (PDF & kirim email) tetap
 * tidak pernah diekspos ke Gemini dan hanya dipanggil ActionExecutionService.
 */
class EmailDraftRegenerator
{
    public function __construct(
        private readonly ExecutionTrace $trace,
    ) {}

    /**
     * @return array{subject: string, body: string}
     */
    public function regenerate(
        AgentAction $action,
        EmailTone $tone,
        string $instruction = '',
        ?int $finalFee = null,
        ?callable $onStatus = null,
    ): array {
        $emit = static function (string $status) use ($onStatus): void {
            if ($onStatus !== null) {
                $onStatus($status);
            }
        };

        $apiKey = (string) config('sonex.gemini.api_key');

        if (blank($apiKey)) {
            throw ApprovalExecutionException::invalid(
                'GEMINI_API_KEY belum diisi. Lengkapi .env sebelum memakai regenerasi email.'
            );
        }

        $emit('Menyiapkan konteks negosiasi & nada email…');
        $action->loadMissing('project.user');

        $payload = ApprovalPayload::fromAction($action);
        $fee = $finalFee !== null ? max(0, $finalFee) : $payload->finalFee;

        $endpoint = rtrim((string) config('sonex.gemini.base_url'), '/')
            .'/models/'.config('sonex.gemini.model')
            .':generateContent';

        $emit('Menulis ulang draf email dengan AI…');

        try {
            $response = Http::timeout((int) config('sonex.gemini.timeout', 45))
                ->retry(2, 500)
                ->acceptJson()
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($endpoint, [
                    'systemInstruction' => [
                        'parts' => [[
                            'text' => 'Anda adalah asisten negosiasi freelancer profesional Indonesia. '
                                .'Tulis email yang sopan, jelas, dan tidak mengarang nominal atau janji di luar data.',
                        ]],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [[
                                'text' => $this->prompt($action, $payload, $tone, $instruction, $fee),
                            ]],
                        ],
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0.5,
                    ],
                ]);
        } catch (Throwable $exception) {
            throw ApprovalExecutionException::executionFailed($exception);
        }

        if ($response->failed()) {
            throw ApprovalExecutionException::invalid(
                'Gemini gagal memproses regenerasi email (HTTP '.$response->status().').'
            );
        }

        $emit('Menyempurnakan format draf email…');

        $text = collect(data_get($response->json(), 'candidates.0.content.parts', []))
            ->pluck('text')
            ->filter()
            ->implode('');

        $decoded = json_decode($this->stripCodeFences($text), true);

        if (! is_array($decoded)) {
            throw ApprovalExecutionException::invalid(
                'Respons Gemini bukan JSON yang valid. Silakan coba regenerasi lagi.'
            );
        }

        $subject = trim((string) (
            $decoded['subject']
            ?? data_get($decoded, 'email.subject')
            ?? ''
        ));

        $body = trim((string) (
            $decoded['body']
            ?? data_get($decoded, 'email.body')
            ?? ''
        ));

        if ($subject === '' || $body === '') {
            throw ApprovalExecutionException::invalid(
                'Gemini tidak mengembalikan subject/body email yang lengkap.'
            );
        }

        $subject = Str::limit($subject, 180, '');
        $body = Str::limit($body, 10000, '');

        try {
            $this->trace->log($action, 'email_regenerated', 'completed', null, [
                'tone' => $tone->value,
                'subject' => $subject,
                'final_addon_fee' => $fee,
            ]);
        } catch (Throwable $traceException) {
            report($traceException);
        }

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }

    private function prompt(
        AgentAction $action,
        ApprovalPayload $payload,
        EmailTone $tone,
        string $instruction,
        int $finalFee,
    ): string {
        $project = $action->project;

        $items = collect($payload->items)
            ->map(fn (array $item) => '- '.$item['title']
                .($item['description'] !== '' ? ': '.$item['description'] : '')
                .' ('.Project::formatRupiah((int) $item['subtotal']).')')
            ->implode("\n");

        $baseline = data_get($payload->comparison, 'agreed_scope')
            ?? data_get($payload->comparison, 'baseline')
            ?? 'Lihat kesepakatan awal proyek.';

        if (is_array($baseline)) {
            $baseline = collect($baseline)
                ->map(fn ($line) => is_scalar($line) ? (string) $line : json_encode($line, JSON_UNESCAPED_UNICODE))
                ->implode("\n");
        }

        $newRequest = data_get($payload->comparison, 'new_request')
            ?? data_get($payload->comparison, 'request')
            ?? $action->trigger_message;

        if (is_array($newRequest)) {
            $newRequest = json_encode($newRequest, JSON_UNESCAPED_UNICODE) ?: '';
        }

        $instruction = trim($instruction);
        $finalFeeFormatted = Project::formatRupiah($finalFee);
        $instructionBlock = $instruction !== ''
            ? "Instruksi tambahan dari freelancer:\n{$instruction}"
            : 'Tidak ada instruksi tambahan.';

        $prompt = <<<PROMPT
Tulis email balasan negosiasi untuk klien proyek freelancer berikut.

Gaya bahasa yang diminta: {$tone->label()} — {$tone->description()}
Proyek: {$project->title}
Kesepakatan awal:
{$baseline}

Permintaan baru dari klien:
{$newRequest}

Pekerjaan tambahan yang ditawarkan:
{$items}

Total add-on final: {$finalFeeFormatted}
{$instructionBlock}

Aturan wajib:
1. Tulis dalam Bahasa Indonesia yang natural dan siap dikirim.
2. Gunakan salam pembuka, penjelasan singkat bahwa permintaan berada di luar lingkup awal, rincian add-on, nominal final, dan ajakan konfirmasi.
3. Jangan mengarang nominal, deadline, atau janji yang tidak ada pada data.
4. Jangan menyertakan email, nomor telepon, NIK, nomor rekening, atau data sensitif lain.
5. Jangan memakai placeholder seperti [Nama Klien]; sapa klien secara umum.
6. Kembalikan HANYA JSON valid dengan bentuk {"subject":"...","body":"..."}.
PROMPT;

        return $project->user->auto_mask_pii
            ? (new PiiMasker)->mask($prompt)
            : $prompt;
    }

    private function stripCodeFences(string $text): string
    {
        $text = trim($text);
        $text = preg_replace('/^```(?:json)?\s*/i', '', $text) ?? $text;
        $text = preg_replace('/\s*```$/', '', $text) ?? $text;

        return trim($text);
    }
}
