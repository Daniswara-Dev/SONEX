<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Livewire\Agent\LiveAgentTrace;
use App\Livewire\Projects\ScopeCreepRadar;
use App\Models\AgentAction;
use App\Models\AgentLog;
use App\Models\Project;
use App\Models\User;
use App\Services\Agent\AgentService;
use App\Services\Agent\Contracts\AgentToolInterface;
use App\Services\Agent\Exceptions\GeminiApiException;
use App\Services\Agent\ToolRegistry;
use Database\Seeders\DemoScenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class ScopeCreepHitlGuardrailTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemoProject(): array
    {
        $this->seed(DemoScenarioSeeder::class);

        $user = User::query()->where('email', 'demo@sonex.app')->firstOrFail();
        $project = Project::query()
            ->where('user_id', $user->id)
            ->where('title', 'Landing Page UMKM — Kopi Nusantara')
            ->firstOrFail();

        return [$user, $project];
    }

    public function test_privileged_tools_are_never_exposed_to_gemini_and_cannot_be_registered(): void
    {
        $agentService = app(AgentService::class);
        $registry = $agentService->buildScopeCreepRegistry();

        $this->assertSame(
            ['get_project_baseline', 'calculate_addon_price', 'create_approval_task'],
            $registry->names()
        );

        foreach (ToolRegistry::PRIVILEGED_TOOLS as $privilegedName) {
            $this->assertFalse($registry->has($privilegedName));

            $fakePrivilegedTool = new class($privilegedName) implements AgentToolInterface
            {
                public function __construct(private readonly string $toolName) {}

                public function name(): string
                {
                    return $this->toolName;
                }

                public function label(): string
                {
                    return 'Privileged';
                }

                public function declaration(): array
                {
                    return ['name' => $this->toolName];
                }

                public function execute(array $arguments, array $context = []): array
                {
                    return [];
                }
            };

            try {
                $registry->register($fakePrivilegedTool);
                $this->fail("Expected InvalidArgumentException when registering privileged tool [{$privilegedName}].");
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($privilegedName, $exception->getMessage());
            }
        }
    }

    public function test_prd_scope_creep_scenario_executes_real_tool_loop_and_stops_at_pending_approval(): void
    {
        config(['sonex.gemini.api_key' => 'test-gemini-key']);

        [$user, $project] = $this->seedDemoProject();

        $clientMessage = 'Mas, sekalian bikinin dashboard admin buat kelola produk sama ubah semua ilustrasi ya, deadline tetep besok. Hubungi WA saya 0812-9988-7766.';

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'get_project_baseline',
                                    'args' => ['project_id' => $project->id],
                                ],
                            ]],
                        ],
                        'finishReason' => 'STOP',
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'calculate_addon_price',
                                    'args' => [
                                        'estimated_hours' => 4,
                                        'hourly_rate' => 150000,
                                        'complexity' => 'medium',
                                        'line_items' => [
                                            ['title' => 'Dashboard Admin Kelola Produk', 'estimated_hours' => 3],
                                            ['title' => 'Pembuatan Ulang Seluruh Ilustrasi', 'estimated_hours' => 1],
                                        ],
                                    ],
                                ],
                            ]],
                        ],
                        'finishReason' => 'STOP',
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'create_approval_task',
                                    'args' => [
                                        'project_id' => $project->id,
                                        'ai_reasoning' => 'Permintaan dashboard admin secara eksplisit dikecualikan dari kesepakatan awal landing page statis, dan aset ilustrasi disepakati disediakan oleh klien.',
                                        'baseline_conflicts' => [
                                            'Brief awal menyebut tidak termasuk dashboard admin atau database produk dinamis.',
                                            'Aset ilustrasi & foto produk disediakan klien.',
                                        ],
                                        'out_of_scope_items' => [
                                            [
                                                'title' => 'Dashboard Admin Kelola Produk',
                                                'description' => 'Pembuatan panel admin CRUD katalog produk beserta autentikasi.',
                                                'baseline_conflict' => 'Kesepakatan awal hanya 1 halaman landing page statis tanpa dashboard admin.',
                                                'estimated_hours' => 3,
                                                'fee' => 550000,
                                            ],
                                            [
                                                'title' => 'Pembuatan Ulang Seluruh Ilustrasi',
                                                'description' => 'Redesign seluruh ilustrasi kustom pada landing page.',
                                                'baseline_conflict' => 'Brief awal menyatakan aset ilustrasi disediakan klien.',
                                                'estimated_hours' => 1,
                                                'fee' => 200000,
                                            ],
                                        ],
                                        'estimated_hours' => 4,
                                        'complexity' => 'medium',
                                        'recommended_addon_fee' => 750000,
                                        'email_subject' => 'Penyesuaian Scope & Estimasi Add-On — Landing Page UMKM Kopi Nusantara',
                                        'drafts_by_tone' => [
                                            'friendly' => 'Halo Pak Budi, terima kasih ya! Untuk tambahan dashboard admin & ilustrasi baru di luar scope awal ada biaya add-on Rp750.000. Bisa lanjut koordinasi di [PHONE_1].',
                                            'professional' => 'Halo Bapak Budi Santoso, menindaklanjuti permintaan dashboard admin dan revisi seluruh ilustrasi, kedua item tersebut berada di luar kesepakatan awal dengan estimasi biaya add-on Rp750.000.',
                                            'firm' => 'Halo Pak Budi, sesuai kesepakatan awal proyek tidak mencakup dashboard admin dan pembuatan ulang ilustrasi. Tambahan ini dikenakan add-on Rp750.000 serta penyesuaian deadline.',
                                        ],
                                        'invoice_notes' => 'Add-on dikerjakan setelah persetujuan addendum dan penyesuaian jadwal +2 hari kerja.',
                                    ],
                                ],
                            ]],
                        ],
                        'finishReason' => 'STOP',
                    ]],
                ], 200),
        ]);

        $result = app(AgentService::class)->analyzeScopeCreep($project, $clientMessage, maskPii: true);

        // 1. Assert exact 3-turn sequence & HARD HITL STOP (no 4th call)
        Http::assertSentCount(3);

        // 2. Assert PII masking protected raw phone number & privileged tools were never declared
        Http::assertSent(function (Request $request) {
            $body = $request->data();
            $encoded = json_encode($body);
            $declaredNames = array_column(data_get($body, 'tools.0.functionDeclarations', []), 'name');

            return ! str_contains((string) $encoded, '0812-9988-7766')
                && ! in_array('generate_invoice_pdf', $declaredNames, true)
                && ! in_array('send_client_email', $declaredNames, true);
        });

        // 3. Assert AgentAction locked at PENDING_APPROVAL with deterministic fee & unmasked draft
        $this->assertTrue($result->isOutOfScope);
        $this->assertSame('OUT_OF_SCOPE', $result->verdict);
        $this->assertNotNull($result->action);

        $action = AgentAction::query()->findOrFail($result->action->id);
        $this->assertSame(ActionStatus::PENDING_APPROVAL, $action->status);
        $this->assertSame(750000, $action->final_addon_fee);
        $this->assertStringStartsWith('INV-SNX-', (string) $action->invoice_number);
        $this->assertStringContainsString('0812-9988-7766', (string) data_get($action->tool_payload, 'drafts_by_tone.friendly'));
        $this->assertCount(2, data_get($action->comparison_data, 'requested_items', []));

        // 4. Assert NO premature mutation to project budget or add-on scope items
        $project->refresh();
        $this->assertSame(0, $project->approved_addon_total);
        $this->assertSame(0, $project->addonScopeItems()->count());

        // 5. Assert chronological Live Agent Trace logs ending in waiting_hitl
        $logs = AgentLog::query()
            ->where('run_id', $result->runId)
            ->orderBy('step_order')
            ->get();

        $this->assertGreaterThanOrEqual(5, $logs->count());
        $this->assertSame('waiting_hitl', $logs->last()->status);
        $this->assertSame('create_approval_task', $logs->last()->tool_name);
        $this->assertTrue($logs->every(fn (AgentLog $log) => $log->agent_action_id === $action->id));
    }

    public function test_in_scope_request_does_not_create_approval_task_or_invoice(): void
    {
        config(['sonex.gemini.api_key' => 'test-gemini-key']);

        [, $project] = $this->seedDemoProject();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'get_project_baseline',
                                    'args' => ['project_id' => $project->id],
                                ],
                            ]],
                        ],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'text' => json_encode([
                                    'verdict' => 'IN_SCOPE',
                                    'ai_reasoning' => 'Perubahan warna tombol dan perbaikan typo termasuk revisi minor dalam kuota 2x revisi yang masih tersisa 1x.',
                                    'matched_baseline_items' => ['Maksimal 2x Revisi Minor (Tanpa Dashboard Admin)'],
                                    'requested_items' => [
                                        ['title' => 'Ubah warna tombol WhatsApp & perbaikan typo', 'description' => 'Revisi minor teks dan warna.'],
                                    ],
                                    'suggested_reply' => 'Siap Pak Budi, perbaikan warna tombol dan typo ini masih masuk kuota revisi minor ke-2 kita. Akan segera kami kerjakan ya.',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200),
        ]);

        $result = app(AgentService::class)->analyzeScopeCreep(
            $project,
            'Mas tolong ganti warna tombol WhatsApp jadi lebih gelap dan benerin typo di Tentang Kami ya.'
        );

        Http::assertSentCount(2);
        $this->assertFalse($result->isOutOfScope);
        $this->assertSame('IN_SCOPE', $result->verdict);
        $this->assertNull($result->action);
        $this->assertNotNull($result->suggestedReply);
        $this->assertSame(0, AgentAction::query()->count());
        $this->assertSame(3, AgentLog::query()->where('run_id', $result->runId)->count());
    }

    public function test_missing_api_key_throws_structured_exception_and_logs_failure(): void
    {
        config(['sonex.gemini.api_key' => '']);

        [, $project] = $this->seedDemoProject();

        try {
            app(AgentService::class)->analyzeScopeCreep(
                $project,
                'Mas tambahin fitur login member ya sekalian.'
            );
            $this->fail('Expected GeminiApiException when GEMINI_API_KEY is empty.');
        } catch (GeminiApiException $exception) {
            $this->assertStringContainsString('GEMINI_API_KEY', $exception->getMessage());
        }

        $this->assertDatabaseHas('agent_logs', [
            'project_id' => $project->id,
            'status' => 'failed',
        ]);
    }

    public function test_scope_creep_radar_livewire_ui_and_authorization(): void
    {
        config(['sonex.gemini.api_key' => 'test-gemini-key']);

        [$owner, $project] = $this->seedDemoProject();
        $otherUser = User::factory()->create();

        // Unauthorized user cannot access another user's project radar
        $this->actingAs($otherUser)
            ->get(route('projects.radar', $project))
            ->assertForbidden();

        // Authorized owner renders Scope Creep Radar page cleanly
        $this->actingAs($owner)
            ->get(route('projects.radar', $project))
            ->assertOk()
            ->assertSee('Scope Creep Radar')
            ->assertSee('Live Agent Trace');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'get_project_baseline',
                                    'args' => ['project_id' => $project->id],
                                ],
                            ]],
                        ],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'calculate_addon_price',
                                    'args' => [
                                        'estimated_hours' => 4,
                                        'hourly_rate' => 150000,
                                        'complexity' => 'medium',
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'create_approval_task',
                                    'args' => [
                                        'project_id' => $project->id,
                                        'ai_reasoning' => 'Dashboard admin di luar kesepakatan awal.',
                                        'out_of_scope_items' => [[
                                            'title' => 'Dashboard Admin',
                                            'description' => 'CRUD produk dinamis',
                                            'baseline_conflict' => 'Tanpa dashboard admin',
                                            'estimated_hours' => 4,
                                            'fee' => 750000,
                                        ]],
                                        'estimated_hours' => 4,
                                        'complexity' => 'medium',
                                        'recommended_addon_fee' => 750000,
                                        'email_subject' => 'Add-On Scope Dashboard Admin',
                                        'drafts_by_tone' => [
                                            'friendly' => 'Halo santai Rp750.000',
                                            'professional' => 'Halo profesional Rp750.000',
                                            'firm' => 'Halo tegas Rp750.000',
                                        ],
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ], 200),
        ]);

        Livewire::actingAs($owner)
            ->test(ScopeCreepRadar::class, ['project' => $project])
            ->call('fillSampleMessage', 'out_of_scope')
            ->call('analyze')
            ->assertHasNoErrors()
            ->assertDispatched('agent-trace-updated')
            ->assertSee('Out-of-Scope')
            ->assertSee('Rp750.000')
            ->assertSee('Menunggu Persetujuan')
            ->call('setPreviewTone', 'firm')
            ->assertSee('Halo tegas Rp750.000');

        $latestRunId = AgentLog::query()->where('project_id', $project->id)->latest('id')->value('run_id');

        Livewire::actingAs($owner)
            ->test(LiveAgentTrace::class, ['projectId' => $project->id, 'runId' => $latestRunId])
            ->assertSee('get_project_baseline()')
            ->assertSee('calculate_addon_price()')
            ->assertSee('create_approval_task()')
            ->assertSee('HITL Stop');
    }

    public function test_scope_creep_radar_is_rate_limited_per_user(): void
    {
        config(['sonex.gemini.api_key' => 'test-gemini-key']);

        [$owner, $project] = $this->seedDemoProject();
        Http::fake();

        $key = 'scope-creep:'.$owner->id;
        RateLimiter::clear($key);

        for ($i = 0; $i < 10; $i++) {
            RateLimiter::hit($key);
        }

        Livewire::actingAs($owner)
            ->test(ScopeCreepRadar::class, ['project' => $project])
            ->call('fillSampleMessage', 'out_of_scope')
            ->call('analyze')
            ->assertSee('Terlalu banyak analisis Scope Creep');

        Http::assertNothingSent();
        RateLimiter::clear($key);
    }
}
