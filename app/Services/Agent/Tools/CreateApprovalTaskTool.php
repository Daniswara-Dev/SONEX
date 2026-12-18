<?php

namespace App\Services\Agent\Tools;

use App\Enums\ActionStatus;
use App\Enums\ActionType;
use App\Enums\EmailTone;
use App\Models\AgentAction;
use App\Models\Project;
use App\Services\Agent\Contracts\AgentToolInterface;
use App\Services\Agent\PiiMasker;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CreateApprovalTaskTool implements AgentToolInterface
{
    public function __construct(
        private ?PiiMasker $piiMasker = null,
        private ?CalculateAddonPriceTool $priceCalculator = null,
    ) {
        $this->piiMasker ??= new PiiMasker;
        $this->priceCalculator ??= new CalculateAddonPriceTool;
    }

    public function name(): string
    {
        return 'create_approval_task';
    }

    public function label(): string
    {
        return 'Menyiapkan draf negosiasi & mengunci aksi di Approval Center (HITL)';
    }

    public function declaration(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Menyimpan rencana negosiasi scope creep dan draf invoice tambahan ke tabel agent_actions dengan status PENDING_APPROVAL, lalu menghentikan eksekusi agen hingga user menekan Approve. Panggil tool ini HANYA jika permintaan klien terdeteksi Out-of-Scope.',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'project_id' => [
                        'type' => 'INTEGER',
                        'description' => 'ID proyek yang dianalisis.',
                    ],
                    'ai_reasoning' => [
                        'type' => 'STRING',
                        'description' => 'Alasan analisis yang objektif menjelaskan mengapa permintaan klien keluar dari kesepakatan awal (baseline).',
                    ],
                    'baseline_conflicts' => [
                        'type' => 'ARRAY',
                        'description' => 'Daftar poin kesepakatan awal / pengecualian baseline yang dilanggar oleh permintaan baru.',
                        'items' => ['type' => 'STRING'],
                    ],
                    'out_of_scope_items' => [
                        'type' => 'ARRAY',
                        'description' => 'Daftar pekerjaan tambahan yang terdeteksi di luar kesepakatan awal.',
                        'items' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'title' => ['type' => 'STRING', 'description' => 'Nama pekerjaan tambahan.'],
                                'description' => ['type' => 'STRING', 'description' => 'Penjelasan singkat cakupan pekerjaan tambahan.'],
                                'baseline_conflict' => ['type' => 'STRING', 'description' => 'Perbandingan spesifik dengan kesepakatan awal.'],
                                'estimated_hours' => ['type' => 'NUMBER', 'description' => 'Estimasi jam kerja item ini.'],
                                'fee' => ['type' => 'INTEGER', 'description' => 'Biaya item dalam Rupiah penuh.'],
                            ],
                            'required' => ['title', 'description', 'baseline_conflict', 'estimated_hours'],
                        ],
                    ],
                    'estimated_hours' => [
                        'type' => 'NUMBER',
                        'description' => 'Total estimasi jam tambahan sesuai hasil calculate_addon_price.',
                    ],
                    'complexity' => [
                        'type' => 'STRING',
                        'enum' => ['low', 'medium', 'high'],
                        'description' => 'Kompleksitas pekerjaan tambahan.',
                    ],
                    'recommended_addon_fee' => [
                        'type' => 'INTEGER',
                        'description' => 'Total biaya tambahan dalam Rupiah sesuai hasil calculate_addon_price.',
                    ],
                    'email_subject' => [
                        'type' => 'STRING',
                        'description' => 'Subjek email negosiasi & addendum invoice yang profesional dalam Bahasa Indonesia.',
                    ],
                    'drafts_by_tone' => [
                        'type' => 'OBJECT',
                        'description' => 'Tiga variasi isi email negosiasi dalam Bahasa Indonesia yang merujuk kesepakatan awal, rincian tambahan, dan nominal add-on.',
                        'properties' => [
                            'friendly' => ['type' => 'STRING', 'description' => 'Nada Ramah-Santai: hangat, kolaboratif, cocok untuk klien UMKM.'],
                            'professional' => ['type' => 'STRING', 'description' => 'Nada Profesional: seimbang, sopan, terstruktur.'],
                            'firm' => ['type' => 'STRING', 'description' => 'Nada Tegas: ringkas, jelas pada batasan kontrak & penyesuaian deadline/biaya.'],
                        ],
                        'required' => ['friendly', 'professional', 'firm'],
                    ],
                    'invoice_notes' => [
                        'type' => 'STRING',
                        'description' => 'Catatan singkat termin pembayaran / penyesuaian timeline untuk dokumen PDF Invoice Addendum.',
                    ],
                ],
                'required' => [
                    'project_id',
                    'ai_reasoning',
                    'out_of_scope_items',
                    'estimated_hours',
                    'complexity',
                    'recommended_addon_fee',
                    'email_subject',
                    'drafts_by_tone',
                ],
            ],
        ];
    }

    public function execute(array $arguments, array $context = []): array
    {
        /** @var Project|null $project */
        $project = $context['project'] ?? null;
        $runId = (string) ($context['run_id'] ?? Str::uuid());
        $rawClientMessage = (string) ($context['raw_client_message'] ?? '');
        $tokenMap = is_array($context['pii_token_map'] ?? null) ? $context['pii_token_map'] : null;
        $masker = ($context['pii_masker'] ?? null) instanceof PiiMasker
            ? $context['pii_masker']
            : $this->piiMasker;
        $lastCalculation = is_array($context['last_price_calculation'] ?? null) ? $context['last_price_calculation'] : null;

        if (! $project instanceof Project) {
            throw new InvalidArgumentException('Konteks proyek tidak tersedia untuk create_approval_task.');
        }

        $project->loadMissing(['user', 'baselineScopeItems']);

        // Guarantee deterministic pricing even if LLM skipped calculate_addon_price or drifted
        if ($lastCalculation === null) {
            $lastCalculation = $this->priceCalculator->execute([
                'task_type' => $arguments['task_type'] ?? 'feature_module',
                'task_scope' => $arguments['task_scope'] ?? 'standard',
                'estimated_hours' => $arguments['estimated_hours'] ?? 4,
                'complexity' => $arguments['complexity'] ?? 'medium',
                'line_items' => $arguments['out_of_scope_items'] ?? [],
            ], ['project' => $project]);
        }

        $finalFee = (int) $lastCalculation['recommended_addon_fee'];
        $estimatedHours = (float) $lastCalculation['estimated_hours'];
        $hourlyRate = (int) $lastCalculation['hourly_rate'];
        $complexity = (string) $lastCalculation['complexity'];
        $multiplier = (float) $lastCalculation['complexity_multiplier'];

        // Restore any PII tokens locally before storing drafts
        $unmasked = $masker->unmaskRecursive($arguments, $tokenMap);

        $aiReasoning = trim((string) ($unmasked['ai_reasoning'] ?? 'Permintaan klien berada di luar daftar deliverable kesepakatan awal.'));
        $baselineConflicts = array_values(array_filter(
            is_array($unmasked['baseline_conflicts'] ?? null) ? $unmasked['baseline_conflicts'] : [],
            fn ($item) => is_string($item) && trim($item) !== ''
        ));

        $normalizedItems = $this->normalizeOutOfScopeItems(
            is_array($unmasked['out_of_scope_items'] ?? null) ? $unmasked['out_of_scope_items'] : [],
            $lastCalculation['line_items'] ?? [],
            $finalFee
        );

        $defaultTone = $project->user?->default_tone ?? EmailTone::PROFESSIONAL;
        $draftsByTone = $this->normalizeDraftsByTone(
            is_array($unmasked['drafts_by_tone'] ?? null) ? $unmasked['drafts_by_tone'] : [],
            $project,
            $finalFee
        );

        $emailSubject = trim((string) ($unmasked['email_subject'] ?? "Penyesuaian Scope & Estimasi Add-On — {$project->title}"));
        $invoiceNotes = trim((string) ($unmasked['invoice_notes'] ?? 'Pengerjaan add-on dimulai setelah persetujuan tertulis & pembayaran addendum sesuai kesepakatan.'));
        $invoiceNumber = $this->generateUniqueInvoiceNumber();

        $comparisonData = [
            'verdict' => 'OUT_OF_SCOPE',
            'baseline_summary' => [
                'title' => $project->title,
                'base_budget' => (int) $project->base_budget,
                'base_budget_formatted' => Project::formatRupiah((int) $project->base_budget),
                'max_revisions' => (int) $project->max_revisions,
                'used_revisions' => (int) $project->used_revisions,
                'deadline' => $project->deadline?->toDateString(),
                'deliverables' => $project->baselineScopeItems->map(fn ($item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'description' => $item->description,
                ])->values()->all(),
            ],
            'baseline_conflicts' => $baselineConflicts,
            'requested_items' => $normalizedItems,
        ];

        $toolPayload = [
            'email_subject' => $emailSubject,
            'email_body' => $draftsByTone[$defaultTone->value] ?? $draftsByTone[EmailTone::PROFESSIONAL->value],
            'drafts_by_tone' => $draftsByTone,
            'invoice_items' => array_map(fn (array $item) => [
                'title' => $item['title'],
                'description' => $item['description'],
                'estimated_hours' => $item['estimated_hours'],
                'fee' => $item['fee'],
            ], $normalizedItems),
            'pricing_model' => $lastCalculation['pricing_model'] ?? 'hybrid_task_based',
            'pricing_status' => $lastCalculation['pricing_status'] ?? 'calculated',
            'requires_manual_pricing' => (bool) ($lastCalculation['requires_manual_pricing'] ?? false),
            'task_type' => $lastCalculation['task_type'] ?? null,
            'task_type_label' => $lastCalculation['task_type_label'] ?? null,
            'task_scope' => $lastCalculation['task_scope'] ?? null,
            'task_scope_label' => $lastCalculation['task_scope_label'] ?? null,
            'effort_band' => $lastCalculation['effort_band'] ?? null,
            'estimated_hours' => $estimatedHours,
            'hourly_rate' => $hourlyRate,
            'complexity' => $complexity,
            'complexity_multiplier' => $multiplier,
            'context_multiplier' => $lastCalculation['context_multiplier'] ?? 1.0,
            'pricing_breakdown' => $lastCalculation['pricing_breakdown'] ?? null,
            'pricing_snapshot' => $lastCalculation['pricing_snapshot'] ?? null,
            'formula_summary' => $lastCalculation['formula_summary'] ?? null,
            'suggested_fee' => $finalFee,
            'due_date' => now()->addDays(7)->toDateString(),
            'invoice_notes' => $invoiceNotes,
            'client_name' => $project->client_name,
            'client_email' => $project->client_email,
        ];

        $action = AgentAction::query()->create([
            'project_id' => $project->id,
            'run_id' => $runId,
            'trigger_message' => $rawClientMessage,
            'action_type' => ActionType::SCOPE_CREEP_ADDON,
            'is_out_of_scope' => true,
            'ai_reasoning' => $aiReasoning,
            'comparison_data' => $comparisonData,
            'tool_payload' => $toolPayload,
            'selected_tone' => $defaultTone,
            'final_addon_fee' => $finalFee,
            'invoice_number' => $invoiceNumber,
            'status' => ActionStatus::PENDING_APPROVAL,
        ]);

        return [
            'signal' => 'STOP_FOR_APPROVAL',
            'agent_action_id' => $action->id,
            'status' => ActionStatus::PENDING_APPROVAL->value,
            'invoice_number' => $invoiceNumber,
            'final_addon_fee' => $finalFee,
            'final_addon_fee_formatted' => Project::formatRupiah($finalFee),
            'message' => 'Rencana aksi dikunci dengan status PENDING_APPROVAL. Menunggu persetujuan manusia di Approval Center.',
        ];
    }

    /**
     * Ensure itemized scope creep items sum exactly to $finalFee.
     *
     * @param  array<int, mixed>  $rawItems
     * @param  array<int, array<string, mixed>>  $calculatedLineItems
     * @return array<int, array{title: string, description: string, baseline_conflict: string, estimated_hours: float, fee: int}>
     */
    private function normalizeOutOfScopeItems(array $rawItems, array $calculatedLineItems, int $finalFee): array
    {
        $items = [];

        foreach ($rawItems as $index => $raw) {
            if (! is_array($raw) || blank($raw['title'] ?? null)) {
                continue;
            }

            $calcFee = isset($calculatedLineItems[$index]['fee'])
                ? (int) $calculatedLineItems[$index]['fee']
                : max(0, (int) ($raw['fee'] ?? 0));

            $items[] = [
                'title' => trim((string) $raw['title']),
                'description' => trim((string) ($raw['description'] ?? 'Pekerjaan tambahan di luar kesepakatan awal.')),
                'baseline_conflict' => trim((string) ($raw['baseline_conflict'] ?? 'Tidak tercantum pada daftar deliverable awal.')),
                'estimated_hours' => round(max(0.5, (float) ($raw['estimated_hours'] ?? 1)), 2),
                'fee' => $calcFee,
            ];
        }

        if ($items === []) {
            $items[] = [
                'title' => 'Pekerjaan Tambahan (Add-On Scope)',
                'description' => 'Permintaan fitur/revisi di luar kesepakatan awal proyek.',
                'baseline_conflict' => 'Berada di luar ruang lingkup baseline proyek.',
                'estimated_hours' => 1.0,
                'fee' => $finalFee,
            ];

            return $items;
        }

        // Reconcile item fees so sum strictly equals deterministic $finalFee
        $sum = array_sum(array_column($items, 'fee'));

        if ($sum !== $finalFee) {
            $totalHours = array_sum(array_column($items, 'estimated_hours'));
            $increment = max(1, (int) config('sonex.pricing.rounding_increment', 50000));
            $allocated = 0;
            $lastIndex = count($items) - 1;

            foreach ($items as $idx => &$item) {
                if ($idx === $lastIndex) {
                    $item['fee'] = max(0, $finalFee - $allocated);
                } else {
                    $ratio = $totalHours > 0 ? ($item['estimated_hours'] / $totalHours) : (1 / count($items));
                    $share = (int) (round(($finalFee * $ratio) / $increment) * $increment);
                    $share = min($share, max(0, $finalFee - $allocated));
                    $item['fee'] = $share;
                    $allocated += $share;
                }
            }
            unset($item);
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $rawDrafts
     * @return array{friendly: string, professional: string, firm: string}
     */
    private function normalizeDraftsByTone(array $rawDrafts, Project $project, int $finalFee): array
    {
        $formattedFee = Project::formatRupiah($finalFee);
        $fallbackProfessional = "Halo {$project->client_name},\n\nTerima kasih atas permintaan tambahannya untuk proyek {$project->title}. Berdasarkan kesepakatan awal kita, permintaan tersebut berada di luar ruang lingkup awal sehingga perlu dimasukkan sebagai pekerjaan add-on dengan estimasi biaya tambahan sebesar {$formattedFee}.\n\nTerlampir rincian addendum invoice untuk ditinjau. Jika sudah sesuai, kami siap segera memprosesnya.\n\nSalam,\n{$project->user?->name}";

        $professional = trim((string) ($rawDrafts['professional'] ?? '')) ?: $fallbackProfessional;
        $friendly = trim((string) ($rawDrafts['friendly'] ?? '')) ?: $professional;
        $firm = trim((string) ($rawDrafts['firm'] ?? '')) ?: $professional;

        return [
            EmailTone::FRIENDLY->value => $friendly,
            EmailTone::PROFESSIONAL->value => $professional,
            EmailTone::FIRM->value => $firm,
        ];
    }

    private function generateUniqueInvoiceNumber(): string
    {
        $datePrefix = now()->format('Ymd');

        do {
            $suffix = strtoupper(Str::random(4));
            $candidate = "INV-SNX-{$datePrefix}-{$suffix}";
        } while (AgentAction::query()->where('invoice_number', $candidate)->exists());

        return $candidate;
    }
}
