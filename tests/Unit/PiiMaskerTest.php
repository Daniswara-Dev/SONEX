<?php

namespace Tests\Unit;

use App\Services\Agent\PiiMasker;
use PHPUnit\Framework\TestCase;

class PiiMaskerTest extends TestCase
{
    public function test_it_masks_email_phone_nik_and_bank_account_then_restores_them(): void
    {
        $masker = new PiiMasker;

        $original = 'Hubungi budi@example.com atau WA 0812-3456-7890. '
            .'NIK 3273012345678901, rekening BCA 1234567890123. '
            .'Transfer DP ke 9876543210 ya.';

        $masked = $masker->mask($original);

        $this->assertStringNotContainsString('budi@example.com', $masked);
        $this->assertStringNotContainsString('0812-3456-7890', $masked);
        $this->assertStringNotContainsString('3273012345678901', $masked);
        $this->assertStringNotContainsString('1234567890123', $masked);
        $this->assertStringNotContainsString('9876543210', $masked);

        $this->assertStringContainsString('[EMAIL_1]', $masked);
        $this->assertStringContainsString('[PHONE_1]', $masked);
        $this->assertStringContainsString('[NIK_1]', $masked);
        $this->assertStringContainsString('[ACCOUNT_', $masked);

        $this->assertSame($original, $masker->unmask($masked));
        $this->assertSame(5, $masker->tokenCount());
    }

    public function test_same_value_is_masked_into_the_same_token(): void
    {
        $masker = new PiiMasker;

        $masked = $masker->mask('Email a@b.com dan a@b.com lagi, lalu wa +6281234567890 dan 081234567890.');

        $this->assertSame(
            'Email [EMAIL_1] dan [EMAIL_1] lagi, lalu wa [PHONE_1] dan [PHONE_2].',
            $masked,
        );
        $this->assertSame(3, $masker->tokenCount());
    }

    public function test_plain_text_is_untouched(): void
    {
        $masker = new PiiMasker;
        $text = 'Landing page statis dengan revisi maksimal 2 kali.';

        $this->assertSame($text, $masker->mask($text));
        $this->assertSame($text, $masker->unmask($masker->mask($text)));
        $this->assertSame([], $masker->summary());
    }

    public function test_unmask_array_and_recursive_walk_nested_payloads(): void
    {
        $masker = new PiiMasker;
        $masker->mask('Kontak raka@studio.id atau WA +6281234567890');

        $expected = [
            'client' => [
                'email' => 'raka@studio.id',
                'tags' => ['raka@studio.id', '+6281234567890'],
            ],
            'score' => 42,
        ];

        $maskedPayload = [
            'client' => [
                'email' => '[EMAIL_1]',
                'tags' => ['[EMAIL_1]', '[PHONE_1]'],
            ],
            'score' => 42,
        ];

        $this->assertSame($expected, $masker->unmaskArray($maskedPayload));
        $this->assertSame($expected, $masker->unmaskRecursive($maskedPayload));
    }
}
