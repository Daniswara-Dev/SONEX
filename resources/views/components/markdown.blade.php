@props([
    'content' => '',
    'inverted' => false,
])

<div {{ $attributes->merge(['class' => $inverted ? 'sonex-markdown sonex-markdown-inverted' : 'sonex-markdown']) }}>
    {{ \App\Support\SafeMarkdown::toHtml((string) $content) }}
</div>
