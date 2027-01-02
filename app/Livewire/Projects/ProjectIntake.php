<?php

namespace App\Livewire\Projects;

use App\DTOs\BriefAuditResult;
use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use App\Enums\ScopeItemStatus;
use App\Models\AgentLog;
use App\Models\Project;
use App\Services\Agent\AgentService;
use App\Services\Agent\Exceptions\GeminiApiException;
use App\Services\Brief\BriefParserService;
use App\Services\Brief\Exceptions\BriefParseException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

#[Title('Smart Project Intake')]
class ProjectIntake extends Component
{
    use WithFileUploads;

    public string $mode = 'paste';

    public string $briefText = '';

    /** @var TemporaryUploadedFile|null */
    public $briefPdf = null;

    public bool $maskPii = true;

    #[Locked]
    public bool $audited = false;

    public ?string $auditError = null;

    #[Locked]
    public ?string $runId = null;

    #[Locked]
    public ?string $briefFilePath = null;

    public string $title = '';

    public string $clientName = '';

    public string $clientEmail = '';

    public int $baseBudget = 0;

    public int $maxRevisions = 2;

    public ?string $deadline = null;

    public int $riskScore = 0;

    public string $riskLevel = 'safe';

    public string $auditSummary = '';

    public array $scopeItems = [];

    public array $redFlags = [];

    public function mount(): void
    {
        $this->maskPii = (bool) Auth::user()->auto_mask_pii;
    }

    public function auditWithAi(): void
    {
        $this->auditError = null;
        $this->resetAuditPreview();
        $this->resetValidation();

        if ($this->mode === 'pdf') {
            $this->validate([
                'briefPdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            ], [
                'briefPdf.required' => 'Unggah file PDF brief terlebih dahulu.',
                'briefPdf.mimes' => 'File harus berformat PDF.',
                'briefPdf.max' => 'Ukuran PDF maksimal 10 MB.',
            ]);

            try {
                $this->streamAiStatus('Mengekstrak teks dari file PDF brief…');
                $parsed = (new BriefParserService)->parse($this->briefPdf);
                $text = $parsed->text;
                $this->briefFilePath = $parsed->path;
            } catch (BriefParseException $exception) {
                $this->auditError = $exception->getMessage();

                return;
            }
        } else {
            $this->validate([
                'briefText' => ['required', 'string', 'min:30', 'max:30000'],
            ], [
                'briefText.required' => 'Paste teks chat kesepakatan terlebih dahulu.',
                'briefText.min' => 'Teks terlalu pendek untuk diaudit (minimal 30 karakter).',
                'briefText.max' => 'Teks terlalu panjang (maksimal 30.000 karakter).',
            ]);

            $text = $this->briefText;
        }

        $throttleKey = 'audit-brief:'.Auth::id();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $this->auditError = 'Terlalu banyak audit AI dalam satu menit. Tunggu sebentar lalu coba lagi.';

            return;
        }

        RateLimiter::hit($throttleKey);

        try {
            $result = (new AgentService)->auditBrief(
                Auth::user(),
                $text,
                $this->briefFilePath,
                $this->maskPii,
                fn (string $status) => $this->streamAiStatus($status),
            );
        } catch (GeminiApiException|InvalidArgumentException $exception) {
            $this->discardBriefFile();
            $this->auditError = $exception->getMessage();

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->discardBriefFile();
            $this->auditError = 'Audit gagal karena kesalahan tak terduga. Coba lagi beberapa saat.';

            return;
        }

        $this->briefText = $text;
        $this->hydrateFromAudit($result);
        $this->audited = true;
    }

    public function addScopeItem(): void
    {
        $this->scopeItems[] = ['title' => '', 'description' => ''];
    }

    public function removeScopeItem(int $index): void
    {
        unset($this->scopeItems[$index]);
        $this->scopeItems = array_values($this->scopeItems);
    }

    public function addRedFlag(): void
    {
        $this->redFlags[] = [
            'code' => 'MANUAL_FLAG',
            'severity' => 'medium',
            'title' => '',
            'explanation' => '',
            'recommendation' => '',
        ];
    }

    public function removeRedFlag(int $index): void
    {
        unset($this->redFlags[$index]);
        $this->redFlags = array_values($this->redFlags);
    }

    public function saveProject(): void
    {
        if (! $this->audited) {
            $this->addError('audit', 'Jalankan audit AI terlebih dahulu sebelum menyimpan proyek.');

            return;
        }

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'clientName' => ['required', 'string', 'max:150'],
            'clientEmail' => ['required', 'email', 'max:180'],
            'baseBudget' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'maxRevisions' => ['required', 'integer', 'between:0,99'],
            'deadline' => ['nullable', 'date'],
            'riskScore' => ['required', 'integer', 'between:0,100'],
            'auditSummary' => ['nullable', 'string', 'max:2000'],
            'scopeItems' => ['required', 'array', 'min:1'],
            'scopeItems.*.title' => ['required', 'string', 'max:200'],
            'scopeItems.*.description' => ['nullable', 'string', 'max:600'],
            'redFlags' => ['array'],
            'redFlags.*.title' => ['required', 'string', 'max:180'],
            'redFlags.*.severity' => ['required', 'in:low,medium,high'],
            'redFlags.*.explanation' => ['nullable', 'string', 'max:600'],
            'redFlags.*.recommendation' => ['nullable', 'string', 'max:600'],
        ]);

        $project = DB::transaction(function () use ($validated): Project {
            $riskLevel = RiskLevel::fromScore($validated['riskScore']);

            $project = Auth::user()->projects()->create([
                'title' => $validated['title'],
                'client_name' => $validated['clientName'],
                'client_email' => $validated['clientEmail'],
                'raw_brief' => $this->briefText,
                'brief_file_path' => $this->briefFilePath,
                'base_budget' => $validated['baseBudget'],
                'max_revisions' => $validated['maxRevisions'],
                'used_revisions' => 0,
                'deadline' => $validated['deadline'] ?: null,
                'risk_score' => $validated['riskScore'],
                'risk_level' => $riskLevel,
                'red_flags' => array_values($this->redFlags),
                'audit_summary' => $validated['auditSummary'] ?: null,
                'status' => ProjectStatus::ACTIVE,
            ]);

            foreach (array_values($this->scopeItems) as $item) {
                $project->scopeItems()->create([
                    'title' => $item['title'],
                    'description' => $item['description'] ?: null,
                    'is_addon' => false,
                    'addon_fee' => 0,
                    'status' => ScopeItemStatus::BASELINE,
                ]);
            }

            if (filled($this->runId)) {
                AgentLog::query()
                    ->where('run_id', $this->runId)
                    ->whereNull('project_id')
                    ->update(['project_id' => $project->id]);
            }

            return $project;
        });

        session()->flash('status', 'Proyek & baseline kesepakatan berhasil disimpan.');

        $this->redirectRoute('projects.show', $project);
    }

    public function render(): View
    {
        return view('livewire.projects.project-intake', [
            'riskLevels' => RiskLevel::cases(),
        ]);
    }

    private function hydrateFromAudit(BriefAuditResult $result): void
    {
        $this->runId = $result->runId;
        $this->title = $result->title;
        $this->clientName = $result->clientName;
        $this->clientEmail = $result->clientEmail;
        $this->baseBudget = $result->baseBudget;
        $this->maxRevisions = $result->maxRevisions;
        $this->deadline = $result->deadline;
        $this->riskScore = $result->riskScore;
        $this->riskLevel = $result->riskLevel->value;
        $this->auditSummary = $result->auditSummary;
        $this->briefFilePath = $result->briefFilePath;
        $this->scopeItems = array_values($result->scopeItems);
        $this->redFlags = array_values($result->redFlags);
    }

    private function resetAuditPreview(): void
    {
        $this->discardBriefFile();
        $this->audited = false;
        $this->runId = null;
        $this->title = '';
        $this->clientName = '';
        $this->clientEmail = '';
        $this->baseBudget = 0;
        $this->maxRevisions = 2;
        $this->deadline = null;
        $this->riskScore = 0;
        $this->riskLevel = 'safe';
        $this->auditSummary = '';
        $this->scopeItems = [];
        $this->redFlags = [];
    }

    private function discardBriefFile(): void
    {
        if ($this->briefFilePath === null) {
            return;
        }

        Storage::disk((string) config('sonex.storage.briefs_disk', 'local'))
            ->delete($this->briefFilePath);

        $this->briefFilePath = null;
    }

    private function streamAiStatus(string $status): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $this->stream(
            to: 'aiStatus',
            content: e($status),
            replace: true,
        );
    }
}
