<?php

namespace App\Services\Agent\Tools;

use App\Models\Project;
use App\Services\Agent\Contracts\AgentToolInterface;
use App\Services\Agent\PiiMasker;
use InvalidArgumentException;

class GetProjectBaselineTool implements AgentToolInterface
{
    public function __construct(
        private ?PiiMasker $piiMasker = null,
    ) {
        $this->piiMasker ??= new PiiMasker;
    }

    public function name(): string
    {
        return 'get_project_baseline';
    }

    public function label(): string
    {
        return 'Membaca baseline kesepakatan proyek & konfigurasi pricing dari database';
    }

    public function declaration(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Mengambil data kesepakatan awal proyek dari database MySQL: daftar deliverable baseline, add-on yang sudah disetujui, batas revisi, tenggat waktu, budget awal, ringkasan brief, dan profil Hybrid Task-Based Pricing freelancer.',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'project_id' => [
                        'type' => 'INTEGER',
                        'description' => 'ID proyek yang sedang dianalisis.',
                    ],
                ],
                'required' => ['project_id'],
            ],
        ];
    }

    public function execute(array $arguments, array $context = []): array
    {
        /** @var Project|null $authorizedProject */
        $authorizedProject = $context['project'] ?? null;

        if (! $authorizedProject instanceof Project) {
            throw new InvalidArgumentException('Konteks proyek terotorisasi tidak tersedia untuk get_project_baseline.');
        }

        // Always scope strictly to the authorized user's project to prevent cross-project prompt injection
        $project = Project::query()
            ->with(['user', 'baselineScopeItems', 'addonScopeItems'])
            ->findOrFail($authorizedProject->id);

        $maskPii = (bool) ($context['mask_pii'] ?? false);
        $rawBrief = (string) $project->raw_brief;
        $clientEmail = (string) $project->client_email;

        if ($maskPii) {
            /** @var PiiMasker $masker */
            $masker = $context['pii_masker'] instanceof PiiMasker
                ? $context['pii_masker']
                : $this->piiMasker;

            $rawBrief = $masker->mask($rawBrief);
            $clientEmail = $masker->mask($clientEmail);
        }

        $pricingProfile = \App\Services\Pricing\PricingProfile::fromUser($project->user);
        $hourlyRate = $pricingProfile->legacyHourlyRate;
        $remainingRevisions = max(0, (int) $project->max_revisions - (int) $project->used_revisions);

        return [
            'project_id' => $project->id,
            'title' => $project->title,
            'client_name' => $project->client_name,
            'client_email' => $clientEmail,
            'status' => $project->status->value,
            'base_budget' => (int) $project->base_budget,
            'base_budget_formatted' => Project::formatRupiah((int) $project->base_budget),
            'approved_addon_total' => (int) $project->approved_addon_total,
            'total_budget' => $project->total_budget,
            'max_revisions' => (int) $project->max_revisions,
            'used_revisions' => (int) $project->used_revisions,
            'remaining_revisions' => $remainingRevisions,
            'deadline' => $project->deadline?->toDateString(),
            'raw_brief' => $rawBrief,
            'baseline_deliverables' => $project->baselineScopeItems->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'status' => $item->status->value,
            ])->values()->all(),
            'approved_addons' => $project->addonScopeItems->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'addon_fee' => (int) $item->addon_fee,
            ])->values()->all(),
            'freelancer' => [
                'name' => $project->user?->name ?? 'Freelancer',
                'profession' => $project->user?->profession ?? 'Freelancer Digital',
                'hourly_rate' => $hourlyRate,
                'hourly_rate_formatted' => Project::formatRupiah($hourlyRate),
                'pricing_profile' => $pricingProfile->toToolSummary(),
                'default_tone' => $project->user?->default_tone?->value ?? 'professional',
            ],
        ];
    }
}
