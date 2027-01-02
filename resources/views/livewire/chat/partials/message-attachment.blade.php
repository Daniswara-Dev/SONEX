@props(['msg', 'inverted' => false])

@if ($msg->hasAttachment())
    <div wire:ignore class="mb-1.5" x-data="{ msgId: {{ $msg->id }} }">
        <template x-if="attachmentInfo(msgId)">
            <div>
                {{-- IMAGE ATTACHMENT --}}
                <template x-if="attachmentInfo(msgId).kind === 'image'">
                    <div>
                        <template x-if="attachmentInfo(msgId).url">
                            <button
                                type="button"
                                @click="openLightbox(msgId)"
                                class="sonex-chat-media-in group relative block overflow-hidden rounded-xl transition-transform duration-[320ms] ease-[cubic-bezier(0.22,1,0.36,1)] hover:scale-[1.015] active:scale-[0.985] focus:outline-none"
                                title="Klik untuk melihat gambar penuh"
                            >
                                <img
                                    :src="attachmentInfo(msgId).url"
                                    :alt="attachmentInfo(msgId).name"
                                    class="max-h-64 w-full max-w-[280px] rounded-xl object-cover"
                                >
                            </button>
                        </template>
                        <template x-if="!attachmentInfo(msgId).url">
                            <div class="flex h-36 w-[min(240px,100%)] min-w-[160px] flex-col items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-[11px] {{ $inverted ? 'bg-white/10 text-zinc-200' : 'border border-zinc-200 bg-zinc-100/80 text-zinc-600' }}">
                                <template x-if="attachmentInfo(msgId).error">
                                    <span class="text-center text-rose-400" x-text="attachmentInfo(msgId).error"></span>
                                </template>
                                <template x-if="!attachmentInfo(msgId).error">
                                    <div class="flex flex-col items-center gap-2">
                                        <svg class="h-5 w-5 animate-spin opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                                        </svg>
                                        <span class="animate-pulse text-[11px]">Memuat &amp; mendekripsi foto...</span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- VIDEO ATTACHMENT --}}
                <template x-if="attachmentInfo(msgId).kind === 'video'">
                    <div>
                        <template x-if="attachmentInfo(msgId).url">
                            <video
                                :src="attachmentInfo(msgId).url"
                                controls
                                playsinline
                                preload="metadata"
                                class="sonex-chat-media-in max-h-64 w-full max-w-[300px] rounded-xl bg-black"
                            ></video>
                        </template>
                        <template x-if="!attachmentInfo(msgId).url">
                            <div class="flex h-36 w-[min(260px,100%)] min-w-[160px] flex-col items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-[11px] {{ $inverted ? 'bg-white/10 text-zinc-200' : 'border border-zinc-200 bg-zinc-100/80 text-zinc-600' }}">
                                <template x-if="attachmentInfo(msgId).error">
                                    <span class="text-center text-rose-400" x-text="attachmentInfo(msgId).error"></span>
                                </template>
                                <template x-if="!attachmentInfo(msgId).error">
                                    <div class="flex flex-col items-center gap-2">
                                        <svg class="h-5 w-5 animate-spin opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                                        </svg>
                                        <span class="animate-pulse text-[11px]">Memuat &amp; mendekripsi video...</span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- DOCUMENT ATTACHMENT --}}
                <template x-if="attachmentInfo(msgId).kind === 'document'">
                    <div class="sonex-chat-media-in flex items-center justify-between gap-2.5 rounded-xl px-3 py-2.5 {{ $inverted ? 'bg-white/12 text-[#FFFBF4] border border-white/20' : 'border-2 border-[#1C1B1B] bg-[#FFFBF4] text-[#1C1B1B]' }}">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $inverted ? 'bg-[#FFD56C] text-[#1C1B1B]' : 'border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B]' }}">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-extrabold" x-text="attachmentInfo(msgId).name"></p>
                                <p class="text-[10px] font-semibold {{ $inverted ? 'text-[#E5DFD6]' : 'text-[#77716C]' }}" x-text="attachmentInfo(msgId).formattedSize"></p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="downloadAttachment(msgId)"
                            :disabled="attachmentInfo(msgId).loading"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-black transition disabled:opacity-60 {{ $inverted ? 'bg-[#FFD56C] text-[#1C1B1B] hover:bg-[#FFF5D6]' : 'border-2 border-[#1C1B1B] bg-[#1C1B1B] text-[#FFD56C] hover:bg-[#2F2D2D]' }}"
                        >
                            <template x-if="attachmentInfo(msgId).loading">
                                <svg class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                    <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                                </svg>
                            </template>
                            <span x-text="attachmentInfo(msgId).loading ? 'Memuat...' : 'Unduh'"></span>
                        </button>
                    </div>
                </template>
            </div>
        </template>
    </div>
@endif
