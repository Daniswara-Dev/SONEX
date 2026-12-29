{{-- Bar Pratinjau Lampiran Terpilih sebelum Dikirim --}}
<template x-if="pendingAttachment">
    <div class="sonex-chat-pop-in mb-2 flex items-center justify-between gap-2.5 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFF5D6] px-3 py-2 text-xs">
        <div class="flex min-w-0 items-center gap-2.5">
            <template x-if="pendingAttachment.previewUrl">
                <img :src="pendingAttachment.previewUrl" :alt="pendingAttachment.name" class="h-10 w-10 shrink-0 rounded-xl border-2 border-[#1C1B1B] object-cover">
            </template>
            <template x-if="!pendingAttachment.previewUrl">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#1C1B1B] text-[#FFD56C]">
                    <template x-if="pendingAttachment.kind === 'video'">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                    </template>
                    <template x-if="pendingAttachment.kind !== 'video'">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </template>
                </span>
            </template>
            <div class="min-w-0">
                <p class="truncate text-xs font-extrabold text-[#1C1B1B]" x-text="pendingAttachment.name"></p>
                <p class="text-[11px] font-semibold text-[#4D4844]">
                    <span x-text="formatSize(pendingAttachment.size)"></span>
                    <span> · Enkripsi E2EE</span>
                    <template x-if="uploadProgress > 0">
                        <span class="font-black text-[#1C1B1B]" x-text="' · Mengunggah ' + uploadProgress + '%'"></span>
                    </template>
                </p>
            </div>
        </div>
        <button
            type="button"
            @click="clearPendingAttachment()"
            aria-label="Hapus lampiran terpilih"
            class="shrink-0 rounded-lg border-2 border-transparent px-2 py-1 font-bold text-[#1C1B1B] transition hover:border-[#1C1B1B] hover:bg-white"
        >
            ✕
        </button>
    </div>
</template>

{{-- Input File Tersembunyi (Dokumen & Foto/Video) --}}
<input
    type="file"
    x-ref="docInput"
    @change="handleFileSelected($event, 'document')"
    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar"
    class="hidden"
>
<input
    type="file"
    x-ref="mediaInput"
    @change="handleFileSelected($event, 'media')"
    accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
    class="hidden"
>
