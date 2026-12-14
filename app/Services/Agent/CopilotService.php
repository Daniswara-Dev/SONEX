<?php

namespace App\Services\Agent;

use App\Models\CopilotMessage;
use App\Models\Project;
use App\Models\User;
use App\Services\Agent\Tools\CalculateAddonPriceTool;
use App\Services\Agent\Tools\GetProjectBaselineTool;
use App\Services\Agent\Tools\GetWorkspaceSummaryTool;
use InvalidArgumentException;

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

    /**
     * Interactive multi-turn conversation between the authenticated freelancer and SONEX AI Copilot.
     * Strictly on-demand (never runs automatically on client chat messages).
     */
    public function ask(
        User $user,
        string $question,
        ?Project $project = null,
        ?bool $maskPii = null,
    ): CopilotMessage {
        $trimmedQuestion = trim($question);

        if ($trimmedQuestion === '') {
            throw new InvalidArgumentException('Tulis pertanyaan atau instruksi untuk SONEX AI terlebih dahulu.');
        }

        if ($project !== null && (int) $project->user_id !== (int) $user->id) {
            throw new InvalidArgumentException('Anda tidak berhak mengakses konteks proyek ini.');
        }

        $this->geminiClient->ensureConfigured();

        $shouldMask = $maskPii ?? (bool) $user->auto_mask_pii;
        $masker = new PiiMasker;

        // Load recent conversation history for natural multi-turn context
        $history = CopilotMessage::query()
            ->where('user_id', $user->id)
            ->when(
                $project !== null,
                fn ($q) => $q->where('project_id', $project->id),
                fn ($q) => $q->whereNull('project_id')
            )
            ->latest('id')
            ->limit(10)
            ->get()
            ->reverse()
            ->values();

        CopilotMessage::query()->create([
            'user_id' => $user->id,
            'project_id' => $project?->id,
            'role' => 'user',
            'content' => $trimmedQuestion,
            'created_at' => now(),
        ]);

        $contents = [];

        foreach ($history as $past) {
            $text = $shouldMask ? $masker->mask((string) $past->content) : (string) $past->content;
            $contents[] = [
                'role' => $past->role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $text]],
            ];
        }

        $promptText = $shouldMask ? $masker->mask($trimmedQuestion) : $trimmedQuestion;
        if ($project !== null) {
            $promptText = "[Konteks Proyek Aktif: ID {$project->id} — \"{$project->title}\"]\n\n".$promptText;
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $promptText]],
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
            $response = $this->geminiClient->generateContent(
                systemInstruction: $systemInstruction,
                contents: $contents,
                functionDeclarations: $declarations,
                generationConfig: ['temperature' => 0.35],
            );

            $contents[] = $response['candidate_content'];
            $functionCalls = $response['function_calls'];

            if ($functionCalls === []) {
                $finalReply = $shouldMask ? $masker->unmask($response['text']) : $response['text'];
                break;
            }

            $responseParts = [];

            foreach ($functionCalls as $call) {
                $toolName = $call['name'];
                $toolArgs = $call['args'];
                $callId = $call['id'] ?? null;

                if (! $registry->has($toolName)) {
                    $errPayload = [
                        'name' => $toolName,
                        'response' => ['error' => "Tool [{$toolName}] tidak diizinkan dalam mode diskusi Copilot."],
                    ];
                    if (is_string($callId) && $callId !== '') {
                        $errPayload['id'] = $callId;
                    }
                    $responseParts[] = ['functionResponse' => $errPayload];
                    continue;
                }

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

        $finalReply = trim($finalReply);
        if ($finalReply === '') {
            $finalReply = 'Saya sudah memeriksa data proyek Anda. Silakan beri detail lebih spesifik agar saya dapat menyusun saran atau perhitungan yang tepat.';
        }

        return CopilotMessage::query()->create([
            'user_id' => $user->id,
            'project_id' => $project?->id,
            'role' => 'assistant',
            'content' => $finalReply,
            'tool_calls' => $invokedTools === [] ? null : array_values(array_unique($invokedTools)),
            'created_at' => now(),
        ]);
    }

    private function systemInstruction(User $user, ?Project $project): string
    {
        $projectNote = $project !== null
            ? "Saat ini Anda sedang mendampingi proyek ID {$project->id} (\"{$project->title}\"). Panggil `get_project_baseline` dengan project_id = {$project->id} bila butuh detail deliverable, revisi, budget, atau brief proyek ini."
            : 'Saat ini Anda berada di mode Workspace Global. Panggil `get_workspace_summary` bila user bertanya tentang daftar proyek, deadline, risiko, atau pendapatan.';

        return <<<INSTRUCTION
Anda adalah SONEX AI Copilot — asisten manajer bisnis interaktif pribadi untuk freelancer & kreator digital Indonesia ({$user->name}).

{$projectNote}

ATURAN KERJA:
1. Selalu gunakan data nyata dari tool (`get_workspace_summary`, `get_project_baseline`, `calculate_addon_price`) sebelum menjawab pertanyaan soal proyek, tenggat, revisi, red flags, atau simulasi harga. Jangan mengarang angka tarif sendiri; panggil `calculate_addon_price` untuk menghitung estimasi biaya tambahan.
2. Jika freelancer meminta draf balasan chat untuk klien, tulis draf yang natural, sopan, siap dikirim di chat, dan selaras dengan kesepakatan proyek.
3. Anda TIDAK memiliki akses untuk mengirim email atau menerbitkan PDF invoice secara langsung. Jika ada scope creep yang perlu ditagih resmi dengan PDF invoice + email, arahkan freelancer menekan tombol "Cek Scope AI" pada pesan klien lalu menyetujuinya di Approval Center (Human-in-the-Loop).
4. Jawab ringkas, praktis, terstruktur, dan menggunakan Bahasa Indonesia yang ramah serta profesional.
INSTRUCTION;
    }
}
