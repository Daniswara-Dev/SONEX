<?php

namespace Tests\Unit;

use App\Services\Agent\PiiMasker;
use PHPUnit\Framework\TestCase;

class PiiMaskerTest extends TestCase
{
    public function test_it_masks_and_unmasks_emails_phones_nik_and_bank_accounts(): void
    {
        $masker = new PiiMasker();
        $raw = 'Hubungi saya di budi.santoso@kopi.id atau WA 0812-3456-7890. NIK 3271012345678901, transfer ke BCA 1234567890.';

        $result = $masker->mask($raw);

        $this->assertSame(4, $result['masked_count']);
        $this->assertStringNotContainsString('budi.santoso@kopi.id', $result['masked_text']);
        $this->assertStringNotContainsString('0812-3456-7890', $result['masked_text']);
        $this->assertStringNotContainsString('3271012345678901', $result['masked_text']);
        $this->assertStringNotContainsString('1234567890', $result['masked_text']);
        $this->assertStringContainsString('[EMAIL_1]', $result['masked_text']);
        $this->assertStringContainsString('[PHONE_1]', $result['masked_text']);
        $this->assertStringContainsString('[NIK_1]', $result['masked_text']);
        $this->assertStringContainsString('[ACCOUNT_1]', $result['masked_text']);

        $restored = $masker->unmask($result['masked_text'], $result['token_map']);
        $this->assertSame($raw, $restored);
    }

    public function test_it_reuses_tokens_for_duplicate_pii_and_unmasks_recursively(): void
    {
        $masker = new PiiMasker();
        $raw = 'Kirim ke budi@kopi.id dan CC budi@kopi.id serta WA +6281234567890.';

        $result = $masker->mask($raw);

        $this->assertSame(2, $result['masked_count']);
        $this->assertSame(2, substr_count($result['masked_text'], '[EMAIL_1]'));

        $nested = [
            'subject' => 'Tagihan untuk [EMAIL_1]',
            'drafts' => [
                'professional' => 'Silakan konfirmasi lewat [PHONE_1] atau [EMAIL_1].',
            ],
        ];

        $restored = $masker->unmaskRecursive($nested, $result['token_map']);

        $this->assertSame('Tagihan untuk budi@kopi.id', $restored['subject']);
        $this->assertSame(
            'Silakan konfirmasi lewat +6281234567890 atau budi@kopi.id.',
            $restored['drafts']['professional']
        );
    }
}
