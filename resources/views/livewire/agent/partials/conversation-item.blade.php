@php
    $isActive = ($activeConversation?->id === $conv->id);
    $convMeta = [
        'id' => $conv->id,
        'title' => $conv->title,
        'isPinned' => (bool) $conv->is_pinned,
    ];
@endphp

<div
    wire:key="solve-conv-{{ $conv->id }}"
    class="group relative flex items-center rounded-xl transition {{ $isActive ? 'bg-zinc-200/85 text-zinc-950' : 'text-zinc-700 hover:bg-zinc-200/55 hover:text-zinc-950' }}"
>
    <button
        type="button"
        wire:click="selectConversation({{ $conv->id }})"
        @click="mobileOpen = false"
        title="{{ $conv->title }}"
        class="flex min-w-0 flex-1 items-center gap-2 py-2 pr-8 pl-2.5 text-left"
    >
        <span class="truncate text-xs {{ $isActive ? 'font-semibold text-zinc-950' : 'font-normal' }}">
            {{ $conv->title }}
        </span>
    </button>

    <button
        type="button"
        @click.stop="openConversationMenu($event, @js($convMeta))"
        aria-label="Opsi obrolan {{ $conv->title }}"
        class="absolute right-1.5 inline-flex h-6 w-6 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-300/70 hover:text-zinc-950 {{ $isActive ? 'opacity-100' : 'opacity-0 group-hover:opacity-100 focus:opacity-100' }}"
    >
        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <circle cx="5" cy="12" r="1.75" />
            <circle cx="12" cy="12" r="1.75" />
            <circle cx="19" cy="12" r="1.75" />
        </svg>
    </button>
</div>
