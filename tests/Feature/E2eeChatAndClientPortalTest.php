<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Enums\ScopeItemStatus;
use App\Livewire\Chat\ClientChatPortal;
use App\Livewire\Chat\ProjectChatWorkspace;
use App\Mail\ClientPortalOtpMail;
use App\Models\AgentAction;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\ProjectClientDevice;
use App\Models\User;
use App\Services\Chat\ClientPortalAuthService;
use App\Services\Execution\ActionExecutionService;
use Database\Seeders\DemoScenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class E2eeChatAndClientPortalTest extends TestCase
{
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

    /**
     * @return array{0: User, 1: Project}
     */
    private function seedDemoProject(): array
    {
        $this->seed(DemoScenarioSeeder::class);

        $user = User::query()->where('email', 'demo@sonex.app')->firstOrFail();
        $project = Project::query()
            ->where('user_id', $user->id)
            ->where('title', 'Landing Page UMKM — Kopi Nusantara')
            ->firstOrFail();

        $project->ensureChatRoomToken();

        return [$user, $project->fresh()];
    }

    /**
     * @return array<string, mixed>
     */
    private function sampleEcP256Jwk(string $xSeed = 'MKBCTNIcKUSDii11ySs3526iDZ8AiTo7Tu6KPAqv7D4'): array
    {
        return [
            'kty' => 'EC',
            'crv' => 'P-256',
            'x' => $xSeed,
            'y' => '4Etl6SRW2YiLUrN5vfvVHuhp7x8PxltmWWlbbM4IFyM',
            'ext' => true,
        ];
    }

    public function test_client_portal_enforces_one_time_gmail_otp_and_binds_trusted_device_cookie(): void
    {
        [, $project] = $this->seedDemoProject();

        // 1. Kunjungan pertama tanpa cookie harus menampilkan gerbang OTP, bukan isi hub
        $this->get(route('client.portal', ['token' => $project->chat_room_token]))
            ->assertOk()
            ->assertSee('Verifikasi Perangkat Klien (1x Saja)')
            ->assertDontSee('Deliverable yang Disepakati');

        // 2. Email asing ditolak & tidak mengirim OTP
        Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->set('emailInput', 'orang.iseng@gmail.com')
            ->call('requestOtp')
            ->assertSet('otpSent', false)
            ->assertSee('tidak sesuai dengan email klien resmi');

        Mail::assertNothingSent();

        // 3. Email klien resmi berhasil memicu pengiriman 6 digit OTP ke inbox resmi
        $capturedCode = null;

        $portalTest = Livewire::test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->set('emailInput', $project->client_email)
            ->call('requestOtp')
            ->assertSet('otpSent', true);

        Mail::assertSent(ClientPortalOtpMail::class, function (ClientPortalOtpMail $mail) use ($project, &$capturedCode): bool {
            $capturedCode = $mail->code;

            return $mail->hasTo($project->client_email) && strlen($mail->code) === 6;
        });

        $this->assertNotNull($capturedCode);

        // 4. Kode OTP salah ditolak
        $wrongCode = $capturedCode === '000000' ? '999999' : '000000';
        $portalTest
            ->set('otpInput', $wrongCode)
            ->call('verifyOtp')
            ->assertSet('deviceId', null)
            ->assertSee('Kode verifikasi salah');

        $this->assertSame(0, ProjectClientDevice::query()->count());

        // 5. Kode OTP benar mengikat perangkat & langsung membuka Client Project Hub
        $portalTest
            ->set('otpInput', $capturedCode)
            ->call('verifyOtp')
            ->assertNotSet('deviceId', null)
            ->assertSee('Ringkasan Progres Proyek')
            ->assertSee('Deliverable yang Disepakati');

        $device = ProjectClientDevice::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertSame($project->client_email, $device->verified_email);
        $this->assertTrue($device->isActive());

        // 6. Kunjungan berikutnya dengan cookie perangkat terpercaya langsung masuk tanpa OTP lagi
        $rawToken = bin2hex(random_bytes(32));
        $device->update(['device_token_hash' => hash('sha256', $rawToken)]);

        $cookieName = app(ClientPortalAuthService::class)->cookieName($project);

        $this->withCookie($cookieName, $rawToken)
            ->get(route('client.portal', ['token' => $project->chat_room_token]))
            ->assertOk()
            ->assertSee('Ringkasan Progres Proyek')
            ->assertSee('Deliverable yang Disepakati')
            ->assertDontSee('Verifikasi Perangkat Klien (1x Saja)');
    }

    public function test_manual_two_way_e2ee_chat_stores_only_ciphertext_and_burns_zero_gemini_tokens(): void
    {
        Http::fake();

        [$user, $project] = $this->seedDemoProject();

        $rawDeviceToken = bin2hex(random_bytes(32));
        $device = ProjectClientDevice::query()->create([
            'project_id' => $project->id,
            'verified_email' => $project->client_email,
            'device_label' => 'Chrome · Android',
            'device_token_hash' => hash('sha256', $rawDeviceToken),
            'verified_at' => now(),
            'last_active_at' => now(),
        ]);

        $freelancerPubJson = json_encode($this->sampleEcP256Jwk(), JSON_THROW_ON_ERROR);
        $clientPubJson = json_encode($this->sampleEcP256Jwk('WKn-ZIGevcwGIyyrzFoZNBdaq9_TsqzGl96oc0CWuis'), JSON_THROW_ON_ERROR);

        // Freelancer mempublikasikan public key & mengirim pesan terenkripsi manual
        $cipherFromFreelancer = base64_encode('encrypted-bytes-freelancer-1');
        $iv1 = base64_encode(random_bytes(12));

        $freelancerRoom = Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id])
            ->call('publishPublicKey', $freelancerPubJson)
            ->call('sendEncryptedMessage', $cipherFromFreelancer, $iv1);

        // Klien mempublikasikan public key & membalas terenkripsi
        $cookieName = app(ClientPortalAuthService::class)->cookieName($project);
        $cipherFromClient = base64_encode('encrypted-bytes-client-reply');
        $iv2 = base64_encode(random_bytes(12));

        Livewire::withCookies([$cookieName => $rawDeviceToken])
            ->test(ClientChatPortal::class, ['token' => $project->chat_room_token])
            ->call('publishPublicKey', $clientPubJson)
            ->call('sendEncryptedMessage', $cipherFromClient, $iv2);

        // Freelancer membungkus room key AES-256 untuk perangkat klien via ECDH
        $wrappedKey = base64_encode('ecdh-wrapped-aes-room-key');
        $wrapIv = base64_encode(random_bytes(12));

        $freelancerRoom->call('storeWrappedKeyForDevice', $device->id, $wrappedKey, $wrapIv, $freelancerPubJson);

        $device->refresh();
        $this->assertSame($wrappedKey, $device->encrypted_room_key);
        $this->assertSame($wrapIv, $device->key_wrap_iv);

        // Database hanya menyimpan ciphertext + iv, bukan plaintext!
        $this->assertDatabaseHas('chat_messages', [
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_FREELANCER,
            'ciphertext' => $cipherFromFreelancer,
            'iv' => $iv1,
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'ciphertext' => $cipherFromClient,
            'iv' => $iv2,
        ]);

        // Wajib 0 pemanggilan Gemini API selama chat manual 2-arah!
        Http::assertNothingSent();
    }

    public function test_on_demand_ai_scope_check_locks_hitl_and_approval_posts_invoice_card_with_protected_client_download(): void
    {
        [$user, $project] = $this->seedDemoProject();

        $clientMsg = ChatMessage::query()->create([
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'sender_name' => $project->client_name,
            'ciphertext' => base64_encode('ciphertext-only'),
            'iv' => base64_encode(random_bytes(12)),
            'created_at' => now(),
        ]);

        $decryptedOnDemandText = 'Mas, tolong tambahin modul dashboard admin produk dan integrasi payment gateway besok ya.';

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'id' => 'call_1',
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
                                    'id' => 'call_2',
                                    'name' => 'calculate_addon_price',
                                    'args' => [
                                        'additional_hours' => 6,
                                        'complexity_level' => 'medium',
                                        'item_breakdown' => [
                                            ['title' => 'Dashboard Admin & Payment Gateway', 'hours' => 6],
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
                                    'id' => 'call_3',
                                    'name' => 'create_approval_task',
                                    'args' => [
                                        'addon_title' => 'Dashboard Admin & Payment Gateway',
                                        'ai_reasoning' => 'Dashboard admin dan payment gateway berada di luar kesepakatan landing page statis.',
                                        'email_subject' => 'Penyesuaian Scope — Dashboard Admin & Payment Gateway',
                                        'draft_professional' => 'Halo Pak Budi, berikut penawaran addendum resmi.',
                                        'draft_friendly' => 'Halo Mas Budi, ini estimasi tambahan fitur barunya ya.',
                                        'draft_firm' => 'Pak Budi, fitur tambahan ini memerlukan persetujuan addendum.',
                                    ],
                                ],
                            ]],
                        ],
                        'finishReason' => 'STOP',
                    ]],
                ], 200),
        ]);

        // Freelancer menekan tombol "Cek Scope AI" secara on-demand pada pesan klien tersebut
        Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id])
            ->call('analyzeSelectedMessagesOnDemand', [$clientMsg->id], $decryptedOnDemandText)
            ->assertSet('rightTab', 'radar')
            ->assertSee('SCOPE CREEP TERDETEKSI');

        $clientMsg->refresh();
        $this->assertNotNull($clientMsg->flagged_action_id);

        /** @var AgentAction $action */
        $action = AgentAction::query()->findOrFail($clientMsg->flagged_action_id);
        $this->assertSame(ActionStatus::PENDING_APPROVAL, $action->status);

        // Sebelum disetujui, klien tidak bisa mengunduh PDF (404)
        $rawDeviceToken = bin2hex(random_bytes(32));
        $device = ProjectClientDevice::query()->create([
            'project_id' => $project->id,
            'verified_email' => $project->client_email,
            'device_label' => 'Safari · macOS',
            'device_token_hash' => hash('sha256', $rawDeviceToken),
            'verified_at' => now(),
            'last_active_at' => now(),
        ]);
        $cookieName = app(ClientPortalAuthService::class)->cookieName($project);

        $this->withCookie($cookieName, $rawDeviceToken)
            ->get(route('client.invoices.download', ['token' => $project->chat_room_token, 'action' => $action->id]))
            ->assertNotFound();

        // Freelancer menyetujui & mengeksekusi aksi HITL
        app(ActionExecutionService::class)->approveAndExecute($action, $user);

        // Kartu system_invoice otomatis muncul di timeline chat
        $this->assertDatabaseHas('chat_messages', [
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_SYSTEM_INVOICE,
            'agent_action_id' => $action->id,
        ]);

        // Orang asing yang mencuri URL tanpa cookie perangkat terverifikasi mendapat 403
        $this->withCookie($cookieName, '')
            ->get(route('client.invoices.download', ['token' => $project->chat_room_token, 'action' => $action->id]))
            ->assertForbidden();

        // Perangkat klien terverifikasi dapat mengunduh PDF invoice resmi
        $this->withCookie($cookieName, $rawDeviceToken)
            ->get(route('client.invoices.download', ['token' => $project->chat_room_token, 'action' => $action->id]))
            ->assertOk();

        // Jika freelancer memutus perangkat klien, unduhan langsung diblokir (403)
        Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id])
            ->call('revokeClientDevice', $device->id);

        $this->withCookie($cookieName, $rawDeviceToken)
            ->get(route('client.invoices.download', ['token' => $project->chat_room_token, 'action' => $action->id]))
            ->assertForbidden();
    }

    public function test_client_portal_never_leaks_internal_rate_card_red_flags_or_agent_logs_and_blocks_idor(): void
    {
        [$user, $project] = $this->seedDemoProject();

        // Tandai 1 deliverable selesai dari workspace freelancer & verifikasi progress bar klien ikut naik
        $firstItem = $project->scopeItems()->firstOrFail();

        Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id])
            ->call('toggleScopeItemStatus', $firstItem->id);

        $this->assertSame(ScopeItemStatus::COMPLETED, $firstItem->fresh()->status);

        $rawDeviceToken = bin2hex(random_bytes(32));
        ProjectClientDevice::query()->create([
            'project_id' => $project->id,
            'verified_email' => $project->client_email,
            'device_label' => 'Chrome · Windows',
            'device_token_hash' => hash('sha256', $rawDeviceToken),
            'verified_at' => now(),
            'last_active_at' => now(),
        ]);
        $cookieName = app(ClientPortalAuthService::class)->cookieName($project);

        $response = $this->withCookie($cookieName, $rawDeviceToken)
            ->get(route('client.portal', ['token' => $project->chat_room_token]))
            ->assertOk()
            ->assertSee('1 dari '.$project->scopeItems()->count().' deliverable selesai');

        // Pastikan tidak ada bocoran internal freelancer
        $response->assertDontSee($user->formattedHourlyRate().'/jam');
        $response->assertDontSee('Red Flags');
        $response->assertDontSee('Live Agent Trace');
        foreach ($project->red_flags ?? [] as $flag) {
            if (! empty($flag['title'])) {
                $response->assertDontSee($flag['title']);
            }
        }

        // Reset link portal harus membuat link lama 404
        $oldToken = $project->chat_room_token;

        Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id])
            ->call('resetPortalLink');

        $this->withCookie($cookieName, $rawDeviceToken)
            ->get(route('client.portal', ['token' => $oldToken]))
            ->assertNotFound();

        // User lain tidak boleh membuka ruang chat proyek ini (IDOR guard)
        $intruder = User::factory()->create();

        $this->actingAs($intruder)
            ->get(route('chat.index', ['project' => $project->id]))
            ->assertForbidden();
    }
}
