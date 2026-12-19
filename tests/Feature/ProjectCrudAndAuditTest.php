<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Enums\ActionType;
use App\Enums\EmailTone;
use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use App\Livewire\Projects\ProjectIndex;
use App\Livewire\Projects\ProjectIntake;
use App\Livewire\Projects\ProjectShow;
use App\Models\AgentAction;
use App\Models\AgentLog;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\ScopeItem;
use App\Models\User;
use App\Services\Brief\BriefParserService;
use App\Services\Brief\Exceptions\BriefParseException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectCrudAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['sonex.gemini.api_key' => 'test-gemini-key']);
    }

    public function test_user_can_audit_pasted_brief_with_pii_masking_and_save_baseline(): void
    {
        $user = User::factory()->create(['auto_mask_pii' => true]);

        $this->fakeGemini($this->auditPayload());

        $component = Livewire::actingAs($user)
            ->test(ProjectIntake::class)
            ->set('briefText', 'Kesepakatan Landing Page: nilai Rp2.000.000, DP 50%. Hubungi budi.kopi@example.com atau WA 0812-3456-7890. Revisi maksimal 2 kali, deadline 14 hari.')
            ->set('maskPii', true)
            ->call('auditWithAi')
            ->assertHasNoErrors()
            ->assertSet('audited', true)
            ->assertSet('title', 'Landing Page UMKM — Kopi Nusantara')
            ->assertSet('riskScore', 78)
            ->assertSet('riskLevel', RiskLevel::HIGH_RISK->value)
            ->assertSet('clientEmail', 'budi.kopi@example.com');

        $this->assertIsString($component->get('runId'));

        $component->call('saveProject')->assertHasNoErrors();

        $project = Project::query()->firstOrFail();

        $this->assertSame($user->id, $project->user_id);
        $this->assertSame('budi.kopi@example.com', $project->client_email);
        $this->assertSame(2000000, $project->base_budget);
        $this->assertSame(78, $project->risk_score);
        $this->assertSame(RiskLevel::HIGH_RISK, $project->risk_level);
        $this->assertSame(ProjectStatus::ACTIVE, $project->status);
        $this->assertCount(2, $project->red_flags);
        $this->assertSame(2, $project->scopeItems()->count());
        $this->assertSame(0, $project->scopeItems()->where('is_addon', true)->count());
        $this->assertSame('Budi Santoso (Kopi Nusantara)', $project->client_name);

        $this->assertDatabaseHas('agent_logs', ['run_id' => $component->get('runId'), 'step_name' => 'audit_normalized']);
        $this->assertGreaterThanOrEqual(4, AgentLog::query()->where('run_id', $component->get('runId'))->count());

        Http::assertSent(function ($request): bool {
            $body = $request->body();

            return str_contains($body, '[EMAIL_1]')
                && str_contains($body, '[PHONE_1]')
                && ! str_contains($body, 'budi.kopi@example.com')
                && ! str_contains($body, '0812-3456-7890');
        });
    }

    public function test_user_can_upload_pdf_brief_and_extract_text_before_audit(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['auto_mask_pii' => false]);
        $this->fakeGemini($this->auditPayload());

        $pdf = Pdf::loadHTML(
            '<h1>Kesepakatan Proyek Landing Page</h1>'
            .'<p>Nilai kontrak Rp2.000.000 dengan DP 50 persen di awal.</p>'
            .'<p>Ruang lingkup satu halaman landing page, revisi maksimal dua kali, deadline empat belas hari.</p>'
        )->output();

        $file = UploadedFile::fake()->createWithContent('brief-kopi.pdf', $pdf);

        Livewire::actingAs($user)
            ->test(ProjectIntake::class)
            ->set('mode', 'pdf')
            ->set('briefPdf', $file)
            ->call('auditWithAi')
            ->assertHasNoErrors()
            ->assertSet('audited', true)
            ->call('saveProject')
            ->assertHasNoErrors();

        $project = Project::query()->firstOrFail();

        $this->assertNotNull($project->brief_file_path);
        $this->assertTrue(Storage::disk('local')->exists($project->brief_file_path));
        $this->assertStringContainsString('Kesepakatan Proyek Landing Page', $project->raw_brief);
        $this->assertStringContainsString('DP 50 persen', $project->raw_brief);
    }

    public function test_pdf_text_is_capped_before_audit_and_saved(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['auto_mask_pii' => false]);
        $this->fakeGemini($this->auditPayload());

        $longText = str_repeat('Kesepakatan proyek desain dengan revisi terbatas dan deadline jelas. ', 800);
        $pdf = Pdf::loadHTML('<p>'.$longText.'</p>')->output();

        Livewire::actingAs($user)
            ->test(ProjectIntake::class)
            ->set('mode', 'pdf')
            ->set('briefPdf', UploadedFile::fake()->createWithContent('brief-panjang.pdf', $pdf))
            ->call('auditWithAi')
            ->assertHasNoErrors()
            ->assertSet('audited', true)
            ->call('saveProject')
            ->assertHasNoErrors();

        $project = Project::query()->firstOrFail();

        $this->assertSame(30000, mb_strlen($project->raw_brief));
    }

    public function test_failed_audit_deletes_uploaded_pdf_file(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();

        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response(['error' => ['message' => 'invalid api key']], 400),
        ]);

        $pdf = Pdf::loadHTML('<p>'.str_repeat('Kesepakatan proyek desain dengan revisi terbatas. ', 20).'</p>')->output();

        Livewire::actingAs($user)
            ->test(ProjectIntake::class)
            ->set('mode', 'pdf')
            ->set('briefPdf', UploadedFile::fake()->createWithContent('brief-gagal.pdf', $pdf))
            ->call('auditWithAi')
            ->assertSet('audited', false);

        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_unreadable_pdf_returns_safe_message_and_removes_file(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->createWithContent('rusak.pdf', 'bukan file pdf');

        try {
            (new BriefParserService)->parse($file);
            $this->fail('Expected BriefParseException for an unreadable PDF.');
        } catch (BriefParseException $exception) {
            $this->assertSame(
                'File PDF tidak dapat dibaca. Pastikan file tidak rusak atau terenkripsi.',
                $exception->getMessage(),
            );
        }

        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_audit_failure_is_reported_and_never_saves_a_project(): void
    {
        $user = User::factory()->create();

        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response(['error' => ['message' => 'invalid api key']], 400),
        ]);

        $component = Livewire::actingAs($user)
            ->test(ProjectIntake::class)
            ->set('briefText', 'Kesepakatan proyek desain logo dengan nilai lima ratus ribu rupiah dan dua kali revisi.')
            ->call('auditWithAi')
            ->assertSet('audited', false);

        $this->assertNotNull($component->get('auditError'));
        $this->assertSame(0, Project::query()->count());
        $this->assertDatabaseHas('agent_logs', ['step_name' => 'gemini_failed', 'status' => 'failed']);
    }

    public function test_audit_requires_brief_text(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ProjectIntake::class)
            ->call('auditWithAi')
            ->assertHasErrors(['briefText' => 'required']);
    }

    public function test_ai_audit_is_rate_limited_per_user(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 10; $i++) {
            RateLimiter::hit('audit-brief:'.$user->id);
        }

        $component = Livewire::actingAs($user)
            ->test(ProjectIntake::class)
            ->set('briefText', 'Kesepakatan proyek desain logo dengan nilai lima ratus ribu rupiah dan dua kali revisi.')
            ->call('auditWithAi')
            ->assertSet('audited', false);

        $this->assertNotNull($component->get('auditError'));
        Http::assertNothingSent();
    }

    public function test_guest_and_non_owner_cannot_access_project_detail(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = $this->makeProject($owner);

        $this->get(route('projects.show', $project))->assertRedirect(route('login'));

        $this->actingAs($other)
            ->get(route('projects.show', $project))
            ->assertForbidden();
    }

    public function test_project_index_filters_by_search_risk_and_status(): void
    {
        $user = User::factory()->create();

        $this->makeProject($user, ['title' => 'Landing Page Kopi Nusantara', 'risk_score' => 10, 'risk_level' => RiskLevel::SAFE]);
        $this->makeProject($user, ['title' => 'Kampanye Video GlowSkin', 'risk_score' => 80, 'risk_level' => RiskLevel::HIGH_RISK]);
        $this->makeProject($user, ['title' => 'Desain Logo Lama', 'status' => ProjectStatus::COMPLETED, 'risk_score' => 5, 'risk_level' => RiskLevel::SAFE]);

        Livewire::actingAs($user)
            ->test(ProjectIndex::class)
            ->assertSee('Landing Page Kopi Nusantara')
            ->assertSee('Kampanye Video GlowSkin')
            ->set('riskLevel', RiskLevel::HIGH_RISK->value)
            ->assertSee('Kampanye Video GlowSkin')
            ->assertDontSee('Landing Page Kopi Nusantara')
            ->set('riskLevel', '')
            ->set('search', 'Kopi')
            ->assertSee('Landing Page Kopi Nusantara')
            ->assertDontSee('Kampanye Video GlowSkin')
            ->set('search', '')
            ->set('status', ProjectStatus::COMPLETED->value)
            ->assertSee('Desain Logo Lama')
            ->assertDontSee('Landing Page Kopi Nusantara')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('status', '')
            ->assertSet('riskLevel', '');
    }

    public function test_user_can_manage_baseline_scope_items_and_revision_counter(): void
    {
        $user = User::factory()->create();
        $project = $this->makeProject($user, ['max_revisions' => 2, 'used_revisions' => 0]);

        $component = Livewire::actingAs($user)
            ->test(ProjectShow::class, ['project' => $project])
            ->call('adjustRevisions', 1)
            ->call('adjustRevisions', 1)
            ->call('adjustRevisions', 1)
            ->call('adjustRevisions', -1);

        $this->assertSame(1, $project->fresh()->used_revisions);

        $component
            ->set('scopeForm.title', 'Desain Halaman About')
            ->set('scopeForm.description', 'Satu halaman statis.')
            ->call('saveScopeItem')
            ->assertHasNoErrors();

        $item = ScopeItem::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertSame('Desain Halaman About', $item->title);
        $this->assertFalse($item->is_addon);

        $component
            ->call('startEditScopeItem', $item->id)
            ->assertSet('scopeForm.title', 'Desain Halaman About')
            ->set('scopeForm.title', 'Desain Halaman Tentang Kami')
            ->call('saveScopeItem')
            ->assertHasNoErrors();

        $this->assertSame('Desain Halaman Tentang Kami', $item->fresh()->title);

        $component
            ->set('scopeForm.title', 'Optimasi Kecepatan Halaman')
            ->call('saveScopeItem')
            ->assertHasNoErrors();

        $second = ScopeItem::query()->where('project_id', $project->id)->whereKeyNot($item->id)->firstOrFail();

        $component->call('deleteScopeItem', $second->id);

        $this->assertSame(1, ScopeItem::query()->where('project_id', $project->id)->count());

        $component->call('deleteScopeItem', $item->id)->assertHasErrors(['scopeDelete']);

        $this->assertSame(1, ScopeItem::query()->where('project_id', $project->id)->count());
    }

    public function test_user_can_update_project_data_from_detail_page(): void
    {
        $user = User::factory()->create();
        $project = $this->makeProject($user);

        Livewire::actingAs($user)
            ->test(ProjectShow::class, ['project' => $project])
            ->set('title', 'Landing Page Revisi Kontrak')
            ->set('clientName', 'Nadia Putri')
            ->set('clientEmail', 'nadia@example.com')
            ->set('baseBudget', 2500000)
            ->set('maxRevisions', 3)
            ->set('riskScore', 45)
            ->set('status', ProjectStatus::COMPLETED->value)
            ->set('deadline', '2027-01-31')
            ->set('auditSummary', 'Kontrak diperbarui setelah negosiasi.')
            ->call('saveProject')
            ->assertHasNoErrors();

        $project->refresh();

        $this->assertSame('Landing Page Revisi Kontrak', $project->title);
        $this->assertSame('Nadia Putri', $project->client_name);
        $this->assertSame(2500000, $project->base_budget);
        $this->assertSame(3, $project->max_revisions);
        $this->assertSame(45, $project->risk_score);
        $this->assertSame(RiskLevel::WARNING, $project->risk_level);
        $this->assertSame(ProjectStatus::COMPLETED, $project->status);
        $this->assertSame('2027-01-31', $project->deadline->toDateString());
    }

    public function test_failed_second_audit_resets_previous_audit_state_and_blocks_saving_stale_data(): void
    {
        $user = User::factory()->create();

        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [['text' => json_encode($this->auditPayload(), JSON_UNESCAPED_UNICODE)]],
                        ],
                        'finishReason' => 'STOP',
                    ]],
                ], 200)
                ->push(['error' => ['message' => 'Invalid request']], 400),
        ]);

        Livewire::actingAs($user)
            ->test(ProjectIntake::class)
            ->set('briefText', 'Kesepakatan awal proyek pertama senilai Rp2.000.000 dengan revisi 2x dan deadline 14 hari.')
            ->call('auditWithAi')
            ->assertSet('audited', true)
            ->set('briefText', 'Kesepakatan proyek kedua yang sama sekali berbeda dan gagal diaudit oleh Gemini API.')
            ->call('auditWithAi')
            ->assertSet('audited', false)
            ->assertSet('title', '')
            ->call('saveProject')
            ->assertHasErrors(['audit']);

        $this->assertSame(0, Project::query()->count());
    }

    public function test_audit_restores_original_masked_email_when_gemini_hallucinates_domain(): void
    {
        $user = User::factory()->create(['auto_mask_pii' => true]);

        $payload = $this->auditPayload();
        // Simulasi temuan #16: Gemini mengarang domain .com padahal brief asli memakai .id
        $payload['client_email'] = 'rani@larasatiwedding.com';

        $this->fakeGemini($payload);

        $result = (new \App\Services\Agent\AgentService)->auditBrief(
            $user,
            'Brief Landing Page Larasati Wedding. Email klien: rani@larasatiwedding.id. Budget Rp3.000.000, maksimal 2x revisi.',
            null,
            true,
        );

        Http::assertSent(function ($request): bool {
            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE) ?: '';

            return ! str_contains($body, 'rani@larasatiwedding.id')
                && str_contains($body, '[EMAIL_1]');
        });

        $this->assertSame('rani@larasatiwedding.id', $result->clientEmail);
    }

    public function test_audit_clears_hallucinated_email_when_multiple_masked_emails_exist(): void
    {
        $user = User::factory()->create(['auto_mask_pii' => true]);

        $payload = $this->auditPayload();
        $payload['client_email'] = 'karangan@wrongdomain.com';

        $this->fakeGemini($payload);

        $result = (new \App\Services\Agent\AgentService)->auditBrief(
            $user,
            'Brief Larasati Wedding. PIC: rani@larasatiwedding.id, Finance: finance@larasatiwedding.id. Budget Rp3.000.000.',
            null,
            true,
        );

        $this->assertSame('', $result->clientEmail);
    }

    public function test_audit_prompt_instructs_unpriced_future_scope_red_flag_and_links_logs_on_save(): void
    {
        $user = User::factory()->create(['auto_mask_pii' => true]);

        $payload = $this->auditPayload();
        $payload['client_email'] = '[EMAIL_1]';
        $payload['risk_score'] = 0;
        $payload['red_flags'] = [[
            'code' => 'UNPRICED_FUTURE_SCOPE',
            'severity' => 'medium',
            'title' => 'Permintaan lanjutan "nanti" tanpa harga',
            'explanation' => 'Klien menyebut tambahan dashboard admin dan 10 artikel blog menyusul tanpa harga tertulis.',
            'recommendation' => 'Pisahkan pekerjaan lanjutan ke addendum/kontrak baru dengan tarif jelas.',
        ]];

        $this->fakeGemini($payload);

        $component = Livewire::actingAs($user)
            ->test(ProjectIntake::class)
            ->set('briefText', 'Kesepakatan Landing Page Rp2.000.000, kontak budi.kopi@example.com. Nanti sekalian tambah dashboard admin dan 10 artikel blog ya.')
            ->call('auditWithAi')
            ->assertSet('audited', true)
            ->assertSet('clientEmail', 'budi.kopi@example.com');

        Http::assertSent(function ($request): bool {
            $system = (string) data_get($request->data(), 'systemInstruction.parts.0.text', '');

            return str_contains($system, 'UNPRICED_FUTURE_SCOPE')
                && str_contains($system, '[EMAIL_1]');
        });

        $this->assertGreaterThanOrEqual(15, (int) $component->get('riskScore'));

        $runId = (string) $component->get('runId');

        $component->call('saveProject')->assertHasNoErrors();

        $project = Project::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertGreaterThanOrEqual(
            4,
            AgentLog::query()->where('run_id', $runId)->where('project_id', $project->id)->count()
        );
    }

    public function test_owner_can_delete_project_from_index_and_cleans_up_files_and_relations(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $targetBriefPath = 'briefs/target-brief.pdf';
        $targetInvoicePath = 'invoices/target-invoice.pdf';
        $otherBriefPath = 'briefs/other-brief.pdf';

        Storage::disk('local')->put($targetBriefPath, 'pdf-brief-target');
        Storage::disk('local')->put($targetInvoicePath, 'pdf-invoice-target');
        Storage::disk('local')->put($otherBriefPath, 'pdf-brief-other');

        $targetProject = $this->makeProject($user, [
            'title' => 'Proyek Target Dihapus',
            'brief_file_path' => $targetBriefPath,
        ]);

        $otherProject = $this->makeProject($user, [
            'title' => 'Proyek Lain Tetap Aman',
            'brief_file_path' => $otherBriefPath,
        ]);

        $runId = (string) Str::uuid();
        $action = AgentAction::query()->create([
            'project_id' => $targetProject->id,
            'run_id' => $runId,
            'trigger_message' => 'Tambah dashboard admin',
            'action_type' => ActionType::SCOPE_CREEP_ADDON,
            'is_out_of_scope' => true,
            'ai_reasoning' => 'Di luar kesepakatan awal.',
            'tool_payload' => ['pricing' => ['total' => 500000]],
            'selected_tone' => EmailTone::PROFESSIONAL,
            'final_addon_fee' => 500000,
            'invoice_number' => 'INV-DEL-001',
            'invoice_pdf_path' => $targetInvoicePath,
            'status' => ActionStatus::EXECUTED,
        ]);

        ScopeItem::query()->create([
            'project_id' => $targetProject->id,
            'agent_action_id' => $action->id,
            'title' => 'Baseline Landing Page',
            'is_addon' => false,
        ]);

        AgentLog::query()->create([
            'project_id' => $targetProject->id,
            'agent_action_id' => $action->id,
            'run_id' => $runId,
            'step_order' => 1,
            'step_name' => 'get_project_baseline',
            'status' => 'completed',
        ]);

        ChatMessage::query()->create([
            'project_id' => $targetProject->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'sender_name' => 'Klien Uji',
            'ciphertext' => 'cipher',
            'iv' => 'iv-value',
            'flagged_action_id' => $action->id,
        ]);

        Livewire::actingAs($user)
            ->test(ProjectIndex::class)
            ->call('deleteProject', $targetProject->id)
            ->assertHasNoErrors()
            ->assertDontSee('Proyek Target Dihapus')
            ->assertSee('Proyek Lain Tetap Aman');

        $this->assertDatabaseMissing('projects', ['id' => $targetProject->id]);
        $this->assertDatabaseMissing('scope_items', ['project_id' => $targetProject->id]);
        $this->assertDatabaseMissing('agent_actions', ['project_id' => $targetProject->id]);
        $this->assertDatabaseMissing('agent_logs', ['project_id' => $targetProject->id]);
        $this->assertDatabaseMissing('chat_messages', ['project_id' => $targetProject->id]);
        $this->assertDatabaseHas('projects', ['id' => $otherProject->id]);

        Storage::disk('local')->assertMissing($targetBriefPath);
        Storage::disk('local')->assertMissing($targetInvoicePath);
        Storage::disk('local')->assertExists($otherBriefPath);
    }

    public function test_owner_can_delete_project_from_show_and_redirects_to_index(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $briefPath = 'briefs/show-delete.pdf';
        Storage::disk('local')->put($briefPath, 'brief-show');

        $project = $this->makeProject($user, [
            'title' => 'Proyek Hapus Dari Detail',
            'brief_file_path' => $briefPath,
        ]);

        Livewire::actingAs($user)
            ->test(ProjectShow::class, ['project' => $project])
            ->call('deleteProject')
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        Storage::disk('local')->assertMissing($briefPath);
    }

    public function test_other_user_cannot_delete_another_users_project(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $briefPath = 'briefs/owner-only.pdf';
        Storage::disk('local')->put($briefPath, 'owner-secret-pdf');

        $project = $this->makeProject($owner, [
            'title' => 'Proyek Milik Owner',
            'brief_file_path' => $briefPath,
        ]);

        Livewire::actingAs($attacker)
            ->test(ProjectIndex::class)
            ->call('deleteProject', $project->id)
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
        Storage::disk('local')->assertExists($briefPath);
    }

    public function test_project_deletion_ignores_out_of_scope_file_paths(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $sensitivePath = 'private/keep-me.txt';
        $traversalPath = 'briefs/../private/keep-me.txt';

        Storage::disk('local')->put($sensitivePath, 'do-not-delete');

        $project = $this->makeProject($user, [
            'title' => 'Proyek Traversal Guard',
            'brief_file_path' => $traversalPath,
        ]);

        AgentAction::query()->create([
            'project_id' => $project->id,
            'run_id' => (string) Str::uuid(),
            'trigger_message' => 'Permintaan luar lingkup',
            'action_type' => ActionType::SCOPE_CREEP_ADDON,
            'is_out_of_scope' => true,
            'ai_reasoning' => 'Test traversal',
            'tool_payload' => ['pricing' => ['total' => 250000]],
            'selected_tone' => EmailTone::PROFESSIONAL,
            'final_addon_fee' => 250000,
            'invoice_number' => 'INV-TRAV-001',
            'invoice_pdf_path' => '/private/keep-me.txt',
            'status' => ActionStatus::EXECUTED,
        ]);

        Livewire::actingAs($user)
            ->test(ProjectIndex::class)
            ->call('deleteProject', $project->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        Storage::disk('local')->assertExists($sensitivePath);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function fakeGemini(array $payload): void
    {
        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [
                            ['text' => json_encode($payload, JSON_UNESCAPED_UNICODE)],
                        ],
                    ],
                    'finishReason' => 'STOP',
                ]],
            ]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(): array
    {
        return [
            'title' => 'Landing Page UMKM — Kopi Nusantara',
            'client_name' => 'Budi Santoso (Kopi Nusantara)',
            'client_email' => 'budi.kopi@example.com',
            'base_budget' => 2000000,
            'max_revisions' => 2,
            'deadline' => now()->addDays(14)->toDateString(),
            'scope_items' => [
                ['title' => 'Landing page 1 halaman', 'description' => 'Hero, katalog, testimoni.'],
                ['title' => 'Tombol order WhatsApp', 'description' => 'CTA ke nomor toko.'],
            ],
            'red_flags' => [
                [
                    'code' => 'NO_DOWN_PAYMENT',
                    'severity' => 'high',
                    'title' => 'Tidak ada skema DP',
                    'explanation' => 'Pembayaran penuh di akhir proyek.',
                    'recommendation' => 'Minta DP 50% sebelum mulai.',
                ],
                [
                    'code' => 'UNLIMITED_REVISIONS',
                    'severity' => 'high',
                    'title' => 'Revisi tanpa batas',
                    'explanation' => 'Tidak ada batas jumlah revisi tertulis.',
                    'recommendation' => 'Tetapkan maksimal 2x revisi minor.',
                ],
            ],
            'risk_score' => 78,
            'audit_summary' => 'Kontrak berisiko tinggi karena tanpa DP dan revisi tanpa batas.',
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeProject(User $user, array $overrides = []): Project
    {
        return Project::query()->forceCreate(array_merge([
            'user_id' => $user->id,
            'title' => 'Proyek Uji',
            'client_name' => 'Klien Uji',
            'client_email' => 'klien@example.com',
            'raw_brief' => 'Brief uji untuk pengujian.',
            'base_budget' => 1000000,
            'approved_addon_total' => 0,
            'max_revisions' => 2,
            'used_revisions' => 0,
            'deadline' => now()->addDays(7)->toDateString(),
            'risk_score' => 10,
            'risk_level' => RiskLevel::SAFE,
            'red_flags' => [],
            'audit_summary' => 'Kontrak aman.',
            'status' => ProjectStatus::ACTIVE,
        ], $overrides));
    }
}
