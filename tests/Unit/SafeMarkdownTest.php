<?php

namespace Tests\Unit;

use App\Support\SafeMarkdown;
use Tests\TestCase;

class SafeMarkdownTest extends TestCase
{
    public function test_bold_italic_strikethrough_and_inline_code_render_without_swapping(): void
    {
        $html = (string) SafeMarkdown::toHtml('Gunakan **tebal**, *miring*, ~~coret~~, dan `calculate_addon_price()`.');

        $this->assertStringContainsString('<strong>tebal</strong>', $html);
        $this->assertStringContainsString('<em>miring</em>', $html);
        $this->assertStringContainsString('<del>coret</del>', $html);
        $this->assertStringContainsString('<code>calculate_addon_price()</code>', $html);
        $this->assertStringNotContainsString('<strong>miring</strong>', $html);
        $this->assertStringNotContainsString('<em>tebal</em>', $html);
    }

    public function test_headings_blockquote_nested_lists_code_block_table_and_links_render_properly(): void
    {
        $markdown = <<<'MD'
# Ringkasan Audit
## Analisis Risiko
### Rekomendasi Utama

> **Peringatan Risiko Tinggi:** Deadline terlalu mepet tanpa batas revisi tertulis.

- Fakta proyek
  - Revisi sudah terpakai `1/2`
  - Kontrak awal **Rp2.000.000**
- Langkah berikutnya:
  1. Konfirmasi scope tambahan
  2. Buat addendum invoice

| Item | Jam | Estimasi |
| --- | --- | --- |
| Dashboard Admin | 4 | Rp750.000 |

```php
$fee = 150000 * 4 * 1.25;
```

Baca panduan di [SONEX Docs](https://example.com/docs).
MD;

        $html = (string) SafeMarkdown::toHtml($markdown);

        $this->assertStringContainsString('<h1>Ringkasan Audit</h1>', $html);
        $this->assertStringContainsString('<h2>Analisis Risiko</h2>', $html);
        $this->assertStringContainsString('<h3>Rekomendasi Utama</h3>', $html);
        $this->assertStringContainsString('<blockquote>', $html);
        $this->assertStringContainsString('<ul>', $html);
        $this->assertStringContainsString('<ol>', $html);
        $this->assertStringContainsString('<div class="sonex-md-table-wrap"><table>', $html);
        $this->assertStringContainsString('<th>Estimasi</th>', $html);
        $this->assertStringContainsString('<pre><code', $html);
        $this->assertStringContainsString('href="https://example.com/docs"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    public function test_malicious_html_and_unsafe_links_are_strictly_sanitized(): void
    {
        $malicious = <<<'MD'
Halo <script>alert("xss")</script> <img src=x onerror=alert(1)> <iframe src="https://evil.test"></iframe>

![tracker](https://evil.test/pixel.png)

Klik [bahaya](javascript:alert(1)), [data](data:text/html,<script>alert(1)</script>), atau [aman](https://sonex.app/my_file__v2).
MD;

        $html = (string) SafeMarkdown::toHtml($malicious);

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('onerror=', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('data:text/html', $html);
        $this->assertStringContainsString('href="https://sonex.app/my_file__v2"', $html);
    }
}
