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
            (new GeminiClient(apiKey: 'test-key'))->generateContent(
                'system',
                [['role' => 'user', 'parts' => [['text' => 'halo']]]],
            );
            $this->fail('Expected GeminiApiException for repeated 429 responses.');
        } catch (GeminiApiException) {
            // expected
        }

        Http::assertSentCount(3);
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
