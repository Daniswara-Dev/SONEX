<?php

namespace Tests\Feature;

use App\Services\Agent\Exceptions\GeminiApiException;
use App\Services\Agent\GeminiClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiClientRetryTest extends TestCase
{
    public function test_it_retries_503_then_succeeds(): void
    {
        Http::fakeSequence()
            ->push(['error' => ['message' => 'busy']], 503)
            ->push($this->successBody(), 200);

        $result = (new GeminiClient(apiKey: 'test-key'))->generateContent(
            'system',
            [['role' => 'user', 'parts' => [['text' => 'halo']]]],
        );

        $this->assertSame('Halo dari Gemini', $result['text']);
        Http::assertSentCount(2);
    }

    public function test_it_gives_up_after_three_rate_limited_attempts(): void
    {
        Http::fakeSequence()
            ->push([], 429)
            ->push([], 429)
            ->push([], 429)
            ->push([], 429);

        try {
            (new GeminiClient(apiKey: 'test-key', fallbackModel: ''))->generateContent(
                'system',
                [['role' => 'user', 'parts' => [['text' => 'halo']]]],
            );
            $this->fail('Expected GeminiApiException for repeated 429 responses.');
        } catch (GeminiApiException) {
            // expected
        }

        Http::assertSentCount(3);
    }

    public function test_it_falls_back_to_secondary_model_when_primary_hits_429_quota(): void
    {
        Http::fake([
            '*models/gemini-3-flash-preview:generateContent*' => Http::response(['error' => ['message' => 'quota exceeded']], 429),
            '*models/gemini-3.5-flash-lite:generateContent*' => Http::response($this->successBody(), 200),
        ]);

        $result = (new GeminiClient(
            apiKey: 'test-key',
            model: 'gemini-3-flash-preview',
            fallbackModel: 'gemini-3.5-flash-lite',
        ))->generateContent(
            'system',
            [['role' => 'user', 'parts' => [['text' => 'halo']]]],
        );

        $this->assertSame('Halo dari Gemini', $result['text']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'models/gemini-3.5-flash-lite:generateContent'));
    }

    public function test_it_falls_back_to_secondary_model_when_primary_is_overloaded_with_503(): void
    {
        Http::fake([
            '*models/gemini-3.5-flash:generateContent*' => Http::response(['error' => ['message' => 'high demand']], 503),
            '*models/gemini-3.5-flash-lite:generateContent*' => Http::response($this->successBody(), 200),
        ]);

        $result = (new GeminiClient(
            apiKey: 'test-key',
            model: 'gemini-3.5-flash',
            fallbackModel: 'gemini-3.5-flash-lite',
        ))->generateContent(
            'system',
            [['role' => 'user', 'parts' => [['text' => 'halo']]]],
        );

        $this->assertSame('Halo dari Gemini', $result['text']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'models/gemini-3.5-flash-lite:generateContent'));
    }

    /**
     * @return array<string, mixed>
     */
    private function successBody(): array
    {
        return [
            'candidates' => [[
                'content' => [
                    'parts' => [['text' => 'Halo dari Gemini']],
                ],
                'finishReason' => 'STOP',
            ]],
        ];
    }
}
