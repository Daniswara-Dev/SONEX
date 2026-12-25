<?php

namespace Tests\Feature;

use App\Livewire\Agent\CopilotAssistant;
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
}
