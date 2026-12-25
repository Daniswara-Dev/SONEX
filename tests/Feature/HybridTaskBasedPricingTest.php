<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Enums\EmailTone;
use App\Livewire\Approvals\ApprovalDetailModal;
use App\Livewire\Profile\RateCardSettings;
use App\Mail\ClientNegotiationMail;
use App\Models\AgentAction;
use App\Models\Project;
use App\Models\User;
use App\Services\Agent\AgentService;
use App\Services\Agent\Tools\CalculateAddonPriceTool;
use App\Services\Agent\Tools\GenerateInvoicePdfTool;
use App\Services\Execution\ActionExecutionService;
use App\Services\Execution\ApprovalPayload;
use App\Services\Execution\Exceptions\ApprovalExecutionException;
use App\Services\Pricing\HybridPricingEngine;
use App\Services\Pricing\PricingProfile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\CreatesApprovalScenario;
use Tests\TestCase;

class HybridTaskBasedPricingTest extends TestCase
{
    use CreatesApprovalScenario;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();
        config([
            'sonex.storage.invoices_disk' => 'local',
            'sonex.gemini.api_key' => 'test-gemini-key',
        ]);
    }

    public function test_hybrid_engine_is_deterministic_and_prices_contextually_for_same_category(): void
    {
        $engine = app(HybridPricingEngine::class);
        $user = User::factory()->create();

        // Simple narrow UI component within baseline effort
        $simple = $engine->calculate([
            'task_type' => 'ui_page_component',
            'task_scope' => 'narrow',
            'complexity' => 'low',
            'effort_band' => 's',
        ], null, $user);

        // Repeat call with identical inputs must produce exact same output
        $simpleRepeat = $engine->calculate([
            'task_type' => 'ui_page_component',
            'task_scope' => 'narrow',
            'complexity' => 'low',
            'effort_band' => 's',
        ], null, $user);

        $this->assertSame($simple['recommended_addon_fee'], $simpleRepeat['recommended_addon_fee']);
        $this->assertSame('hybrid_task_based', $simple['pricing_model']);

        // Same category ("ui_page_component") but broad scope, high complexity, multi-day effort & tight deadline
        $complex = $engine->calculate([
            'task_type' => 'ui_page_component',
            'task_scope' => 'broad',
            'complexity' => 'high',
            'effort_band' => 'l',
            'project_context' => [
                'tight_deadline' => true,
            ],
        ], null, $user);

        $this->assertGreaterThan($simple['recommended_addon_fee'], $complex['recommended_addon_fee']);
        $this->assertGreaterThan(1.0, $complex['effort_scale_factor']);
        $this->assertSame(1.15, $complex['context_multiplier']);
    }

    public function test_hybrid_engine_prevents_double_counting_for_integration_and_high_complexity(): void
    {
        $engine = app(HybridPricingEngine::class);
        $user = User::factory()->create();

        // integration_architecture + has_external_integration must NOT stack external integration surcharge
        $integration = $engine->calculate([
            'task_type' => 'integration_architecture',
            'task_scope' => 'standard',
            'complexity' => 'high',
            'effort_band' => 'm',
            'project_context' => [
                'has_external_integration' => true,
                'modifies_existing_architecture' => true,
                'tight_deadline' => false,
            ],
        ], null, $user);

        $this->assertSame(1.0, $integration['context_multiplier']);
        $this->assertCount(2, $integration['anti_double_count_notes']);
        $this->assertSame(1.0, $integration['effort_scale_factor']); // 8h <= 12h baseline -> no extra effort charge
        $this->assertSame(1800000, $integration['recommended_addon_fee']); // 1.200.000 * 1.5
    }

    public function test_hybrid_engine_enforces_minimum_addon_fee_and_handles_multiday_tasks(): void
    {
        $engine = app(HybridPricingEngine::class);
        $user = User::factory()->create([
            'pricing_config' => [
                'minimum_addon_fee' => 300000,
            ],
        ]);

        // minor_adjustment (200k) * narrow (0.85) * low (1.0) = 170k -> lifted to minimum 300k
        $smallTask = $engine->calculate([
            'task_type' => 'minor_adjustment',
            'task_scope' => 'narrow',
            'complexity' => 'low',
            'effort_band' => 'xs',
        ], null, $user);

        $this->assertTrue($smallTask['minimum_fee_applied']);
        $this->assertSame(300000, $smallTask['recommended_addon_fee']);

        // Multi-day complex module (32 hours / 4 days) scales smoothly beyond 8h baseline
        $multiDayTask = $engine->calculate([
            'task_type' => 'feature_module',
            'task_scope' => 'broad',
            'complexity' => 'high',
            'estimated_hours' => 32,
        ], null, $user);

        $this->assertFalse($multiDayTask['minimum_fee_applied']);
        $this->assertGreaterThan(2.0, $multiDayTask['effort_scale_factor']);
        $this->assertGreaterThan(3000000, $multiDayTask['recommended_addon_fee']);
    }

    public function test_incomplete_category_pricing_flags_manual_quote_without_fake_price(): void
    {
        $tool = new CalculateAddonPriceTool;
        $user = User::factory()->create([
            'pricing_config' => [
                'minimum_addon_fee' => 250000,
                'task_categories' => [
                    'integration_architecture' => ['base_fee' => null],
                ],
            ],
        ]);

        $project = new Project;
        $project->setRelation('user', $user);

        $result = $tool->execute([
            'task_type' => 'integration_architecture',
            'task_scope' => 'standard',
            'complexity' => 'high',
            'effort_band' => 'l',
        ], ['project' => $project]);

        $this->assertTrue($result['requires_manual_pricing']);
        $this->assertSame('needs_manual_quote', $result['pricing_status']);
        $this->assertSame(0, $result['recommended_addon_fee']);
        $this->assertNull($result['base_category_fee']);
    }

    public function test_freelancer_can_configure_hybrid_pricing_and_register_without_hourly_rate(): void
    {
        // Register without sending hourly_rate (uses minimum_addon_fee instead)
        $response = $this->post(route('register.store'), [
            'name' => 'Dina Kreator',
            'email' => 'dina.hybrid@sonex.test',
            'profession' => 'UI/UX Designer',
            'minimum_addon_fee' => 350000,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $registered = User::query()->where('email', 'dina.hybrid@sonex.test')->firstOrFail();
        $this->assertSame(350000, $registered->pricingProfile()->minimumAddonFee);

        // Update Hybrid Pricing & Privacy settings via Livewire component
        Livewire::actingAs($registered)
            ->test(RateCardSettings::class)
            ->set('minimum_addon_fee', 400000)
            ->set('category_fees.feature_module', 1000000)
            ->set('category_fees.integration_architecture', '')
            ->set('complexity_low', 1.0)
            ->set('complexity_medium', 1.3)
            ->set('complexity_high', 1.6)
            ->set('allow_manual_adjustment', true)
            ->set('default_tone', EmailTone::FRIENDLY->value)
            ->set('auto_mask_pii', true)
            ->call('save')
            ->assertHasNoErrors();

        $registered->refresh();
        $profile = $registered->pricingProfile();

        $this->assertSame(400000, $profile->minimumAddonFee);
        $this->assertSame(1000000, $profile->taskCategories['feature_module']['base_fee']);
        $this->assertNull($profile->taskCategories['integration_architecture']['base_fee']);
        $this->assertSame(1.3, $profile->complexityMultipliers['medium']);
        $this->assertSame(1.6, $profile->complexityMultipliers['high']);
    }

    public function test_end_to_end_hybrid_scope_creep_radar_approval_and_snapshot_immutability(): void
    {
        [$user, $project] = $this->createApprovalScenario();

        $user->update([
            'pricing_config' => [
                'minimum_addon_fee' => 250000,
                'complexity_multipliers' => [
                    'low' => 1.0,
                    'medium' => 1.25,
                    'high' => 1.5,
                ],
                'task_categories' => [
                    'feature_module' => ['base_fee' => 800000],
                ],
                'allow_manual_adjustment' => true,
            ],
        ]);
        $project->refresh();

        // Gemini calls get_project_baseline -> calculate_addon_price (hybrid) -> create_approval_task (tries to drift fee!)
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
                                        'task_type' => 'feature_module',
                                        'task_scope' => 'standard',
                                        'complexity' => 'medium',
                                        'effort_band' => 'm',
                                        'estimated_hours' => 8,
                                        'line_items' => [
                                            ['title' => 'Dashboard Admin Kelola Produk', 'task_type' => 'feature_module', 'estimated_hours' => 8],
                                        ],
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
                                        'ai_reasoning' => 'Dashboard admin tidak termasuk dalam kesepakatan landing page awal.',
                                        'baseline_conflicts' => ['Baseline hanya mencakup landing page statis tanpa CMS/admin.'],
                                        'out_of_scope_items' => [[
                                            'title' => 'Dashboard Admin Kelola Produk',
                                            'description' => 'CRUD katalog produk dan autentikasi admin.',
                                            'baseline_conflict' => 'Dikecualikan pada brief awal.',
                                            'estimated_hours' => 8,
                                            'fee' => 9999999, // LLM tries to hallucinate inflated price -> MUST be ignored!
                                        ]],
                                        'estimated_hours' => 8,
                                        'complexity' => 'medium',
                                        'recommended_addon_fee' => 9999999, // LLM drift -> MUST be overridden by backend!
                                        'email_subject' => 'Penyesuaian Scope & Penawaran Fixed-Price — Dashboard Admin',
                                        'drafts_by_tone' => [
                                            'friendly' => 'Halo Pak Budi, untuk dashboard admin biayanya Rp1.000.000 fixed.',
                                            'professional' => 'Halo Pak Budi, penambahan dashboard admin di luar kontrak awal dengan biaya fixed Rp1.000.000.',
                                            'firm' => 'Sesuai kontrak awal, dashboard admin memerlukan addendum sebesar Rp1.000.000.',
                                        ],
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ], 200),
        ]);

        $agentService = app(AgentService::class);
        $analysis = $agentService->analyzeScopeCreep(
            project: $project->load(['user', 'baselineScopeItems', 'addonScopeItems']),
            clientMessage: 'Mas, sekalian tambahin dashboard admin buat kelola produk ya.',
            maskPii: true,
        );

        $this->assertTrue($analysis->isOutOfScope);
        $this->assertNotNull($analysis->action);

        /** @var AgentAction $action */
        $action = $analysis->action->fresh();

        // Backend deterministic fee: 800.000 * 1.0 (standard) * 1.0 (effort <= 8h) * 1.25 (medium) = Rp1.000.000
        // (LLM hallucinated 9.999.999 MUST be completely rejected!)
        $this->assertSame(1000000, (int) $action->final_addon_fee);
        $this->assertSame('hybrid_task_based', data_get($action->tool_payload, 'pricing_model'));
        $this->assertNotNull(data_get($action->tool_payload, 'pricing_snapshot'));
        $this->assertSame(ActionStatus::PENDING_APPROVAL, $action->status);

        // Freelancer reviews in Approval Center, adjusts to Rp950.000 fixed-price, and approves
        Livewire::actingAs($user)
            ->test(ApprovalDetailModal::class, ['actionId' => $action->id])
            ->set('finalAddonFee', 950000)
            ->call('approve')
            ->assertHasNoErrors();

        $action->refresh();
        $project->refresh();

        $this->assertSame(ActionStatus::EXECUTED, $action->status);
        $this->assertSame(950000, (int) $action->final_addon_fee);
        $this->assertSame(950000, (int) $project->approved_addon_total);
        $this->assertNotNull($action->invoice_pdf_path);
        Storage::disk('local')->assertExists($action->invoice_pdf_path);
        Mail::assertSent(ClientNegotiationMail::class, 1);

        // Snapshot Immutability: drastically changing Pricing settings AFTER approval MUST NOT alter approved fee or PDF
        $user->update([
            'hourly_rate' => 900000,
            'pricing_config' => [
                'minimum_addon_fee' => 2500000,
                'task_categories' => [
                    'feature_module' => ['base_fee' => 5000000],
                ],
                'complexity_multipliers' => ['low' => 2.0, 'medium' => 2.5, 'high' => 3.0],
            ],
        ]);

        $action->refresh();
        $project->refresh();

        $this->assertSame(950000, (int) $action->final_addon_fee);
        $this->assertSame(950000, (int) $project->approved_addon_total);
        $this->assertSame(800000, (int) data_get($action->tool_payload, 'pricing_snapshot.task_categories.feature_module.base_fee'));
    }

    public function test_manual_pricing_guardrail_blocks_zero_negative_null_invalid_and_unapproved_invoice_generation(): void
    {
        [$user, $project, $action] = $this->createApprovalScenario(
            actionOverrides: [
                'final_addon_fee' => 0,
                'status' => ActionStatus::PENDING_APPROVAL,
            ],
            payloadOverrides: [
                'pricing_model' => 'hybrid_task_based',
                'pricing_status' => 'needs_manual_quote',
                'requires_manual_pricing' => true,
                'suggested_fee' => 0,
                'final_addon_fee' => 0,
                'invoice_items' => [[
                    'title' => 'Integrasi Payment Gateway Kustom',
                    'description' => 'Integrasi webhook pembayaran eksternal.',
                    'estimated_hours' => 12,
                    'fee' => 0,
                ]],
            ],
        );

        // 1. Livewire UI rejects 0, negative, null/empty, and non-numeric values
        foreach ([0, -50000, '', 'abc'] as $invalidFee) {
            Livewire::actingAs($user)
                ->test(ApprovalDetailModal::class, ['actionId' => $action->id])
                ->set('finalAddonFee', $invalidFee)
                ->call('approve')
                ->assertHasErrors('finalAddonFee');
        }

        // 2. Direct ActionExecutionService bypass attempts MUST ALL fail without mutating status, PDF, or email
        $executionService = app(ActionExecutionService::class);
        $invalidEditPayloads = [
            [],
            ['final_addon_fee' => 0],
            ['final_addon_fee' => -100000],
            ['final_addon_fee' => null],
            ['final_addon_fee' => ''],
            ['final_addon_fee' => 'abc'],
            ['final_addon_fee' => 12.5],
        ];

        foreach ($invalidEditPayloads as $edits) {
            try {
                $executionService->approveAndExecute($action->fresh(), $user, $edits);
                $this->fail('Expected invalid fee edit to be rejected: '.json_encode($edits));
            } catch (ApprovalExecutionException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }

        $action->refresh();
        $this->assertSame(ActionStatus::PENDING_APPROVAL, $action->status);
        $this->assertNull($action->invoice_pdf_path);
        Mail::assertNothingSent();

        // 3. Preview endpoint blocks Rp0 / negative / missing fee on manual-quote action
        $this->actingAs($user)
            ->get(route('approvals.preview-pdf', ['action' => $action->id]))
            ->assertStatus(422);

        $this->actingAs($user)
            ->getJson(route('approvals.preview-pdf', ['action' => $action->id, 'fee' => 0]))
            ->assertStatus(422);

        $this->actingAs($user)
            ->getJson(route('approvals.preview-pdf', ['action' => $action->id, 'fee' => -50000]))
            ->assertStatus(422);

        // 4. Official GenerateInvoicePdfTool::generate() rejects unapproved action AND Rp0 payload directly
        $pdfTool = app(GenerateInvoicePdfTool::class);
        try {
            $pdfTool->generate($action, ApprovalPayload::fromAction($action, ['final_addon_fee' => 500000]));
            $this->fail('Expected unapproved action to be rejected by GenerateInvoicePdfTool::generate().');
        } catch (ApprovalExecutionException $exception) {
            $this->assertStringContainsString('tidak dapat dieksekusi', $exception->getMessage());
        }

        $approvedZero = clone $action;
        $approvedZero->status = ActionStatus::APPROVED;
        try {
            $pdfTool->generate($approvedZero, ApprovalPayload::fromAction($approvedZero));
            $this->fail('Expected Rp0 invoice to be rejected by GenerateInvoicePdfTool::generate().');
        } catch (ApprovalExecutionException $exception) {
            $this->assertStringContainsString('Rp0', $exception->getMessage());
        }

        // 5. Once freelancer enters a valid fixed-price (Rp1.250.000), approval & official PDF succeed cleanly
        Livewire::actingAs($user)
            ->test(ApprovalDetailModal::class, ['actionId' => $action->id])
            ->set('finalAddonFee', 1250000)
            ->call('approve')
            ->assertHasNoErrors();

        $action->refresh();
        $project->refresh();

        $this->assertSame(ActionStatus::EXECUTED, $action->status);
        $this->assertSame(1250000, (int) $action->final_addon_fee);
        $this->assertSame(1250000, (int) $project->approved_addon_total);
        $this->assertFalse((bool) data_get($action->tool_payload, 'requires_manual_pricing'));
        $this->assertSame('manual_quote_approved', data_get($action->tool_payload, 'pricing_status'));
        Storage::disk('local')->assertExists((string) $action->invoice_pdf_path);
        Mail::assertSent(ClientNegotiationMail::class, 1);
    }

    public function test_pricing_configuration_is_strictly_isolated_per_user_and_defaults_apply_only_when_unconfigured(): void
    {
        [$userA, $projectA, $actionA] = $this->createApprovalScenario(['invoice_number' => 'INV-ISO-A']);
        [$userB, $projectB] = $this->createApprovalScenario(['invoice_number' => 'INV-ISO-B']);
        [$userC, $projectC] = $this->createApprovalScenario(['invoice_number' => 'INV-ISO-C']);

        $userA->update([
            'pricing_config' => [
                'minimum_addon_fee' => 500000,
                'complexity_multipliers' => ['low' => 1.0, 'medium' => 1.4, 'high' => 1.8],
                'task_categories' => ['feature_module' => ['base_fee' => 1500000]],
                'allow_manual_adjustment' => true,
            ],
        ]);

        $userB->update([
            'pricing_config' => [
                'minimum_addon_fee' => 200000,
                'complexity_multipliers' => ['low' => 1.0, 'medium' => 1.1, 'high' => 1.3],
                'task_categories' => ['feature_module' => ['base_fee' => 600000]],
                'allow_manual_adjustment' => true,
            ],
        ]);

        // User C remains unconfigured (pricing_config = null) -> uses system defaults (850k * 1.25 = 1.062.500 -> 1.100.000)
        $this->assertNull($userC->fresh()->pricing_config);

        $tool = new CalculateAddonPriceTool;
        $sharedArgs = [
            'task_type' => 'feature_module',
            'task_scope' => 'standard',
            'complexity' => 'medium',
            'effort_band' => 'm',
        ];

        $calcA = $tool->execute($sharedArgs, ['project' => $projectA->fresh(['user'])]);
        $calcB = $tool->execute($sharedArgs, ['project' => $projectB->fresh(['user'])]);
        $calcC = $tool->execute($sharedArgs, ['project' => $projectC->fresh(['user'])]);

        $this->assertSame(2100000, $calcA['recommended_addon_fee']); // 1.500.000 * 1.4
        $this->assertSame(700000, $calcB['recommended_addon_fee']);  // 600.000 * 1.1 = 660k -> 700k
        $this->assertSame(1100000, $calcC['recommended_addon_fee']); // 850.000 * 1.25 = 1.062.500 -> 1.100.000

        // Updating User A's config applies immediately to User A's next calc without affecting User B or C
        $userA->update([
            'pricing_config' => [
                'minimum_addon_fee' => 500000,
                'complexity_multipliers' => ['low' => 1.0, 'medium' => 1.25, 'high' => 1.5],
                'task_categories' => ['feature_module' => ['base_fee' => 1000000]],
                'allow_manual_adjustment' => true,
            ],
        ]);

        $calcA2 = $tool->execute($sharedArgs, ['project' => $projectA->fresh(['user'])]);
        $calcB2 = $tool->execute($sharedArgs, ['project' => $projectB->fresh(['user'])]);
        $calcC2 = $tool->execute($sharedArgs, ['project' => $projectC->fresh(['user'])]);

        $this->assertSame(1250000, $calcA2['recommended_addon_fee']); // 1.000.000 * 1.25
        $this->assertSame(700000, $calcB2['recommended_addon_fee']);  // unchanged
        $this->assertSame(1100000, $calcC2['recommended_addon_fee']); // unchanged

        // Cross-user approval authorization still strictly blocks User B on User A's action
        $this->expectException(AuthorizationException::class);
        app(ActionExecutionService::class)->approveAndExecute($actionA, $userB, ['final_addon_fee' => 750000]);
    }

    public function test_profession_presets_update_labels_without_overwriting_custom_fees_and_propagate_to_engine(): void
    {
        $creator = User::factory()->create([
            'pricing_config' => [
                'preset' => 'developer',
                'minimum_addon_fee' => 333000,
                'task_categories' => [
                    'minor_adjustment' => ['base_fee' => 222000],
                    'content_asset' => ['base_fee' => 333000],
                    'ui_page_component' => ['base_fee' => 555000],
                    'feature_module' => ['base_fee' => 999000],
                    'integration_architecture' => ['base_fee' => 1444000],
                ],
            ],
        ]);

        // Opsi A: switching to creative preset changes labels/descriptions ONLY — custom fees stay untouched
        $component = Livewire::actingAs($creator)
            ->test(RateCardSettings::class)
            ->assertSet('pricing_preset', 'developer')
            ->assertSee('Modul & Fitur Fungsional Baru')
            ->call('selectPreset', 'creative')
            ->assertSet('pricing_preset', 'creative')
            ->assertSet('minimum_addon_fee', 333000)
            ->assertSet('category_fees.ui_page_component', 555000)
            ->assertSet('category_fees.feature_module', 999000)
            ->assertSee('Paket Konten, Video Reels & Layout Baru')
            ->assertSee('Konsep Visual & Redesign Menyeluruh')
            ->call('selectPreset', 'nonexistent_preset')
            ->assertSet('pricing_preset', 'creative')
            ->call('save')
            ->assertHasNoErrors();

        $creator->refresh();
        $profile = PricingProfile::fromUser($creator);

        $this->assertSame('creative', $profile->preset);
        $this->assertSame('Desainer & Kreator', $profile->presetLabel);
        $this->assertSame(333000, $profile->minimumAddonFee);
        $this->assertSame(555000, $profile->taskCategories['ui_page_component']['base_fee']);
        $this->assertSame('Paket Konten, Video Reels & Layout Baru', $profile->taskCategories['ui_page_component']['label']);

        // Propagates into HybridPricingEngine breakdown & AI tool summary
        $calc = app(HybridPricingEngine::class)->calculate([
            'task_type' => 'ui_page_component',
            'task_scope' => 'standard',
            'complexity' => 'low',
            'effort_band' => 's',
        ], null, $creator);

        $this->assertSame('Paket Konten, Video Reels & Layout Baru', data_get($calc, 'pricing_breakdown.category_label'));
        $this->assertSame('creative', $profile->toToolSummary()['preset']);
        $this->assertSame('Desainer & Kreator', $profile->toSnapshot()['preset_label']);

        // Explicit opt-in button fills preset recommended fees cleanly
        $component
            ->call('applyPresetRecommendedFees')
            ->assertSet('minimum_addon_fee', 200000)
            ->assertSet('category_fees.minor_adjustment', 150000)
            ->assertSet('category_fees.content_asset', 300000)
            ->assertSet('category_fees.ui_page_component', 450000)
            ->assertSet('category_fees.feature_module', 750000)
            ->assertSet('category_fees.integration_architecture', 1100000)
            ->call('save')
            ->assertHasNoErrors();

        $creator->refresh();
        $this->assertSame(200000, $creator->pricingProfile()->minimumAddonFee);
        $this->assertSame(450000, $creator->pricingProfile()->taskCategories['ui_page_component']['base_fee']);

        // Other users default cleanly to developer preset
        $defaultDev = User::factory()->create();
        $this->assertSame('developer', $defaultDev->pricingProfile()->preset);
        $this->assertSame('Halaman & Komponen UI Baru', $defaultDev->pricingProfile()->taskCategories['ui_page_component']['label']);
    }
}
