/**
 * SONEX Client-Side XSS-Safe Markdown Renderer (for E2EE decrypted messages & streaming).
 *
 * Security model:
 *  1. Every raw HTML character (<, >, &, ", ') is escaped FIRST.
 *  2. Only safe Markdown syntax is transformed into semantic HTML matching `.sonex-markdown`.
 *  3. Links strictly allow `http://`, `https://`, and `mailto:` protocols and are tokenized before emphasis passes.
 *  4. Images are never rendered as `<img>` (prevents external tracking beacons, matching server SafeMarkdown).
 *  5. Unclosed/streaming fences or inline markers degrade gracefully without breaking layout.
 */

const MAX_QUOTE_DEPTH = 6;

function escapeHtml(raw) {
    return String(raw ?? '')
        .replace(/\u0000/g, '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function sanitizeUrl(url) {
    const cleaned = String(url ?? '').replace(/[\u0000-\u001F\u007F]/g, '').trim();
    if (!/^(https?:\/\/|mailto:)/i.test(cleaned)) {
        return null;
    }
    if (/[\s"'<>]/.test(cleaned)) {
        return null;
    }
    return cleaned;
}

function renderEmphasisOnly(escapedText) {
    let text = escapedText;

    // Bold + Italic (***text***)
    text = text.replace(/\*\*\*(?=\S)([^*\n]*?\S)\*\*\*/g, '<strong><em>$1</em></strong>');

    // Bold (**text** or __text__) BEFORE italic (*text* or _text_) so they never swap
    text = text.replace(/\*\*(?=\S)([\s\S]*?\S)\*\*/g, '<strong>$1</strong>');
    text = text.replace(/__(?=\S)([\s\S]*?\S)__/g, '<strong>$1</strong>');

    // Strikethrough (~~text~~)
    text = text.replace(/~~(?=\S)([\s\S]*?\S)~~/g, '<del>$1</del>');

    // Italic (*text* or _text_) — supports single-character *x* and never matches **
    text = text.replace(/(?<!\*)\*(?!\*)(?=\S)([^*\n]*?\S)\*(?!\*)/g, '<em>$1</em>');
    text = text.replace(/(?<![\w])_(?!_)(?=\S)([^_\n]*?\S)_(?![\w])/g, '<em>$1</em>');

    return text;
}

function renderInline(escapedLine) {
    const tokens = [];
    const stash = (html) => {
        const idx = tokens.length;
        tokens.push(html);
        return `\u0000TOK${idx}\u0000`;
    };

    // 1. Protect inline code spans first so asterisks/underscores inside `code` are never parsed
    let text = escapedLine.replace(/`([^`\n]+)`/g, (_, code) => stash(`<code>${code}</code>`));

    // 2. Neutralize Markdown images ![alt](url) to plain alt text (parity with server SafeMarkdown)
    text = text.replace(/!\[([^\]]*)\]\(([^)\s]+)\)/g, (_, alt) => alt || '');

    // 3. Tokenize Markdown links [label](url) BEFORE emphasis so URLs with `_` or `__` never get corrupted
    text = text.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, label, href) => {
        const safe = sanitizeUrl(href);
        const formattedLabel = renderEmphasisOnly(label);
        if (!safe) {
            return formattedLabel;
        }
        const targetAttrs = /^mailto:/i.test(safe) ? '' : ' target="_blank" rel="noopener noreferrer"';
        return stash(`<a href="${safe}"${targetAttrs}>${formattedLabel}</a>`);
    });

    // 4. Apply emphasis rules to remaining text
    text = renderEmphasisOnly(text);

    // 5. Restore stashed tokens (code spans & safe links)
    text = text.replace(/\u0000TOK(\d+)\u0000/g, (_, idx) => tokens[Number(idx)] ?? '');

    return text;
}

function isTableSeparator(line) {
    return /^\s*\|?(\s*:?-{1,}:?\s*\|)+\s*:?-{1,}:?\s*\|?\s*$/.test(line);
}

function parseTableRow(line) {
    const trimmed = line.trim().replace(/^\|/, '').replace(/(?<!\\)\|$/, '');
    return trimmed
        .split(/(?<!\\)\|/)
        .map((cell) => renderInline(cell.replace(/\\\|/g, '|').trim()));
}

function renderListBlock(lines, startIndex) {
    const rootItems = [];
    const stack = [];
    let i = startIndex;

    const listRegex = /^(\s*)([-*+]|\d+\.)\s+(.*)$/;

    while (i < lines.length) {
        const match = lines[i].match(listRegex);
        if (!match) {
            break;
        }

        const indent = match[1].replace(/\t/g, '  ').length;
        const type = /^\d+\.$/.test(match[2]) ? 'ol' : 'ul';
        const content = renderInline(match[3]);

        const node = { type, content, children: [] };

        while (stack.length > 0 && indent < stack[stack.length - 1].indent) {
            stack.pop();
        }

        if (stack.length === 0) {
            rootItems.push({ indent, type, node });
            stack.push({ indent, type, node });
        } else if (indent > stack[stack.length - 1].indent) {
            stack[stack.length - 1].node.children.push(node);
            stack.push({ indent, type, node });
        } else {
            stack.pop();
            if (stack.length === 0) {
                rootItems.push({ indent, type, node });
            } else {
                stack[stack.length - 1].node.children.push(node);
            }
            stack.push({ indent, type, node });
        }

        i++;
    }

    function serializeNodes(nodes) {
        if (nodes.length === 0) {
            return '';
        }

        let html = '';
        let currentType = null;

        for (const item of nodes) {
            if (currentType !== item.type) {
                if (currentType) {
                    html += `</${currentType}>`;
                }
                currentType = item.type;
                html += `<${currentType}>`;
            }

            const nestedHtml = item.children.length > 0 ? serializeNodes(item.children) : '';
            html += `<li>${item.content}${nestedHtml}</li>`;
        }

        if (currentType) {
            html += `</${currentType}>`;
        }

        return html;
    }

    return {
        html: serializeNodes(rootItems.map((entry) => entry.node)),
        nextIndex: i,
    };
}

export function renderSafeMarkdown(rawText, depth = 0) {
    if (!rawText || typeof rawText !== 'string') {
        return '';
    }

    if (depth > MAX_QUOTE_DEPTH) {
        return `<p>${renderInline(escapeHtml(rawText))}</p>`;
    }

    const normalized = rawText.replace(/\r\n?/g, '\n');
    const lines = normalized.split('\n');
    const blocks = [];

    let i = 0;
    while (i < lines.length) {
        const line = lines[i];

        // Blank line
        if (line.trim() === '') {
            i++;
            continue;
        }

        // Fenced code block (```lang ... ```), gracefully handles unclosed streaming fence
        const fenceMatch = line.match(/^\s*```([\w-]*)\s*$/);
        if (fenceMatch) {
            const codeLines = [];
            i++;
            while (i < lines.length && !/^\s*```\s*$/.test(lines[i])) {
                codeLines.push(escapeHtml(lines[i]));
                i++;
            }
            if (i < lines.length) {
                i++; // consume closing fence
            }
            blocks.push(`<pre><code>${codeLines.join('\n')}</code></pre>`);
            continue;
        }

        // Headings (#, ##, ###, ####)
        const headingMatch = line.match(/^\s*(#{1,4})\s+(.+)$/);
        if (headingMatch) {
            const level = headingMatch[1].length;
            blocks.push(`<h${level}>${renderInline(escapeHtml(headingMatch[2].trim()))}</h${level}>`);
            i++;
            continue;
        }

        // Horizontal rule
        if (/^\s*([-*_])\1{2,}\s*$/.test(line)) {
            blocks.push('<hr>');
            i++;
            continue;
        }

        // Blockquote (> ...)
        if (/^\s*>\s?/.test(line)) {
            const quoteLines = [];
            while (i < lines.length && /^\s*>\s?/.test(lines[i])) {
                quoteLines.push(lines[i].replace(/^\s*>\s?/, ''));
                i++;
            }
            blocks.push(`<blockquote>${renderSafeMarkdown(quoteLines.join('\n'), depth + 1)}</blockquote>`);
            continue;
        }

        // GFM Table
        if (line.includes('|') && i + 1 < lines.length && isTableSeparator(lines[i + 1])) {
            const headers = parseTableRow(escapeHtml(line));
            i += 2; // skip header + separator
            const bodyRows = [];
            while (i < lines.length && lines[i].trim() !== '' && lines[i].includes('|')) {
                bodyRows.push(parseTableRow(escapeHtml(lines[i])));
                i++;
            }
            const thead = `<thead><tr>${headers.map((h) => `<th>${h}</th>`).join('')}</tr></thead>`;
            const tbody = bodyRows.length > 0
                ? `<tbody>${bodyRows.map((row) => `<tr>${row.map((c) => `<td>${c}</td>`).join('')}</tr>`).join('')}</tbody>`
                : '';
            blocks.push(`<div class="sonex-md-table-wrap"><table>${thead}${tbody}</table></div>`);
            continue;
        }

        // Lists (-, *, +, 1.) including nested lists
        if (/^\s*([-*+]|\d+\.)\s+/.test(line)) {
            const escapedSlice = lines.slice(i).map((l) => escapeHtml(l));
            const listResult = renderListBlock(escapedSlice, 0);
            blocks.push(listResult.html);
            i += listResult.nextIndex;
            continue;
        }

        // Paragraph (group consecutive plain lines until blank line or next block syntax)
        const paraLines = [];
        while (
            i < lines.length
            && lines[i].trim() !== ''
            && !/^\s*```/.test(lines[i])
            && !/^\s*#{1,4}\s+/.test(lines[i])
            && !/^\s*>\s?/.test(lines[i])
            && !/^\s*([-*+]|\d+\.)\s+/.test(lines[i])
            && !(lines[i].includes('|') && i + 1 < lines.length && isTableSeparator(lines[i + 1]))
        ) {
            paraLines.push(renderInline(escapeHtml(lines[i])));
            i++;
        }

        if (paraLines.length > 0) {
            blocks.push(`<p>${paraLines.join('<br>')}</p>`);
        }
    }

    return blocks.join('\n');
}

export const SonexMarkdown = {
    render: renderSafeMarkdown,
};

if (typeof window !== 'undefined') {
    window.SonexMarkdown = SonexMarkdown;
}
