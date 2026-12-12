<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Enums\EmailTone;
use App\Enums\ScopeItemStatus;
use App\Livewire\Approvals\ApprovalCenter;
use App\Livewire\Approvals\ApprovalDetailModal;
use App\Mail\ClientNegotiationMail;
use App\Models\AgentAction;
use App\Models\ScopeItem;
use App\Models\User;
use App\Services\Execution\ActionExecutionService;
use App\Services\Execution\ApprovalPayload;
use App\Services\Execution\EmailDraftRegenerator;
use App\Services\Execution\Exceptions\ApprovalExecutionException;
use Database\Seeders\ApprovalDemoSeeder;
use Database\Seeders\DemoScenarioSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\CreatesApprovalScenario;
use Tests\TestCase;

class ActionExecutionFlowTest extends TestCase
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

    public function test_approval_center_only_lists_actions_owned_by_authenticated_user(): void
    {
        [$user, $project] = $this->createApprovalScenario();

        Livewire::actingAs($user)
            ->test(ApprovalCenter::class)
            ->assertSee($project->title)
            ->assertSee('Rp750.000')
            ->assertSee('Review & Approve', false);

        $otherUser = User::factory()->create();

        Livewire::actingAs($otherUser)
            ->test(ApprovalCenter::class)
            ->assertDontSee($project->title);
    }

    public function test_approval_center_http_page_renders_with_seeded_pending_action(): void
    {
        $this->seed(DemoScenarioSeeder::class);
        $this->seed(ApprovalDemoSeeder::class);

        $user = User::query()->where('email', 'demo@sonex.app')->firstOrFail();

        $this->actingAs($user)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Approval Center')
            ->assertSee('Landing Page UMKM — Kopi Nusantara')
            ->assertSee('Review & Approve', false);
    }

    public function test_modal_prefills_draft_and_nominal_from_payload(): void
    {
        [$user, , $action] = $this->createApprovalScenario();

        Livewire::actingAs($user)
            ->test(ApprovalDetailModal::class, ['actionId' => $action->id])
            ->assertSet('tone', EmailTone::PROFESSIONAL->value)
            ->assertSet('finalAddonFee', 750000)
            ->assertSet('emailSubject', 'Penyesuaian Lingkup Proyek — Dashboard Admin & Ilustrasi')
            ->assertSee('Rp750.000');
    }

    public function test_approve_and_execute_generates_pdf_sends_mail_and_updates_project(): void
    {
        [$user, $project, $action] = $this->createApprovalScenario();

        Livewire::actingAs($user)
            ->test(ApprovalDetailModal::class, ['actionId' => $action->id])
            ->set('tone', EmailTone::FRIENDLY->value)
            ->set('emailSubject', 'Penawaran Add-On Dashboard Admin')
            ->set('emailBody', 'Halo Budi, ini penawaran add-on dashboard admin. Silakan balas email untuk konfirmasi.')
            ->set('finalAddonFee', 600000)
            ->call('approve')
            ->assertHasNoErrors()
            ->assertDispatched('approval-completed');

        $action->refresh();
        $project->refresh();

        $this->assertSame(ActionStatus::EXECUTED, $action->status);
        $this->assertSame($user->id, $action->approved_by);
        $this->assertSame(600000, $action->final_addon_fee);
        $this->assertSame(EmailTone::FRIENDLY, $action->selected_tone);
        $this->assertNotNull($action->executed_at);
        $this->assertNotNull($action->invoice_pdf_path);
        $this->assertSame('Penawaran Add-On Dashboard Admin', data_get($action->tool_payload, 'execution.email_subject'));

        Storage::disk('local')->assertExists($action->invoice_pdf_path);
        $pdf = Storage::disk('local')->get($action->invoice_pdf_path);
        $this->assertStringStartsWith('%PDF', $pdf);

        $this->assertSame(600000, $project->approved_addon_total);

        $scopeItem = ScopeItem::query()
            ->where('agent_action_id', $action->id)
            ->firstOrFail();

        $this->assertSame(600000, $scopeItem->addon_fee);
        $this->assertSame(4.0, (float) $scopeItem->estimated_hours);
        $this->assertSame(ScopeItemStatus::APPROVED_ADDON, $scopeItem->status);
        $this->assertTrue($scopeItem->is_addon);

        Mail::assertSent(ClientNegotiationMail::class, function (ClientNegotiationMail $mail) use ($project): bool {
            return $mail->hasTo($project->client_email)
                && $mail->subjectLine === 'Penawaran Add-On Dashboard Admin'
                && $mail->finalFee === 600000
                && count($mail->attachments()) === 1;
        });
    }

    public function test_reject_does_not_generate_pdf_or_send_email(): void
    {
        [$user, , $action] = $this->createApprovalScenario();

        Livewire::actingAs($user)
            ->test(ApprovalDetailModal::class, ['actionId' => $action->id])
            ->set('rejectionReason', 'Nominal terlalu rendah, negosiasi ulang manual.')
            ->call('reject')
            ->assertHasNoErrors()
            ->assertDispatched('approval-completed');

        $action->refresh();

        $this->assertSame(ActionStatus::REJECTED, $action->status);
        $this->assertSame('Nominal terlalu rendah, negosiasi ulang manual.', $action->rejection_reason);
        $this->assertNotNull($action->rejected_at);
        $this->assertNull($action->invoice_pdf_path);

        Mail::assertNothingSent();
        Storage::disk('local')->assertMissing('invoices/INV-TEST-2026-001.pdf');
    }

    public function test_same_action_cannot_be_executed_twice(): void
    {
        [$user, , $action] = $this->createApprovalScenario();
        $service = app(ActionExecutionService::class);

        $service->approveAndExecute($action, $user, $this->executionEdits());

        $action->refresh();
        $this->assertSame(ActionStatus::EXECUTED, $action->status);

        $this->expectException(ApprovalExecutionException::class);
        $service->approveAndExecute($action, $user, $this->executionEdits());
    }

    public function test_retry_failed_action_does_not_duplicate_scope_item_or_project_total(): void
    {
        [$user, $project, $action] = $this->createApprovalScenario();

        $project->forceFill(['approved_addon_total' => 600000])->save();

        ScopeItem::query()->create([
            'project_id' => $project->id,
            'agent_action_id' => $action->id,
            'title' => 'Add-On: Pembuatan Dashboard Admin',
            'description' => 'Item dari percobaan eksekusi sebelumnya.',
            'is_addon' => true,
            'estimated_hours' => 4,
            'addon_fee' => 600000,
            'status' => ScopeItemStatus::APPROVED_ADDON,
        ]);

        $action->forceFill([
            'status' => ActionStatus::FAILED,
            'execution_error' => 'SMTP timeout.',
            'final_addon_fee' => 600000,
        ])->save();

        $service = app(ActionExecutionService::class);
        $service->approveAndExecute($action->fresh(), $user, $this->executionEdits(600000));

        $action->refresh();
        $project->refresh();

        $this->assertSame(ActionStatus::EXECUTED, $action->status);
        $this->assertSame(1, ScopeItem::query()->where('agent_action_id', $action->id)->count());
        $this->assertSame(600000, $project->approved_addon_total);

        Mail::assertSent(ClientNegotiationMail::class);
    }

    public function test_preview_and_download_routes_are_authorized_and_serve_pdf(): void
    {
        [$user, , $action] = $this->createApprovalScenario();
        $service = app(ActionExecutionService::class);
        $executed = $service->approveAndExecute($action, $user, $this->executionEdits());

        $this->actingAs($user)
            ->get(route('approvals.preview-pdf', ['action' => $executed->id, 'fee' => 600000]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($user)
            ->get(route('approvals.download-pdf', $executed))
            ->assertOk()
            ->assertDownload($executed->invoice_number.'.pdf');

        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->get(route('approvals.preview-pdf', $executed))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->get(route('approvals.download-pdf', $executed))
            ->assertForbidden();
    }

    public function test_execution_service_rejects_other_users(): void
    {
        [, , $action] = $this->createApprovalScenario();
        $otherUser = User::factory()->create();

        $this->expectException(AuthorizationException::class);

        app(ActionExecutionService::class)->approveAndExecute($action, $otherUser, $this->executionEdits());
    }

    public function test_other_user_cannot_open_action_from_approval_center(): void
    {
        [, , $action] = $this->createApprovalScenario();
        $otherUser = User::factory()->create();

        Livewire::actingAs($otherUser)
            ->test(ApprovalCenter::class)
            ->call('openAction', $action->id)
            ->assertStatus(404);
    }

    public function test_client_negotiation_email_view_renders_with_summary_and_total(): void
    {
        [, $project, $action] = $this->createApprovalScenario();
        $payload = ApprovalPayload::fromAction($action);

        $mail = new ClientNegotiationMail(
            recipient: $project->client_email,
            subjectLine: $payload->subject,
            bodyText: $payload->body,
            invoicePath: 'invoices/INV-TEST-2026-001.pdf',
            invoiceNumber: $payload->invoiceNumber,
            clientName: $project->client_name,
            projectTitle: $project->title,
            freelancerName: $project->user->name,
            freelancerEmail: $project->user->email,
            items: $payload->items,
            finalFee: $payload->finalFee,
            notes: $payload->notes,
        );

        $html = $mail->render();

        $this->assertStringContainsString('Total Add-On Final', $html);
        $this->assertStringContainsString('Rp750.000', $html);
        $this->assertStringContainsString($project->title, $html);
    }

    public function test_approval_demo_seeder_creates_pending_action_with_three_tone_drafts(): void
    {
        $this->seed(DemoScenarioSeeder::class);
        $this->seed(ApprovalDemoSeeder::class);

        $action = AgentAction::query()
            ->where('invoice_number', 'INV-DEMO-2026-001')
            ->firstOrFail();

        $this->assertSame(ActionStatus::PENDING_APPROVAL, $action->status);
        $this->assertSame(750000, $action->final_addon_fee);
        $this->assertCount(3, $action->tool_payload['email_drafts']);
        $this->assertSame('OUT_OF_SCOPE', $action->tool_payload['comparison_data']['verdict']);
    }

    public function test_payload_normalizer_accepts_alternative_phase_three_keys(): void
    {
        [$user, , $action] = $this->createApprovalScenario(
            ['selected_tone' => EmailTone::FRIENDLY, 'final_addon_fee' => 0],
            [
                'comparison_data' => [],
                'email_drafts' => [],
                'invoice_items' => [],
                'pricing' => null,
                'drafts' => [
                    ['tone' => 'friendly', 'subject' => 'Subjek dari Fase 3', 'body' => 'Isi dari Fase 3'],
                ],
                'line_items' => [
                    ['name' => 'Item Alternatif', 'hours' => 2, 'rate' => 100000, 'subtotal' => 250000],
                ],
                'final_addon_fee' => null,
                'total' => 250000,
                'comparison' => ['new_request' => 'Permintaan alternatif dari Fase 3'],
            ]
        );

        $payload = ApprovalPayload::fromAction($action->fresh());

        $this->assertSame('Subjek dari Fase 3', $payload->subject);
        $this->assertSame('Isi dari Fase 3', $payload->body);
        $this->assertSame(250000, $payload->finalFee);
        $this->assertSame('Item Alternatif', $payload->items[0]['title']);
        $this->assertSame(250000, $payload->items[0]['subtotal']);
        $this->assertSame('Permintaan alternatif dari Fase 3', $payload->comparison['new_request']);
    }

    public function test_tone_regeneration_uses_gemini_and_updates_email_fields(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'subject' => 'Subjek dari Gemini',
                                'body' => 'Isi email dari Gemini.',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        [$user, , $action] = $this->createApprovalScenario();

        Livewire::actingAs($user)
            ->test(ApprovalDetailModal::class, ['actionId' => $action->id])
            ->set('tone', EmailTone::FIRM->value)
            ->set('regenerationInstruction', 'Buat lebih singkat dan tegas.')
            ->call('regenerate')
            ->assertHasNoErrors()
            ->assertSet('emailSubject', 'Subjek dari Gemini')
            ->assertSet('emailBody', 'Isi email dari Gemini.');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'generateContent'));
    }

    public function test_regeneration_masks_pii_before_sending_prompt_to_gemini(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'subject' => 'Subjek aman',
                                'body' => 'Isi email aman.',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        [, , $action] = $this->createApprovalScenario([], [
            'comparison_data' => [
                'new_request' => 'Tolong hubungi saya di budi.rahasia@example.com atau 081234567890 ya.',
            ],
        ]);

        app(EmailDraftRegenerator::class)->regenerate(
            $action,
            EmailTone::PROFESSIONAL,
            '',
            750000
        );

        Http::assertSent(function ($request): bool {
            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE) ?: '';

            return ! str_contains($body, 'budi.rahasia@example.com')
                && ! str_contains($body, '081234567890')
                && str_contains($body, '[EMAIL]')
                && str_contains($body, '[PHONE]');
        });
    }

    private function executionEdits(int $finalFee = 750000): array
    {
        return [
            'selected_tone' => EmailTone::PROFESSIONAL->value,
            'email_subject' => 'Penyesuaian Lingkup Proyek',
            'email_body' => 'Halo Budi, ini penawaran add-on untuk pekerjaan tambahan. Silakan balas email untuk konfirmasi.',
            'final_addon_fee' => $finalFee,
        ];
    }
}
