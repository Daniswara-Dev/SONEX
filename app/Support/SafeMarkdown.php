<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Reusable, XSS-safe GitHub-Flavored Markdown renderer for SONEX AI & chat views.
 *
 * - Strips all raw HTML input (`html_input => 'strip'`)
 * - Blocks unsafe link protocols (`javascript:`, `data:`, `vbscript:`)
 * - Strips rendered `<img>` tags to prevent external tracking beacons / broken remote images
 * - Caps nesting depth (`max_nesting_level => 15`)
 * - Wraps rendered tables in a horizontal-scroll container to prevent layout overflow
 * - Adds `target="_blank" rel="noopener noreferrer"` on external http(s) links
 */
class SafeMarkdown
{
    public static function toHtml(?string $markdown): HtmlString
    {
        $source = trim((string) $markdown);

        if ($source === '') {
            return new HtmlString('');
        }

        $html = Str::markdown($source, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 15,
            'renderer' => [
                'soft_break' => "<br>\n",
            ],
        ]);

        // Strip Markdown-generated <img> elements so external URLs cannot act as tracking pixels
        $html = preg_replace_callback(
            '/<img\b[^>]*>/i',
            static function (array $matches): string {
                if (preg_match('/\balt="([^"]*)"/i', $matches[0], $altMatch) === 1 && $altMatch[1] !== '') {
                    return $altMatch[1];
                }

                return '';
            },
            $html
        ) ?? $html;

        // Wrap GFM tables in a scrollable container so wide tables never overflow chat bubbles
        $html = preg_replace(
            '/<table\b[^>]*>.*?<\/table>/is',
            '<div class="sonex-md-table-wrap">$0</div>',
            $html
        ) ?? $html;

        // Open external http(s) links safely in a new tab
        $html = preg_replace_callback(
            '/<a\s+([^>]*href="https?:\/\/[^"]+"[^>]*)>/i',
            static function (array $matches): string {
                $attrs = $matches[1];

                if (! str_contains($attrs, 'target=')) {
                    $attrs .= ' target="_blank"';
                }

                if (! str_contains($attrs, 'rel=')) {
                    $attrs .= ' rel="noopener noreferrer"';
                }

                return '<a '.$attrs.'>';
            },
            $html
        ) ?? $html;

        return new HtmlString($html);
    }
}
