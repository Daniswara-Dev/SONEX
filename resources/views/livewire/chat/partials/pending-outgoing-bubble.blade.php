{{-- Antrean Optimistic Bubble dengan Animasi Loading saat Mengirim Chat / Foto / Video / Dokumen --}}
<template x-for="item in pendingOutgoingQueue" :key="item.clientId">
    <div class="sonex-chat-msg-enter-right flex justify-end" aria-live="polite">
        <div class="max-w-[85%] rounded-2xl rounded-tr-sm border-2 border-[#1C1B1B] bg-[#1C1B1B]/95 px-3.5 py-2.5 text-[#FFFBF4] shadow-[2px_2px_0_#FFD56C]">
            <template x-if="item.replyTo">
                <div class="mb-2 rounded-lg border-l-2 border-zinc-400 bg-white/10 px-2.5 py-1.5 text-[11px]">
                    <p class="font-semibold text-zinc-200" x-text="item.replyTo.senderName"></p>
                    <p class="truncate text-zinc-300" x-text="item.replyTo.preview"></p>
                </div>
            </template>

            <template x-if="item.attachment">
                <div class="mb-1.5">
                    <template x-if="item.attachment.kind === 'image' && item.attachment.previewUrl">
                        <div class="relative overflow-hidden rounded-xl">
                            <img
                                :src="item.attachment.previewUrl"
                                :alt="item.attachment.name"
                                class="max-h-56 w-full max-w-[260px] rounded-xl object-cover opacity-55"
                            >
                            <div class="absolute inset-0 flex flex-col items-center justify-center gap-1.5 bg-zinc-950/35 px-3 text-center">
                                <svg class="h-6 w-6 animate-spin text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                                </svg>
                                <span class="rounded-full bg-zinc-950/80 px-2.5 py-0.5 text-[10px] font-semibold text-white tabular-nums" x-text="item.progress > 0 ? item.progress + '%' : item.stage"></span>
                            </div>
                        </div>
                    </template>

                    <template x-if="item.attachment.kind !== 'image' || !item.attachment.previewUrl">
                        <div class="rounded-xl bg-white/10 px-3 py-2.5">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/15">
                                    <svg class="h-4.5 w-4.5 animate-spin text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-semibold text-white" x-text="item.attachment.name"></p>
                                    <p class="text-[10px] text-zinc-300 tabular-nums">
                                        <span x-text="item.attachment.formattedSize"></span>
                                        <span> · </span>
                                        <span x-text="item.progress > 0 ? 'Mengunggah ' + item.progress + '%' : item.stage"></span>
                                    </p>
                                </div>
                            </div>
                            <div class="mt-2 h-1 w-full overflow-hidden rounded-full bg-white/15">
                                <div
                                    class="h-full rounded-full bg-white transition-all duration-[350ms] ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    :style="`width: ${Math.max(12, item.progress)}%`"
                                ></div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <template x-if="item.text">
                <p class="text-xs leading-relaxed text-white whitespace-pre-wrap break-words" x-text="item.text"></p>
            </template>

            <div class="mt-1 flex items-center justify-end gap-1.5 text-[10px] text-zinc-400">
                <span class="inline-flex items-center gap-0.5" aria-hidden="true">
                    <span class="sonex-chat-dot h-1 w-1 rounded-full bg-zinc-300"></span>
                    <span class="sonex-chat-dot h-1 w-1 rounded-full bg-zinc-300"></span>
                    <span class="sonex-chat-dot h-1 w-1 rounded-full bg-zinc-300"></span>
                </span>
                <span x-text="item.progress > 0 ? item.progress + '%' : 'Mengirim...'"></span>
            </div>
        </div>
    </div>
</template>
