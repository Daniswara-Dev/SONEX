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
    class="group relative flex items-center rounded-xl border-2 transition {{ $isActive ? 'border-[#1C1B1B] bg-[#1C1B1B] text-[#FFFBF4] shadow-[2px_2px_0_#FFD56C]' : 'border-transparent text-[#4D4844] hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]' }}"
>
    <button
        type="button"
        wire:click="selectConversation({{ $conv->id }})"
        @click="mobileOpen = false"
        title="{{ $conv->title }}"
        class="flex min-w-0 flex-1 items-center gap-2 py-2 pr-9 pl-2.5 text-left"
    >
        <span class="truncate text-xs {{ $isActive ? 'font-extrabold text-[#FFFBF4]' : 'font-semibold' }}">
            {{ $conv->title }}
        </span>
    </button>

    <button
        type="button"
        @click.stop="openConversationMenu($event, @js($convMeta))"
        aria-label="Opsi obrolan {{ $conv->title }}"
        class="absolute right-1 inline-flex h-7 w-7 items-center justify-center rounded-lg transition {{ $isActive ? 'text-[#FFD56C] hover:bg-white/15 opacity-100' : 'text-[#77716C] hover:bg-[#1C1B1B]/10 hover:text-[#1C1B1B] opacity-100 lg:opacity-0 lg:group-hover:opacity-100 lg:focus:opacity-100' }}"
    >
        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <circle cx="5" cy="12" r="1.75" />
            <circle cx="12" cy="12" r="1.75" />
            <circle cx="19" cy="12" r="1.75" />
        </svg>
    </button>
</div>
