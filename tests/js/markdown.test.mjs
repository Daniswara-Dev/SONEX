import test from 'node:test';
import assert from 'node:assert/strict';
import { renderSafeMarkdown } from '../../resources/js/markdown.js';

test('SEC-06: bold, italic, bold+italic, strikethrough, and inline code never swap', () => {
    const html = renderSafeMarkdown('*a* **b** ***c*** ~~d~~ `*not_italic*`');

    assert.match(html, /<em>a<\/em>/);
    assert.match(html, /<strong>b<\/strong>/);
    assert.match(html, /<strong><em>c<\/em><\/strong>/);
    assert.match(html, /<del>d<\/del>/);
    assert.match(html, /<code>\*not_italic\*<\/code>/);
    assert.doesNotMatch(html, /<strong>a<\/strong>/);
});

test('SEC-06: blocks XSS payloads including img onerror, script, svg, and unsafe URLs', () => {
    const payload = [
        '<img src=x onerror=alert(1)>',
        '<script>alert("xss")</script>',
        '<svg onload=alert(1)>',
        '[x](javascript:alert(1))',
        '[x](java\tscript:alert(1))',
        '[x](data:text/html,<script>alert(1)</script>)',
        '![beacon](https://evil.example/pixel.png)',
    ].join('\n');

    const html = renderSafeMarkdown(payload);

    assert.doesNotMatch(html, /<img\b/i);
    assert.doesNotMatch(html, /<script\b/i);
    assert.doesNotMatch(html, /<svg\b/i);
    assert.doesNotMatch(html, /href="javascript:/i);
    assert.doesNotMatch(html, /href="data:/i);
    assert.doesNotMatch(html, /<[a-z][^>]*\bon(error|load)=/i);
    assert.match(html, /&lt;img src=x onerror=alert\(1\)&gt;/);
});

test('SEC-06: prevents placeholder token smuggling via literal NUL TOK markers', () => {
    const html = renderSafeMarkdown('Halo \u0000TOK0\u0000 [aman](https://sonex.app/file__v2)');

    // Literal NUL bytes must be stripped so the link token is only injected once at the real link
    const linkMatches = html.match(/<a href="https:\/\/sonex\.app\/file__v2"/g) || [];
    assert.equal(linkMatches.length, 1);
    assert.doesNotMatch(html, /<strong>/);
});

test('SEC-06: unclosed backtick and unclosed streaming code block degrade cleanly', () => {
    const unclosedInline = renderSafeMarkdown('Mulai `kode tanpa penutup dan **tetap tebal**');
    assert.match(unclosedInline, /<strong>tetap tebal<\/strong>/);

    const unclosedFence = renderSafeMarkdown('```js\nconst a = 1 < 2;');
    assert.match(unclosedFence, /<pre><code>const a = 1 &lt; 2;<\/code><\/pre>/);
});

test('SEC-06: renders GFM tables including escaped pipes inside cells without overflow', () => {
    const md = [
        '| Kolom | Ekspresi |',
        '|:--:|:--|',
        '| 1 | `a \\| b` |',
    ].join('\n');

    const html = renderSafeMarkdown(md);
    assert.match(html, /<div class="sonex-md-table-wrap"><table>/);
    assert.match(html, /<td><code>a \| b<\/code><\/td>/);
});

test('SEC-06: caps deeply nested blockquotes safely', () => {
    const html = renderSafeMarkdown('> '.repeat(40) + 'dalam');
    assert.match(html, /dalam/);
});
