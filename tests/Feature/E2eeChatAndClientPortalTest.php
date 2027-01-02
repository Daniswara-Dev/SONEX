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

    public function test_freelancer_can_reply_edit_and_delete_own_encrypted_messages_but_not_client_messages(): void
    {
        [$user, $project] = $this->seedDemoProject();

        $clientMessage = ChatMessage::query()->create([
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'sender_name' => $project->client_name,
            'ciphertext' => base64_encode('cipher-client-1'),
            'iv' => base64_encode('123456789012'),
            'created_at' => now(),
        ]);

        // Pesan dari proyek lain tidak boleh dijadikan reply_to_message_id (anti-IDOR)
        $otherProject = $user->projects()->create([
            'title' => 'Proyek Lain',
            'client_name' => 'Klien Lain',
            'client_email' => 'lain@example.com',
            'raw_brief' => 'Brief proyek lain.',
            'base_budget' => 1000000,
        ]);
        $foreignMessage = ChatMessage::query()->create([
            'project_id' => $otherProject->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'sender_name' => 'Klien Lain',
            'ciphertext' => base64_encode('cipher-foreign'),
            'iv' => base64_encode('123456789012'),
            'created_at' => now(),
        ]);

        $component = Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id]);

        // 1. Balas pesan klien dalam proyek yang sama -> reply_to_message_id tersimpan
        $component->call(
            'sendEncryptedMessage',
            base64_encode('cipher-reply-valid'),
            base64_encode('iv1234567890'),
            $clientMessage->id
        );

        $replyMessage = ChatMessage::query()
            ->where('project_id', $project->id)
            ->where('sender_role', ChatMessage::SENDER_FREELANCER)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($clientMessage->id, $replyMessage->reply_to_message_id);

        // 2. Coba reply ke pesan proyek asing -> reply_to_message_id harus null
        $component->call(
            'sendEncryptedMessage',
            base64_encode('cipher-reply-foreign'),
            base64_encode('iv9999999999'),
            $foreignMessage->id
        );

        $secondMessage = ChatMessage::query()
            ->where('project_id', $project->id)
            ->where('sender_role', ChatMessage::SENDER_FREELANCER)
            ->latest('id')
            ->firstOrFail();

        $this->assertNull($secondMessage->reply_to_message_id);

        // 3. Edit pesan milik sendiri -> ciphertext, iv, dan edited_at diperbarui
        $newCipher = base64_encode('cipher-edited-v2');
        $newIv = base64_encode('iv-edited-12');
        $component->call('editEncryptedMessage', $replyMessage->id, $newCipher, $newIv);

        $replyMessage->refresh();
        $this->assertSame($newCipher, $replyMessage->ciphertext);
        $this->assertSame($newIv, $replyMessage->iv);
        $this->assertNotNull($replyMessage->edited_at);

        // 4. Freelancer TIDAK boleh edit atau hapus-untuk-semua pesan klien
        $component->call('editEncryptedMessage', $clientMessage->id, base64_encode('hijack'), base64_encode('ivhijack1234'));
        $this->assertSame(base64_encode('cipher-client-1'), $clientMessage->fresh()->ciphertext);
        $this->assertNull($clientMessage->fresh()->edited_at);

        $component->call('deleteMessage', $clientMessage->id, 'everyone');
        $this->assertNull($clientMessage->fresh()->deleted_for_everyone_at);

        // 4b. Freelancer BOLEH "Hapus untuk saya" pada pesan klien (tersembunyi untuk freelancer, tetap terlihat oleh klien) + Urungkan
        $component->call('deleteMessage', $clientMessage->id, 'me');
        $this->assertNotNull($clientMessage->fresh()->hidden_for_freelancer_at);
        $this->assertNull($clientMessage->fresh()->hidden_for_client_at);
        $this->assertNull($clientMessage->fresh()->deleted_for_everyone_at);

        $component->call('undoDeleteMessage', $clientMessage->id, 'me');
        $this->assertNull($clientMessage->fresh()->hidden_for_freelancer_at);

        // 5. Hapus untuk semua orang pada pesan milik sendiri -> tampil "Pesan dihapus" + bisa diurungkan dalam jendela waktu
        $component->call('deleteMessage', $replyMessage->id, 'everyone')
            ->assertSee('Pesan dihapus');
        $this->assertNotNull($replyMessage->fresh()->deleted_for_everyone_at);
        // Pastikan ciphertext tidak dikirim ke client saat status dihapus untuk semua orang
        $e2eeMsg = collect($component->get('e2eeState')['messages'])->firstWhere('id', $replyMessage->id);
        $this->assertTrue((bool) ($e2eeMsg['is_deleted_for_everyone'] ?? false));
        $this->assertSame('', $e2eeMsg['ciphertext'] ?? null);

        // Urungkan dalam jendela waktu -> pesan pulih kembali
        $component->call('undoDeleteMessage', $replyMessage->id, 'everyone');
        $this->assertNull($replyMessage->fresh()->deleted_for_everyone_at);

        // Hapus lagi lalu lewatkan batas waktu -> urungkan ditolak
        $component->call('deleteMessage', $replyMessage->id, 'everyone');
        $this->travel(\App\Models\ChatMessage::UNDO_WINDOW_SECONDS + 3)->seconds();
        $component->call('undoDeleteMessage', $replyMessage->id, 'everyone');
        $this->assertNotNull($replyMessage->fresh()->deleted_for_everyone_at);
        $this->travelBack();

        // 6. Mengubah nama klien di proyek harus langsung memperbarui nama pengirim pada bubble lama
        $project->update(['client_name' => 'Adrian Pratama']);
        Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id])
            ->assertSee('Adrian Pratama')
            ->assertDontSee('Budi Santoso (Kopi Nusantara)');
    }

    public function test_e2ee_chat_attachments_support_chunked_upload_authorized_download_and_cleanup(): void
    {
        [$user, $project] = $this->seedDemoProject();
        $intruder = User::factory()->create();

        $uploadId = (string) \Illuminate\Support\Str::uuid();
        $chunk1 = random_bytes(1024);
        $chunk2 = random_bytes(512);
        $fullEncryptedBytes = $chunk1.$chunk2;

        // 1. User asing tidak boleh mengunggah lampiran ke proyek ini (IDOR guard)
        $this->actingAs($intruder)
            ->call(
                'POST',
                route('chat.attachments.upload', ['project' => $project->id]),
                [],
                [],
                [],
                [
                    'CONTENT_TYPE' => 'application/octet-stream',
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_X_SONEX_UPLOAD_ID' => $uploadId,
                    'HTTP_X_SONEX_CHUNK_INDEX' => '0',
                    'HTTP_X_SONEX_TOTAL_CHUNKS' => '1',
                ],
                $chunk1
            )
            ->assertForbidden();

        // 2. Freelancer mengunggah dalam 2 potongan (chunked upload)
        $this->actingAs($user)
            ->call(
                'POST',
                route('chat.attachments.upload', ['project' => $project->id]),
                [],
                [],
                [],
                [
                    'CONTENT_TYPE' => 'application/octet-stream',
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_X_SONEX_UPLOAD_ID' => $uploadId,
                    'HTTP_X_SONEX_CHUNK_INDEX' => '0',
                    'HTTP_X_SONEX_TOTAL_CHUNKS' => '2',
                ],
                $chunk1
            )
            ->assertOk()
            ->assertJson(['complete' => false]);

        $finalUpload = $this->actingAs($user)
            ->call(
                'POST',
                route('chat.attachments.upload', ['project' => $project->id]),
                [],
                [],
                [],
                [
                    'CONTENT_TYPE' => 'application/octet-stream',
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_X_SONEX_UPLOAD_ID' => $uploadId,
                    'HTTP_X_SONEX_CHUNK_INDEX' => '1',
                    'HTTP_X_SONEX_TOTAL_CHUNKS' => '2',
                ],
                $chunk2
            )
            ->assertCreated()
            ->assertJson(['complete' => true, 'size' => strlen($fullEncryptedBytes)]);

        $attachmentToken = (string) $finalUpload->json('attachment_token');
        $this->assertNotSame('', $attachmentToken);

        // 3. Simpan pesan E2EE dengan attachment_token sekali pakai
        $workspace = Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id]);

        $workspace->call(
            'sendEncryptedMessage',
            base64_encode('cipher-envelope-doc'),
            base64_encode('iv1234567890'),
            null,
            [
                'token' => $attachmentToken,
                'iv' => base64_encode('att-iv-12345'),
                'kind' => ChatMessage::ATTACHMENT_DOCUMENT,
            ]
        );

        $savedMsg = ChatMessage::query()
            ->where('project_id', $project->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertTrue($savedMsg->hasAttachment());
        $this->assertSame(ChatMessage::ATTACHMENT_DOCUMENT, $savedMsg->attachment_kind);
        $this->assertSame(strlen($fullEncryptedBytes), $savedMsg->attachment_size);
        $storedPath = (string) $savedMsg->attachment_path;
        $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('local')->exists($storedPath));

        // 4. Token yang sudah dipakai tidak boleh dipakai ulang
        $beforeCount = ChatMessage::query()->where('project_id', $project->id)->count();
        $workspace->call(
            'sendEncryptedMessage',
            base64_encode('cipher-replay'),
            base64_encode('iv1234567890'),
            null,
            [
                'token' => $attachmentToken,
                'iv' => base64_encode('att-iv-12345'),
                'kind' => ChatMessage::ATTACHMENT_DOCUMENT,
            ]
        );
        $this->assertSame($beforeCount, ChatMessage::query()->where('project_id', $project->id)->count());

        // 5. Freelancer pemilik & klien terverifikasi bisa unduh ciphertext biner; intruder & klien tanpa cookie ditolak 403
        $dl = $this->actingAs($user)
            ->get(route('chat.attachments.download', ['message' => $savedMsg->id]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($fullEncryptedBytes, file_get_contents($dl->getFile()->getPathname()));

        $this->actingAs($intruder)
            ->get(route('chat.attachments.download', ['message' => $savedMsg->id]))
            ->assertForbidden();

        $this->get(route('client.attachments.download', ['token' => $project->chat_room_token, 'message' => $savedMsg->id]))
            ->assertForbidden();

        $rawDeviceToken = bin2hex(random_bytes(32));
        ProjectClientDevice::query()->create([
            'project_id' => $project->id,
            'verified_email' => $project->client_email,
            'device_label' => 'Firefox · Linux',
            'device_token_hash' => hash('sha256', $rawDeviceToken),
            'verified_at' => now(),
            'last_active_at' => now(),
        ]);
        $cookieName = app(ClientPortalAuthService::class)->cookieName($project);

        $clientDl = $this->withCookie($cookieName, $rawDeviceToken)
            ->get(route('client.attachments.download', ['token' => $project->chat_room_token, 'message' => $savedMsg->id]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($fullEncryptedBytes, file_get_contents($clientDl->getFile()->getPathname()));

        // 6. Hapus pesan untuk semua orang -> unduh lampiran langsung 404, lalu setelah finalisasi berkas .enc di storage terhapus bersih
        $ownerWorkspace = Livewire::actingAs($user)
            ->test(ProjectChatWorkspace::class, ['selectedProjectId' => $project->id]);
        $ownerWorkspace->call('deleteMessage', $savedMsg->id, 'everyone');

        $this->actingAs($user)
            ->get(route('chat.attachments.download', ['message' => $savedMsg->id]))
            ->assertNotFound();

        $ownerWorkspace->call('finalizeDeleteForEveryone', $savedMsg->id);
        $this->assertSame('', $savedMsg->fresh()->ciphertext);
        $this->assertNull($savedMsg->fresh()->attachment_path);
        $this->assertFalse(\Illuminate\Support\Facades\Storage::disk('local')->exists($storedPath));
    }

    public function test_mobile_inbox_preserves_unread_count_until_room_opens_and_notifications_endpoint_is_user_scoped(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $project = $owner->projects()->create([
            'title' => 'Website Company Profile',
            'client_name' => 'Panggih',
            'client_email' => 'panggih@example.com',
            'raw_brief' => 'Brief pembuatan website company profile.',
            'base_budget' => 3000000,
            'max_revisions' => 2,
            'used_revisions' => 0,
            'risk_score' => 10,
            'risk_level' => \App\Enums\RiskLevel::SAFE,
            'status' => \App\Enums\ProjectStatus::ACTIVE,
        ]);

        $otherProject = $otherUser->projects()->create([
            'title' => 'Proyek Orang Lain',
            'client_name' => 'Siti',
            'client_email' => 'siti@example.com',
            'raw_brief' => 'Brief proyek lain.',
            'base_budget' => 1500000,
            'max_revisions' => 2,
            'used_revisions' => 0,
            'risk_score' => 0,
            'risk_level' => \App\Enums\RiskLevel::SAFE,
            'status' => \App\Enums\ProjectStatus::ACTIVE,
        ]);

        $msg1 = ChatMessage::query()->create([
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'sender_name' => 'Panggih',
            'ciphertext' => base64_encode('pesan-klien-1'),
            'iv' => base64_encode('iv1234567890'),
            'created_at' => now(),
        ]);

        $msg2 = ChatMessage::query()->create([
            'project_id' => $project->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'sender_name' => 'Panggih',
            'ciphertext' => base64_encode('pesan-klien-2'),
            'iv' => base64_encode('iv1234567891'),
            'created_at' => now(),
        ]);

        ChatMessage::query()->create([
            'project_id' => $otherProject->id,
            'sender_role' => ChatMessage::SENDER_CLIENT,
            'sender_name' => 'Siti',
            'ciphertext' => base64_encode('pesan-asing'),
            'iv' => base64_encode('iv9999999990'),
            'created_at' => now(),
        ]);

        // Guest tidak boleh mengakses endpoint counts
        $this->get(route('notifications.counts'))->assertRedirect(route('login'));

        // Owner melihat tepat 2 pesan unread miliknya (tidak bocor dari user lain)
        $this->actingAs($owner)
            ->getJson(route('notifications.counts'))
            ->assertOk()
            ->assertJson([
                'unread_chat' => 2,
                'pending_approvals' => 0,
                'total' => 2,
            ]);

        // Mount /chat & poll saat roomVisible masih false (layar inbox HP): pesan TIDAK boleh otomatis terbaca
        $component = Livewire::actingAs($owner)->test(ProjectChatWorkspace::class);
        $this->assertNull($msg1->fresh()->read_by_freelancer_at);
        $this->assertNull($msg2->fresh()->read_by_freelancer_at);

        $component->call('pollRoom')
            ->assertDispatched('sonex-notification-counts', unreadChat: 2, pendingApprovals: 0);
        $this->assertNull($msg1->fresh()->read_by_freelancer_at);
        $this->assertNull($msg2->fresh()->read_by_freelancer_at);

        // Setelah user benar-benar membuka ruang chat (setRoomVisibility(true)) -> pesan ditandai terbaca & badge turun ke 0
        $component->call('setRoomVisibility', true)
            ->assertDispatched('sonex-notification-counts', unreadChat: 0, pendingApprovals: 0);
        $this->assertNotNull($msg1->fresh()->read_by_freelancer_at);
        $this->assertNotNull($msg2->fresh()->read_by_freelancer_at);

        $this->actingAs($owner)
            ->getJson(route('notifications.counts'))
            ->assertOk()
            ->assertJson([
                'unread_chat' => 0,
                'pending_approvals' => 0,
                'total' => 0,
            ]);
    }
}
