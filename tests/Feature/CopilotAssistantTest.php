<?php

namespace Tests\Feature;

use App\Livewire\Agent\CopilotAssistant;
use App\Models\CopilotConversation;
use App\Models\CopilotMessage;
use App\Models\Project;
use App\Models\User;
use App\Services\Agent\CopilotService;
use App\Services\Agent\ToolRegistry;
use Database\Seeders\DemoScenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CopilotAssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_copilot_registry_exposes_only_safe_read_and_calculator_tools(): void
    {
        $service = app(CopilotService::class);
        $globalRegistry = $service->buildRegistry(null);
        $projectRegistry = $service->buildRegistry(new Project);

        $this->assertSame(
            ['get_workspace_summary', 'calculate_addon_price'],
            $globalRegistry->names()
        );

        $this->assertSame(
            ['get_workspace_summary', 'calculate_addon_price', 'get_project_baseline'],
            $projectRegistry->names()
        );

        foreach (ToolRegistry::PRIVILEGED_TOOLS as $privileged) {
            $this->assertFalse($globalRegistry->has($privileged));
            $this->assertFalse($projectRegistry->has($privileged));
        }

        $this->assertFalse($globalRegistry->has('create_approval_task'));
        $this->assertFalse($projectRegistry->has('create_approval_task'));
    }

    public function test_interactive_copilot_calls_real_database_tools_masks_pii_and_persists_conversation(): void
    {
        config(['sonex.gemini.api_key' => 'test-gemini-key']);

        $this->seed(DemoScenarioSeeder::class);
        $user = User::query()->where('email', 'demo@sonex.app')->firstOrFail();
        $project = Project::query()
            ->where('user_id', $user->id)
            ->where('title', 'Landing Page UMKM — Kopi Nusantara')
            ->firstOrFail();

        $capturedFirstRequestBody = null;

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'id' => 'copilot_call_1',
                                    'name' => 'get_workspace_summary',
                                    'args' => [],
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
                                    'id' => 'copilot_call_2',
                                    'name' => 'calculate_addon_price',
                                    'args' => [
                                        'additional_hours' => 4,
                                        'complexity_level' => 'medium',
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
                                'text' => 'Berdasarkan tarif Anda, simulasi 4 jam kompleksitas medium adalah Rp720.000. Anda bisa menghubungi nomor [PHONE_1] setelah draf disiapkan.',
                            ]],
                        ],
                        'finishReason' => 'STOP',
                    ]],
                ], 200),
        ]);

        // Halaman penuh /assistant dapat diakses freelancer (sidebar tetap Asisten AI, asisten bernama Solve, tanpa teks Gemini)
        $this->actingAs($user)
            ->get(route('assistant.index'))
            ->assertOk()
            ->assertSee('Asisten AI')
            ->assertSee('Solve')
            ->assertDontSee('Gemini');

        Livewire::actingAs($user)
            ->test(CopilotAssistant::class, ['projectId' => $project->id, 'embedded' => true])
            ->set('prompt', 'Klien dengan WA 0812-3344-5566 minta fitur tambahan 4 jam medium, berapa estimasi harganya?')
            ->set('maskPii', true)
            ->call('send')
            ->assertSet('errorMessage', null)
            ->assertSet('prompt', '')
            ->assertSee('Rp720.000')
            ->assertSee('0812-3344-5566');

        Http::assertSent(function (Request $request) use (&$capturedFirstRequestBody): bool {
            if ($capturedFirstRequestBody === null) {
                $capturedFirstRequestBody = $request->body();
            }

            return true;
        });

        // Nomor WA mentah harus sudah disamarkan menjadi [PHONE_1] sebelum keluar ke Gemini API
        $this->assertNotNull($capturedFirstRequestBody);
        $this->assertStringContainsString('Anda adalah Solve', $capturedFirstRequestBody);
        $this->assertStringNotContainsString('0812-3344-5566', $capturedFirstRequestBody);
        $this->assertStringContainsString('[PHONE_1]', $capturedFirstRequestBody);

        $messages = CopilotMessage::query()
            ->where('user_id', $user->id)
            ->where('project_id', $project->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $messages);
        $this->assertSame('user', $messages[0]->role);
        $this->assertSame('assistant', $messages[1]->role);
        $this->assertSame(['get_workspace_summary', 'calculate_addon_price'], $messages[1]->tool_calls);
    }

    public function test_copilot_isolates_projects_between_users(): void
    {
        $this->seed(DemoScenarioSeeder::class);
        $owner = User::query()->where('email', 'demo@sonex.app')->firstOrFail();
        $ownerProject = $owner->projects()->firstOrFail();

        CopilotMessage::query()->create([
            'user_id' => $owner->id,
            'project_id' => $ownerProject->id,
            'role' => 'assistant',
            'content' => 'Strategi rahasia hanya untuk pemilik proyek.',
            'created_at' => now(),
        ]);

        $otherUser = User::factory()->create();

        Livewire::actingAs($otherUser)
            ->test(CopilotAssistant::class)
            ->set('selectedProjectFilter', (string) $ownerProject->id)
            ->assertSet('projectId', null)
            ->assertDontSee('Strategi rahasia hanya untuk pemilik proyek.');
    }

    public function test_copilot_renders_markdown_safely_and_strips_raw_html_xss(): void
    {
        $user = User::factory()->create();

        CopilotMessage::query()->create([
            'user_id' => $user->id,
            'project_id' => null,
            'role' => 'assistant',
            'content' => "Halo **Raka**, cek *workspace* dan `rate_card`.\n\n- Item satu\n<script>alert('xss')</script>",
            'created_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test(CopilotAssistant::class)
            ->assertSeeHtml('<strong>Raka</strong>')
            ->assertSeeHtml('<em>workspace</em>')
            ->assertSeeHtml('<code>rate_card</code>')
            ->assertSeeHtml('<li>Item satu</li>')
            ->assertDontSeeHtml('<script>');
    }

    public function test_copilot_accepts_direct_submitted_prompt_argument_and_clears_prompt(): void
    {
        config(['sonex.gemini.api_key' => 'test-gemini-key']);

        $user = User::factory()->create();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [[
                            'text' => 'Berikut ringkasan proyek Anda saat ini.',
                        ]],
                    ],
                    'finishReason' => 'STOP',
                ]],
            ], 200),
        ]);

        Livewire::actingAs($user)
            ->test(CopilotAssistant::class)
            ->call('send', 'Ringkas proyek saya')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', null)
            ->assertSet('prompt', '')
            ->assertDispatched('copilot-message-sent')
            ->assertSee('Ringkas proyek saya')
            ->assertSee('Berikut ringkasan proyek Anda saat ini.');

        $messages = CopilotMessage::query()->where('user_id', $user->id)->orderBy('id')->get();
        $this->assertCount(2, $messages);
        $this->assertSame('Ringkas proyek saya', $messages[0]->content);
        $this->assertSame('Berikut ringkasan proyek Anda saat ini.', $messages[1]->content);
    }

    public function test_owner_can_switch_project_context_filter_without_mutating_reactive_prop(): void
    {
        $user = User::factory()->create();
        $project = Project::query()->forceCreate([
            'user_id' => $user->id,
            'title' => 'Landing Page UMKM',
            'client_name' => 'Budi',
            'client_email' => 'budi@example.com',
            'raw_brief' => 'Brief proyek.',
            'base_budget' => 1500000,
            'approved_addon_total' => 0,
            'max_revisions' => 2,
            'used_revisions' => 0,
        ]);

        CopilotMessage::query()->create([
            'user_id' => $user->id,
            'project_id' => null,
            'role' => 'assistant',
            'content' => 'Pesan konteks global.',
            'created_at' => now(),
        ]);

        CopilotMessage::query()->create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'role' => 'assistant',
            'content' => 'Pesan konteks khusus Landing Page UMKM.',
            'created_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test(CopilotAssistant::class)
            ->assertSee('Pesan konteks global.')
            ->assertDontSee('Pesan konteks khusus Landing Page UMKM.')
            ->set('selectedProjectFilter', (string) $project->id)
            ->assertSet('projectId', null)
            ->assertSet('selectedProjectFilter', (string) $project->id)
            ->assertSee('Pesan konteks khusus Landing Page UMKM.')
            ->assertDontSee('Pesan konteks global.')
            ->set('selectedProjectFilter', '')
            ->assertSet('projectId', null)
            ->assertSee('Pesan konteks global.')
            ->assertDontSee('Pesan konteks khusus Landing Page UMKM.');
    }

    public function test_solve_supports_multimodal_photo_and_document_attachments_with_authorization_and_cleanup(): void
    {
        config()->set('sonex.gemini.api_key', 'test-gemini-key');

        $user = User::factory()->create();
        $intruder = User::factory()->create();

        // 1. Tolak berkas berbahaya (.php) dengan 422
        $this->actingAs($user)
            ->call(
                'POST',
                route('assistant.attachments.upload'),
                [],
                [],
                [],
                [
                    'CONTENT_TYPE' => 'application/octet-stream',
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_X_SONEX_CHUNK_INDEX' => '0',
                    'HTTP_X_SONEX_TOTAL_CHUNKS' => '1',
                    'HTTP_X_SONEX_FILE_NAME' => rawurlencode('shell.php'),
                ],
                '<?php echo "nope";'
            )
            ->assertStatus(422);

        // 2. Unggah foto PNG 1x1 valid secara chunked
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true);
        $uploadId = (string) \Illuminate\Support\Str::uuid();
        $part1 = substr($pngBytes, 0, 32);
        $part2 = substr($pngBytes, 32);

        $this->actingAs($user)
            ->call(
                'POST',
                route('assistant.attachments.upload'),
                [],
                [],
                [],
                [
                    'CONTENT_TYPE' => 'application/octet-stream',
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_X_SONEX_UPLOAD_ID' => $uploadId,
                    'HTTP_X_SONEX_CHUNK_INDEX' => '0',
                    'HTTP_X_SONEX_TOTAL_CHUNKS' => '2',
                    'HTTP_X_SONEX_FILE_NAME' => rawurlencode('screenshot-klien.png'),
                ],
                $part1
            )
            ->assertOk()
            ->assertJson(['complete' => false]);

        $uploadRes = $this->actingAs($user)
            ->call(
                'POST',
                route('assistant.attachments.upload'),
                [],
                [],
                [],
                [
                    'CONTENT_TYPE' => 'application/octet-stream',
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_X_SONEX_UPLOAD_ID' => $uploadId,
                    'HTTP_X_SONEX_CHUNK_INDEX' => '1',
                    'HTTP_X_SONEX_TOTAL_CHUNKS' => '2',
                    'HTTP_X_SONEX_FILE_NAME' => rawurlencode('screenshot-klien.png'),
                ],
                $part2
            )
            ->assertCreated()
            ->assertJson([
                'complete' => true,
                'kind' => 'image',
                'mime' => 'image/png',
                'name' => 'screenshot-klien.png',
            ]);

        $token = (string) $uploadRes->json('attachment_token');

        $capturedPayload = null;
        Http::fake(function ($request) use (&$capturedPayload) {
            $capturedPayload = $request->data();

            return Http::response([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [['text' => 'Saya sudah memeriksa screenshot yang Anda kirimkan.']],
                    ],
                    'finishReason' => 'STOP',
                ]],
            ], 200);
        });

        // 3. Kirim ke Solve hanya dengan lampiran + caption singkat -> inlineData image/png terkirim ke Gemini
        Livewire::actingAs($user)
            ->test(CopilotAssistant::class)
            ->call('send', 'Tolong cek screenshot ini', $token)
            ->assertSet('errorMessage', null)
            ->assertSee('Saya sudah memeriksa screenshot yang Anda kirimkan.');

        $lastContentParts = data_get($capturedPayload, 'contents.0.parts', []);
        $this->assertSame('image/png', data_get($lastContentParts, '0.inlineData.mimeType'));
        $this->assertSame(base64_encode($pngBytes), data_get($lastContentParts, '0.inlineData.data'));

        $savedMsg = CopilotMessage::query()
            ->where('user_id', $user->id)
            ->where('role', 'user')
            ->latest('id')
            ->firstOrFail();

        $storedPath = $savedMsg->attachment_path;
        $this->assertNotNull($storedPath);
        $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('local')->exists($storedPath));

        // 4. Otorisasi unduh: pemilik OK (200), user asing ditolak (403)
        $this->actingAs($user)
            ->get(route('assistant.attachments.download', ['message' => $savedMsg->id]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($intruder)
            ->get(route('assistant.attachments.download', ['message' => $savedMsg->id]))
            ->assertForbidden();

        // 5. Bersihkan riwayat chat -> berkas di storage private ikut terhapus
        Livewire::actingAs($user)
            ->test(CopilotAssistant::class)
            ->call('clearConversation');

        $this->assertFalse(\Illuminate\Support\Facades\Storage::disk('local')->exists($storedPath));
    }

    public function test_solve_recents_new_chat_pin_rename_search_delete_and_user_isolation(): void
    {
        config()->set('sonex.gemini.api_key', 'test-gemini-key');

        $user = User::factory()->create();
        $intruder = User::factory()->create();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => 'Jawaban sesi pertama.']],
                        ],
                        'finishReason' => 'STOP',
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => 'Jawaban sesi kedua.']],
                        ],
                        'finishReason' => 'STOP',
                    ]],
                ], 200),
        ]);

        // 1. Kirim pesan pertama -> otomatis buat sesi di Recents
        $component = Livewire::actingAs($user)->test(CopilotAssistant::class);
        $component->call('send', 'Strategi negosiasi revisi logo')
            ->assertSee('Jawaban sesi pertama.');

        $firstConvId = $component->get('activeConversationId');
        $this->assertNotNull($firstConvId);

        // 2. Klik New chat -> kirim pesan kedua -> terbentuk sesi terpisah
        $component->call('startNewChat')
            ->assertSet('activeConversationId', null)
            ->assertSet('isNewChatDraft', true)
            ->assertDontSee('Jawaban sesi pertama.')
            ->call('send', 'Simulasi harga modul pembayaran')
            ->assertSee('Jawaban sesi kedua.')
            ->assertDontSee('Jawaban sesi pertama.');

        $secondConvId = $component->get('activeConversationId');
        $this->assertNotNull($secondConvId);
        $this->assertNotSame($firstConvId, $secondConvId);

        // 3. Pin & Rename sesi pertama
        $component->call('togglePinConversation', $firstConvId)
            ->call('renameConversation', $firstConvId, 'Negosiasi Logo UMKM')
            ->assertSee('Pinned')
            ->assertSee('Negosiasi Logo UMKM');

        // 4. Pindah balik ke sesi pertama lalu cari di Recents -> hanya sesi pertama yang cocok di sidebar
        $component->call('selectConversation', $firstConvId)
            ->assertSet('activeConversationId', $firstConvId)
            ->assertSee('Jawaban sesi pertama.')
            ->set('searchQuery', 'Negosiasi')
            ->assertViewHas('pinnedConversations', fn ($list): bool => $list->pluck('id')->all() === [$firstConvId])
            ->assertViewHas('recentConversations', fn ($list): bool => $list->isEmpty())
            ->assertSee('Negosiasi Logo UMKM')
            ->assertDontSee('Simulasi harga modul pembayaran')
            ->set('searchQuery', '');

        // 6. User asing TIDAK boleh select, pin, rename, atau hapus sesi milik user ini (IDOR guard)
        Livewire::actingAs($intruder)
            ->test(CopilotAssistant::class)
            ->call('selectConversation', $firstConvId)
            ->assertSet('activeConversationId', null)
            ->call('togglePinConversation', $firstConvId)
            ->call('renameConversation', $firstConvId, 'Dibajak')
            ->call('deleteConversation', $firstConvId);

        $firstConv = \App\Models\CopilotConversation::query()->findOrFail($firstConvId);
        $this->assertTrue($firstConv->is_pinned);
        $this->assertSame('Negosiasi Logo UMKM', $firstConv->title);

        // 7. Pemilik menghapus sesi pertama -> terhapus dari DB
        Livewire::actingAs($user)
            ->test(CopilotAssistant::class)
            ->call('selectConversation', $firstConvId)
            ->call('deleteConversation', $firstConvId)
            ->assertSet('activeConversationId', null)
            ->assertSet('isNewChatDraft', true);

        $this->assertDatabaseMissing('copilot_conversations', ['id' => $firstConvId]);
    }

    public function test_live_ai_status_callbacks_and_copilot_activity_summary(): void
    {
        config()->set('sonex.gemini.api_key', 'test-gemini-key');

        $user = User::factory()->create(['auto_mask_pii' => true]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'get_workspace_summary',
                                    'args' => ['status_filter' => 'active'],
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
                            'parts' => [['text' => 'Ringkasan proyek Anda sudah siap.']],
                        ],
                        'finishReason' => 'STOP',
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => json_encode([
                                'title' => 'Website Company Profile',
                                'client_name' => 'Budi',
                                'client_email' => 'budi@example.com',
                                'base_budget' => 3000000,
                                'max_revisions' => 2,
                                'deadline' => '2027-02-01',
                                'scope_items' => [['title' => 'Landing Page', 'description' => 'Halaman utama']],
                                'red_flags' => [],
                                'risk_score' => 10,
                                'audit_summary' => 'Brief cukup jelas.',
                            ])]],
                        ],
                        'finishReason' => 'STOP',
                    ]],
                ], 200),
        ]);

        // 1. CopilotService emits real-time status updates matching tool execution
        $copilotStatuses = [];
        $reply = app(\App\Services\Agent\CopilotService::class)->ask(
            user: $user,
            question: 'Ringkas proyek aktif saya',
            onStatus: function (string $status) use (&$copilotStatuses): void {
                $copilotStatuses[] = $status;
            },
        );

        $this->assertSame([
            'Memahami pertanyaan…',
            'Membaca ringkasan seluruh proyek Anda…',
            'Menyusun jawaban berdasarkan data proyek…',
        ], $copilotStatuses);
        $this->assertSame('Membaca data seluruh proyek', $reply->activitySummary());
        $this->assertCount(1, $reply->activitySteps());

        // 2. Plain message without tools produces null summary (clean bubble)
        $plainMsg = new CopilotMessage(['role' => 'assistant', 'content' => 'Halo!', 'tool_calls' => null]);
        $this->assertNull($plainMsg->activitySummary());
        $this->assertSame([], $plainMsg->activitySteps());

        // 3. Multi-tool message produces count summary
        $multiMsg = new CopilotMessage([
            'role' => 'assistant',
            'content' => 'Estimasi siap.',
            'tool_calls' => ['get_project_baseline', 'calculate_addon_price'],
        ]);
        $this->assertSame('Memeriksa 2 sumber data SONEX', $multiMsg->activitySummary());
        $this->assertCount(2, $multiMsg->activitySteps());

        // 4. AgentService::auditBrief emits real-time status updates
        $auditStatuses = [];
        app(\App\Services\Agent\AgentService::class)->auditBrief(
            user: $user,
            rawText: 'Brief pembuatan website company profile untuk Budi (budi@example.com), budget Rp3.000.000, revisi 2 kali.',
            maskPii: true,
            onStatus: function (string $status) use (&$auditStatuses): void {
                $auditStatuses[] = $status;
            },
        );

        $this->assertContains('Menyamarkan data sensitif (PII)…', $auditStatuses);
        $this->assertContains('Mengaudit isi brief & mendeteksi Red Flags…', $auditStatuses);
        $this->assertContains('Menyusun daftar scope & menghitung skor risiko…', $auditStatuses);
    }

    public function test_cancel_endpoint_and_cooperative_stop_prevent_saving_cancelled_prompt(): void
    {
        config(['sonex.gemini.api_key' => 'test-key']);

        $user = User::factory()->create();
        $requestId = 'req-stop-demo-123456';

        // 1. Endpoint /assistant/cancel menandai request_id sebagai dibatalkan untuk user aktif
        $this->actingAs($user)
            ->postJson(route('assistant.cancel'), ['request_id' => $requestId])
            ->assertOk()
            ->assertJson(['cancelled' => true]);

        $this->assertTrue(CopilotService::isCancelled($user->id, $requestId));

        Http::fake();

        // 2. Livewire send() menghormati status cancel: tidak memanggil Gemini, tidak error, dan tidak menyimpan pesan ke DB
        Livewire::actingAs($user)
            ->test(CopilotAssistant::class)
            ->call('send', 'Prompt yang salah ketik', null, $requestId)
            ->assertSet('errorMessage', null);

        Http::assertNothingSent();
        $this->assertSame(0, CopilotMessage::query()->where('user_id', $user->id)->count());
        $this->assertSame(0, CopilotConversation::query()->where('user_id', $user->id)->count());
        $this->assertFalse(CopilotService::isCancelled($user->id, $requestId));
    }
}
