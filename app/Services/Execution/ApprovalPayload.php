<?php

namespace App\Services\Execution;

use App\Enums\EmailTone;
use App\Models\AgentAction;
use App\Models\Project;
use Illuminate\Support\Str;

/**
 * Normalisasi payload HITL yang dibuat oleh create_approval_task() pada Fase 3.
 *
 * Skema final sepenuhnya milik tim Fase 3. Kelas ini sengaja menerima beberapa
 * variasi nama key umum (email_drafts/drafts, invoice_items/items, dst.) agar
 * Approval Center tetap dapat membaca data tanpa mengunci satu bentuk payload.
 */
final class ApprovalPayload
{
    /**
     * @param  array<string, array{subject: string, body: string}>  $drafts
     * @param  array<int, array{title: string, description: string, quantity: float, estimated_hours: float, hourly_rate: int, complexity_multiplier: float, subtotal: int}>  $items
     * @param  array<string, mixed>  $comparison
     */
    public function __construct(
        public readonly EmailTone $tone,
        public readonly array $drafts,
        public readonly array $items,
        public readonly int $finalFee,
        public readonly string $invoiceNumber,
        public readonly array $comparison,
        public readonly string $notes,
        public readonly string $subject,
        public readonly string $body,
        public readonly string $scopeTitle,
        public readonly string $scopeDescription,
        public readonly float $totalHours,
        public readonly string $pricingModel = 'hybrid_task_based',
        public readonly ?array $pricingBreakdown = null,
        public readonly ?string $formulaSummary = null,
        public readonly bool $requiresManualPricing = false,
    ) {}

    public static function fromAction(AgentAction $action, array $edits = []): self
    {
        $action->loadMissing('project.user');

        $payload = is_array($action->tool_payload) ? $action->tool_payload : [];
        $execution = is_array(data_get($payload, 'execution')) ? data_get($payload, 'execution') : [];

        $selectedTone = $edits['selected_tone']
            ?? $action->selected_tone?->value
            ?? $execution['selected_tone']
            ?? EmailTone::PROFESSIONAL->value;

        $tone = $selectedTone instanceof EmailTone
            ? $selectedTone
            : (EmailTone::tryFrom((string) $selectedTone) ?? EmailTone::PROFESSIONAL);

        $drafts = self::parseDrafts($payload);
        $items = self::parseItems($payload);
        $finalFee = self::resolveFinalFee($action, $payload, $execution, $items, $edits);

        if ($items === [] && $finalFee > 0) {
            $items[] = [
                'title' => 'Add-On Scope Creep',
                'description' => 'Penyesuaian lingkup proyek di luar kesepakatan awal.',
                'quantity' => 1.0,
                'estimated_hours' => 0.0,
                'hourly_rate' => 0,
                'complexity_multiplier' => 0.0,
                'subtotal' => $finalFee,
            ];
        }

        $draft = $drafts[$tone->value]
            ?? $drafts[EmailTone::PROFESSIONAL->value]
            ?? ['subject' => '', 'body' => ''];

        $toneChangedExplicitly = array_key_exists('selected_tone', $edits)
            && ! array_key_exists('email_body', $edits);

        $subject = self::plainText(
            $edits['email_subject']
            ?? ($toneChangedExplicitly ? ($draft['subject'] ?: null) : null)
            ?? $execution['email_subject']
            ?? ($draft['subject'] ?: null)
            ?? data_get($payload, 'email_subject')
            ?? ''
        );

        $body = self::plainText(
            $edits['email_body']
            ?? ($toneChangedExplicitly ? ($draft['body'] ?: null) : null)
            ?? $execution['email_body']
            ?? ($draft['body'] ?: null)
            ?? data_get($payload, 'email_body')
            ?? ''
        );

        if ($subject === '') {
            $subject = 'Penyesuaian Lingkup Proyek — '.$action->project->title;
        }

        if ($body === '') {
            $body = self::defaultBody($action, $tone, $items, $finalFee);
        }

        $notes = self::plainText(
            $edits['invoice_notes']
            ?? $execution['notes']
            ?? data_get($payload, 'invoice_notes')
            ?? data_get($payload, 'notes')
            ?? data_get($payload, 'invoice.notes')
            ?? ''
        );

        $invoiceNumber = trim((string) (
            $action->invoice_number
            ?: ($execution['invoice_number'] ?? null)
            ?: data_get($payload, 'invoice_number')
            ?: data_get($payload, 'invoice.number')
            ?: ''
        ));

        if ($invoiceNumber === '') {
            $invoiceNumber = sprintf('INV-%s-%04d', now()->format('Ymd'), $action->getKey());
        }

        $comparison = self::firstArray([
            is_array($action->comparison_data) ? $action->comparison_data : null,
            data_get($payload, 'comparison_data'),
            data_get($payload, 'comparison'),
        ]);

        if ($comparison === []) {
            $scalarComparison = data_get($payload, 'comparison_data')
                ?? data_get($payload, 'comparison');

            if (is_string($scalarComparison) && $scalarComparison !== '') {
                $comparison = ['ringkasan' => $scalarComparison];
            }
        }

        $comparison = self::normalizeComparison($comparison, $action);

        $pricingModel = (string) (data_get($payload, 'pricing_model')
            ?? (data_get($payload, 'pricing_breakdown') ? 'hybrid_task_based' : 'legacy_effort_fallback'));
        $pricingBreakdown = is_array(data_get($payload, 'pricing_breakdown'))
            ? data_get($payload, 'pricing_breakdown')
            : null;
        $formulaSummary = is_string(data_get($payload, 'formula_summary'))
            ? trim((string) data_get($payload, 'formula_summary'))
            : null;
        $requiresManualPricing = (bool) data_get($payload, 'requires_manual_pricing', false);

        return new self(
            tone: $tone,
            drafts: $drafts,
            items: $items,
            finalFee: $finalFee,
            invoiceNumber: $invoiceNumber,
            comparison: $comparison,
            notes: $notes,
            subject: $subject,
            body: $body,
            scopeTitle: self::scopeTitle($items, $action),
            scopeDescription: self::scopeDescription($items, $action, $notes),
            totalHours: self::totalHours($items),
            pricingModel: $pricingModel,
            pricingBreakdown: $pricingBreakdown,
            formulaSummary: $formulaSummary !== '' ? $formulaSummary : null,
            requiresManualPricing: $requiresManualPricing,
        );
    }

    /**
     * @return array{subject: string, body: string}
     */
    public function draftFor(EmailTone $tone): array
    {
        return $this->drafts[$tone->value]
            ?? $this->drafts[EmailTone::PROFESSIONAL->value]
            ?? ['subject' => '', 'body' => ''];
    }

    /**
     * Simpan hasil edit manusia sebagai snapshot eksekusi di dalam tool_payload.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function applyToPayload(array $payload): array
    {
        $payload['final_addon_fee'] = $this->finalFee;
        $payload['requires_manual_pricing'] = false;
        if (($payload['pricing_status'] ?? null) === 'needs_manual_quote') {
            $payload['pricing_status'] = 'manual_quote_approved';
        }
        $payload['execution'] = [
            'selected_tone' => $this->tone->value,
            'email_subject' => $this->subject,
            'email_body' => $this->body,
            'final_addon_fee' => $this->finalFee,
            'notes' => $this->notes,
            'invoice_number' => $this->invoiceNumber,
            'pricing_model' => $this->pricingModel,
            'pricing_breakdown' => $this->pricingBreakdown,
            'formula_summary' => $this->formulaSummary,
            'approved_at' => now()->toIso8601String(),
        ];

        return $payload;
    }

    public function fileSafeInvoiceNumber(): string
    {
        $safe = preg_replace('/[^A-Za-z0-9\-_]/', '-', $this->invoiceNumber) ?: 'invoice';

        return trim($safe, '-_') ?: 'invoice';
    }

    public function formattedTotal(): string
    {
        return Project::formatRupiah($this->finalFee);
    }

    public function comparisonJson(): string
    {
        return json_encode(
            $this->comparison,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ) ?: '{}';
    }

    /**
     * @return array<int, array{title: string, description: string, quantity: float, estimated_hours: float, hourly_rate: int, complexity_multiplier: float, subtotal: int}>
     */
    private static function parseItems(array $payload): array
    {
        $raw = self::firstArray([
            data_get($payload, 'invoice_items'),
            data_get($payload, 'line_items'),
            data_get($payload, 'invoice.items'),
            data_get($payload, 'items'),
        ]);

        if ($raw === []) {
            return [];
        }

        $items = [];

        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = trim((string) (
                $item['title']
                ?? $item['name']
                ?? $item['item']
                ?? $item['deliverable']
                ?? ''
            ));

            if ($title === '') {
                continue;
            }

            $quantity = self::toFloat($item['quantity'] ?? $item['qty'] ?? 1);
            $hours = self::toFloat($item['estimated_hours'] ?? $item['hours'] ?? $item['duration_hours'] ?? 0);
            $rate = self::toInt($item['hourly_rate'] ?? $item['rate'] ?? data_get($payload, 'hourly_rate') ?? 0);
            $multiplier = self::toFloat($item['complexity_multiplier'] ?? $item['multiplier'] ?? data_get($payload, 'complexity_multiplier') ?? 0);
            $subtotal = self::toInt(
                $item['subtotal']
                ?? $item['amount']
                ?? $item['fee']
                ?? $item['total']
                ?? $item['price']
                ?? 0
            );

            if ($subtotal <= 0 && $hours > 0 && $rate > 0) {
                $subtotal = (int) round($hours * $rate * ($multiplier > 0 ? $multiplier : 1));
            }

            if ($subtotal <= 0 && $quantity > 0) {
                $unitPrice = self::toInt($item['unit_price'] ?? 0);
                if ($unitPrice > 0) {
                    $subtotal = (int) round($quantity * $unitPrice);
                }
            }

            $items[] = [
                'title' => $title,
                'description' => trim((string) ($item['description'] ?? $item['detail'] ?? $item['notes'] ?? '')),
                'quantity' => $quantity > 0 ? $quantity : 1.0,
                'estimated_hours' => $hours,
                'hourly_rate' => $rate,
                'complexity_multiplier' => $multiplier,
                'subtotal' => max(0, $subtotal),
            ];
        }

        return $items;
    }

    /**
     * @return array<string, array{subject: string, body: string}>
     */
    private static function parseDrafts(array $payload): array
    {
        $topLevelSubject = self::plainText(data_get($payload, 'email_subject') ?? '');

        $raw = self::firstArray([
            data_get($payload, 'drafts_by_tone'),
            data_get($payload, 'email_drafts'),
            data_get($payload, 'drafts'),
            data_get($payload, 'email_variants'),
            data_get($payload, 'emails'),
            data_get($payload, 'email.drafts'),
        ]);

        if ($raw === []) {
            return [];
        }

        $drafts = [];

        // Bentuk asosiatif: ['friendly' => '...' | ['subject' => ..., 'body' => ...], ...]
        foreach (EmailTone::cases() as $tone) {
            $candidate = $raw[$tone->value] ?? null;
            if ($candidate !== null) {
                $normalized = self::normalizeDraft($candidate);
                if ($normalized['subject'] === '' && $topLevelSubject !== '') {
                    $normalized['subject'] = $topLevelSubject;
                }
                $drafts[$tone->value] = $normalized;
            }
        }

        // Bentuk list: [['tone' => 'professional', 'subject' => ..., 'body' => ...], ...]
        foreach ($raw as $key => $candidate) {
            if (! is_array($candidate)) {
                continue;
            }

            $toneValue = $candidate['tone']
                ?? $candidate['style']
                ?? $candidate['key']
                ?? (is_string($key) ? $key : null);

            $tone = EmailTone::tryFrom((string) $toneValue);

            if ($tone && ! isset($drafts[$tone->value])) {
                $drafts[$tone->value] = self::normalizeDraft($candidate);
            }
        }

        // Bentuk satu draf tunggal: ['subject' => ..., 'body' => ...]
        if ($drafts === [] && (isset($raw['subject']) || isset($raw['body']))) {
            $drafts[EmailTone::PROFESSIONAL->value] = self::normalizeDraft($raw);
        }

        return $drafts;
    }

    /**
     * @return array{subject: string, body: string}
     */
    private static function normalizeDraft(mixed $candidate): array
    {
        if (is_string($candidate)) {
            return ['subject' => '', 'body' => self::plainText($candidate)];
        }

        if (! is_array($candidate)) {
            return ['subject' => '', 'body' => ''];
        }

        return [
            'subject' => self::plainText($candidate['subject'] ?? $candidate['title'] ?? ''),
            'body' => self::plainText($candidate['body'] ?? $candidate['content'] ?? $candidate['message'] ?? ''),
        ];
    }

    private static function resolveFinalFee(
        AgentAction $action,
        array $payload,
        array $execution,
        array $items,
        array $edits,
    ): int {
        // Guardrail Manual Pricing: jika aksi menunggu input harga manual dan belum ada
        // nominal eksplisit dari freelancer maupun snapshot eksekusi, kembalikan 0 agar
        // tidak pernah jatuh ke fallback field lama.
        if (
            (bool) data_get($payload, 'requires_manual_pricing', false)
            && ! array_key_exists('final_addon_fee', $edits)
            && ! isset($execution['final_addon_fee'])
            && (int) $action->final_addon_fee <= 0
        ) {
            return 0;
        }

        $candidates = [
            array_key_exists('final_addon_fee', $edits) ? $edits['final_addon_fee'] : null,
            $execution['final_addon_fee'] ?? null,
            $action->final_addon_fee ?: null,
            data_get($payload, 'pricing.final_addon_fee'),
            data_get($payload, 'final_addon_fee'),
            data_get($payload, 'suggested_fee'),
            data_get($payload, 'pricing.total'),
            data_get($payload, 'invoice.total'),
            data_get($payload, 'total'),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === null || $candidate === '' || ! is_numeric($candidate)) {
                continue;
            }

            return max(0, (int) round((float) $candidate));
        }

        return max(0, (int) array_sum(array_column($items, 'subtotal')));
    }

    private static function scopeTitle(array $items, AgentAction $action): string
    {
        $count = count($items);

        if ($count === 1) {
            $title = 'Add-On: '.$items[0]['title'];
        } elseif ($count > 1) {
            $title = 'Add-On Scope Creep: '.$items[0]['title'].' (+'.($count - 1).' item)';
        } else {
            $title = 'Add-On Scope Creep — '.$action->project->title;
        }

        return Str::limit($title, 200, '');
    }

    private static function scopeDescription(array $items, AgentAction $action, string $notes): string
    {
        $lines = [];

        if (filled($action->trigger_message)) {
            $lines[] = 'Permintaan klien: '.$action->trigger_message;
        }

        foreach ($items as $item) {
            $line = '- '.$item['title'];

            if ($item['description'] !== '') {
                $line .= ': '.$item['description'];
            }

            $lines[] = $line;
        }

        if ($notes !== '') {
            $lines[] = 'Catatan: '.$notes;
        }

        return $lines === []
            ? 'Add-on tambahan di luar baseline proyek.'
            : implode("\n", $lines);
    }

    private static function totalHours(array $items): float
    {
        return round((float) array_sum(array_column($items, 'estimated_hours')), 2);
    }

    private static function defaultBody(AgentAction $action, EmailTone $tone, array $items, int $finalFee): string
    {
        $project = $action->project;
        $freelancer = $project->user;

        $itemLines = collect($items)
            ->map(fn (array $item) => '- '.$item['title']
                .($item['subtotal'] > 0 ? ' ('.Project::formatRupiah($item['subtotal']).')' : ''))
            ->implode("\n");

        $toneOpening = match ($tone) {
            EmailTone::FRIENDLY => 'Semoga semuanya lancar ya. Terima kasih sudah mempercayakan proyek ini kepada kami.',
            EmailTone::FIRM => 'Kami perlu menegaskan batas lingkup kerja sesuai kesepakatan awal proyek.',
            default => 'Terima kasih atas komunikasi dan kepercayaan Anda selama proyek ini berjalan.',
        };

        $finalFeeFormatted = Project::formatRupiah($finalFee);

        return trim(<<<TEXT
Halo {$project->client_name},

{$toneOpening}

Setelah permintaan terbaru dibandingkan dengan kesepakatan awal proyek "{$project->title}", ada pekerjaan tambahan yang berada di luar lingkup awal:

{$itemLines}

Sebagai penyesuaian, total biaya add-on yang kami tawarkan adalah {$finalFeeFormatted}. Rincian lengkap dan invoice terlampir dalam email ini.

Apabila Anda setuju dengan penyesuaian ini, silakan balas email untuk konfirmasi. Pekerjaan tambahan akan dijadwalkan setelah konfirmasi diterima.

Salam,
{$freelancer->name}
{$freelancer->profession}
TEXT);
    }

    private static function plainText(mixed $value): string
    {
        if ($value === null || is_array($value) || (is_object($value) && ! ($value instanceof \Stringable))) {
            return '';
        }

        $text = (string) $value;
        $text = str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], "\n", $text);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/\r\n|\r/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    private static function toInt(mixed $value): int
    {
        return is_numeric($value) ? (int) round((float) $value) : 0;
    }

    private static function toFloat(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    /**
     * Normalize comparison_data from Phase 3 (baseline_summary/requested_items) and Phase 4
     * (agreed_scope/new_request/reasoning) so modal & regenerator render both seamlessly.
     *
     * @param  array<string, mixed>  $comparison
     * @return array<string, mixed>
     */
    private static function normalizeComparison(array $comparison, AgentAction $action): array
    {
        if (! isset($comparison['agreed_scope']) && is_array(data_get($comparison, 'baseline_summary.deliverables'))) {
            $agreed = [];

            foreach ((array) data_get($comparison, 'baseline_summary.deliverables') as $item) {
                if (is_array($item) && filled($item['title'] ?? null)) {
                    $line = trim((string) $item['title']);
                    $desc = trim((string) ($item['description'] ?? ''));
                    $agreed[] = $desc !== '' ? "{$line} — {$desc}" : $line;
                }
            }

            foreach ((array) data_get($comparison, 'baseline_conflicts', []) as $conflict) {
                if (is_string($conflict) && trim($conflict) !== '') {
                    $agreed[] = 'Batasan: '.trim($conflict);
                }
            }

            if ($agreed !== []) {
                $comparison['agreed_scope'] = $agreed;
            }
        }

        if (! isset($comparison['new_request']) && filled($action->trigger_message)) {
            $comparison['new_request'] = (string) $action->trigger_message;
        }

        if (! isset($comparison['reasoning']) && filled($action->ai_reasoning)) {
            $comparison['reasoning'] = (string) $action->ai_reasoning;
        }

        return $comparison;
    }

    /**
     * Ambil array non-kosong pertama dari beberapa kandidat key payload.
     *
     * @param  array<int, mixed>  $candidates
     * @return array<mixed>
     */
    private static function firstArray(array $candidates): array
    {
        foreach ($candidates as $candidate) {
            if (is_array($candidate) && $candidate !== []) {
                return $candidate;
            }
        }

        return [];
    }
}
