{{-- Seluruh overlay interaksi chat di-isolate dengan wire:ignore agar polling 4 detik Livewire tidak mengganggu state/modal Alpine --}}
<div wire:ignore>
    {{-- Context Menu Pesan Chat (Klik Kanan Desktop / Tahan di HP) --}}
    <div
        x-show="contextMenu !== null"
        x-transition:enter="sonex-chat-t-menu-backdrop-enter"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="sonex-chat-t-menu-backdrop-leave"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="closeMessageMenu()"
        @contextmenu.prevent="closeMessageMenu()"
        @keydown.escape.window="closeMessageMenu(); closeMessageInfo(); closeDeleteModal(); closeLightbox(); closeAttachMenu();"
        style="display: none;"
        class="fixed inset-0 z-50"
    >
        <div
            x-show="contextMenu !== null"
            data-chat-stagger-container="context-menu"
            x-transition:enter="sonex-chat-t-menu-enter"
            x-transition:enter-start="opacity-0 scale-[0.92] -translate-y-3.5"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="sonex-chat-t-menu-leave"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-[0.94] -translate-y-2.5"
            @click.stop
            :style="contextMenu ? `left: ${contextMenu.x}px; top: ${contextMenu.y}px;` : ''"
            role="menu"
            aria-label="Aksi pesan chat"
            class="origin-top fixed w-48 overflow-hidden rounded-2xl border-2 border-[#1C1B1B] bg-[#1C1B1B] p-1.5 text-xs text-[#FFFBF4] shadow-[4px_4px_0_#FFD56C]"
        >
            <div x-show="contextMenu && !contextMenu.isDeletedForEveryone">
                <button
                    type="button"
                    role="menuitem"
                    data-chat-stagger-item
                    @click.stop="openMessageInfo()"
                    class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-medium text-zinc-100 transition hover:bg-white/10"
                >
                    <svg class="h-4 w-4 shrink-0 text-zinc-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                    <span>Info pesan</span>
                </button>

                <button
                    type="button"
                    role="menuitem"
                    data-chat-stagger-item
                    @click.stop="startReply()"
                    class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-medium text-zinc-100 transition hover:bg-white/10"
                >
                    <svg class="h-4 w-4 shrink-0 text-zinc-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                    </svg>
                    <span>Balas</span>
                </button>

                <button
                    type="button"
                    role="menuitem"
                    data-chat-stagger-item
                    x-show="contextMenu && contextMenu.canModify && canEditMessage(contextMenu.id)"
                    @click.stop="startEdit()"
                    class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-medium text-zinc-100 transition hover:bg-white/10"
                >
                    <svg class="h-4 w-4 shrink-0 text-zinc-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                    </svg>
                    <span>Edit</span>
                </button>
            </div>

            <div x-show="contextMenu && contextMenu.canDelete !== false">
                <div x-show="contextMenu && !contextMenu.isDeletedForEveryone" class="my-1 border-t border-white/10"></div>
                <button
                    type="button"
                    role="menuitem"
                    data-chat-stagger-item
                    @click.stop="openDeleteModal()"
                    class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-medium text-rose-400 transition hover:bg-rose-500/15"
                >
                    <svg class="h-4 w-4 shrink-0 text-rose-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                    </svg>
                    <span>Hapus</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Pilihan Hapus Pesan (Ala WhatsApp: Hapus untuk Semua Orang / Hapus untuk Saya) --}}
    <div
        x-show="deleteModal !== null"
        x-transition:enter="sonex-chat-t-backdrop-enter"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="sonex-chat-t-backdrop-leave"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="closeDeleteModal()"
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/45 p-4 backdrop-blur-xs"
    >
        <div
            x-show="deleteModal !== null"
            data-chat-stagger-container="delete-modal"
            x-transition:enter="sonex-chat-t-modal-enter"
            x-transition:enter-start="opacity-0 scale-[0.93] translate-y-7 blur-[2px]"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0 blur-0"
            x-transition:leave="sonex-chat-t-modal-leave"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-[0.95] translate-y-5"
            @click.stop
            role="dialog"
            aria-modal="true"
            aria-label="Hapus pesan"
            class="w-full max-w-xs overflow-hidden rounded-3xl border-2 border-[#1C1B1B] bg-white p-5 shadow-[6px_6px_0_#1C1B1B]"
        >
            <h3 data-chat-stagger-item class="text-sm font-black text-[#1C1B1B]">Hapus pesan?</h3>
            <p
                data-chat-stagger-item
                class="mt-1.5 text-xs font-medium leading-relaxed text-[#77716C]"
                x-text="deleteModal?.canDeleteForEveryone
                    ? 'Pilih apakah pesan ini dihapus untuk semua orang di ruang chat atau hanya untuk Anda.'
                    : 'Pesan ini hanya akan dihapus dari tampilan chat Anda.'"
            ></p>

            <div class="mt-4 flex flex-col gap-2">
                <button
                    type="button"
                    data-chat-stagger-item
                    x-show="deleteModal?.canDeleteForEveryone"
                    @click="executeDeleteMessage('everyone')"
                    :disabled="deletingMessageId !== null"
                    class="neo-btn w-full rounded-xl bg-[#FF7E67] px-3.5 py-2.5 text-xs font-black text-[#1C1B1B] disabled:opacity-50"
                >
                    Hapus untuk semua orang
                </button>

                <button
                    type="button"
                    data-chat-stagger-item
                    @click="executeDeleteMessage('me')"
                    :disabled="deletingMessageId !== null"
                    class="neo-btn w-full rounded-xl bg-[#FFF5D6] px-3.5 py-2.5 text-xs font-extrabold text-[#1C1B1B] disabled:opacity-50"
                >
                    Hapus untuk saya
                </button>

                <button
                    type="button"
                    data-chat-stagger-item
                    @click="closeDeleteModal()"
                    class="w-full rounded-xl px-3.5 py-2 text-xs font-bold text-[#77716C] transition hover:bg-[#FFFBF4] hover:text-[#1C1B1B]"
                >
                    Batal
                </button>
            </div>
        </div>
    </div>

    {{-- Toast Urungkan Penghapusan Pesan (Aktif 6 Detik Ala WhatsApp) --}}
    <div
        x-show="undoToast !== null"
        x-transition:enter="sonex-chat-t-toast-enter"
        x-transition:enter-start="opacity-0 translate-y-6 scale-90"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="sonex-chat-t-toast-leave"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-5 scale-90"
        style="display: none;"
        role="status"
        aria-live="polite"
        class="fixed bottom-5 left-1/2 z-50 w-[calc(100%-2rem)] max-w-sm -translate-x-1/2"
    >
        <div class="flex items-center justify-between gap-3 rounded-2xl border-2 border-[#1C1B1B] bg-[#1C1B1B] px-4 py-3 text-xs text-[#FFFBF4] shadow-[4px_4px_0_#FFD56C]">
            <div class="flex min-w-0 items-center gap-2">
                <span class="truncate font-bold text-[#FFFBF4]" x-text="undoToast?.label || ''"></span>
                <span
                    class="shrink-0 rounded-md bg-white/15 px-1.5 py-0.5 text-[10px] font-black text-[#FFD56C] tabular-nums"
                    x-text="(undoToast?.remainingSeconds ?? 0) + 'd'"
                ></span>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <button
                    type="button"
                    @click="undoDelete()"
                    :disabled="undoingDelete"
                    class="rounded-lg bg-[#60B2AB] px-2.5 py-1 text-xs font-black text-[#1C1B1B] transition hover:bg-[#FFD56C] disabled:opacity-50"
                >
                    <span x-text="undoingDelete ? 'Mengembalikan...' : 'Urungkan'"></span>
                </button>
                <button
                    type="button"
                    @click="dismissUndoToast()"
                    aria-label="Tutup notifikasi"
                    class="inline-flex h-6 w-6 items-center justify-center rounded-md text-[#E5DFD6] transition hover:bg-white/15 hover:text-white"
                >
                    ✕
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Info Pesan (Ringkas Ala WhatsApp) --}}
    <div
        x-show="infoModal !== null"
        x-transition:enter="sonex-chat-t-backdrop-enter"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="sonex-chat-t-backdrop-leave"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="closeMessageInfo()"
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center bg-[#1C1B1B]/50 p-4 backdrop-blur-xs"
    >
        <div
            x-show="infoModal !== null"
            data-chat-stagger-container="info-modal"
            x-transition:enter="sonex-chat-t-modal-enter"
            x-transition:enter-start="opacity-0 scale-[0.93] translate-y-7 blur-[2px]"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0 blur-0"
            x-transition:leave="sonex-chat-t-modal-leave"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-[0.95] translate-y-5"
            @click.stop
            role="dialog"
            aria-modal="true"
            aria-label="Info pesan"
            class="w-full max-w-sm overflow-hidden rounded-3xl border-2 border-[#1C1B1B] bg-white shadow-[6px_6px_0_#1C1B1B]"
        >
            {{-- Header --}}
            <div data-chat-stagger-item class="flex items-center gap-3 border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-4 py-3.5">
                <button
                    type="button"
                    @click="closeMessageInfo()"
                    aria-label="Tutup info pesan"
                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border-2 border-transparent text-[#1C1B1B] transition hover:border-[#1C1B1B] hover:bg-white"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <h3 class="text-sm font-black text-[#1C1B1B]">Info pesan</h3>
            </div>

            <div>
                {{-- Preview Bubble Pesan --}}
                <div data-chat-stagger-item class="border-b-2 border-[#1C1B1B]/12 bg-[#FFFBF4] px-4 py-4">
                    <div class="flex" :class="infoModal?.isOwn ? 'justify-end' : 'justify-start'">
                        <div
                            class="max-w-[85%] rounded-2xl border-2 border-[#1C1B1B] px-3.5 py-2"
                            :class="infoModal?.isOwn ? 'rounded-tr-sm bg-[#1C1B1B] text-[#FFFBF4] shadow-[2px_2px_0_#FFD56C]' : 'rounded-tl-sm bg-white text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]'"
                        >
                            <p class="max-h-28 overflow-y-auto text-xs leading-relaxed whitespace-pre-wrap break-words" x-text="infoModal?.preview || ''"></p>
                            <div class="mt-1 flex items-center justify-end gap-1 text-[10px] text-zinc-400 tabular-nums">
                                <span x-text="infoModal?.sentTime || ''"></span>
                                <span
                                    x-show="infoModal?.isOwn"
                                    :class="infoModal?.isRead ? 'text-sky-400' : 'text-zinc-400'"
                                >
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2 12.5l4 4L15 7.5" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 16.5l1.5 1.5L22 7.5" />
                                    </svg>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Status Dibaca & Tersampaikan --}}
                <div class="space-y-4 px-5 py-4 text-xs">
                    <div data-chat-stagger-item>
                        <div class="flex items-center gap-2 font-medium text-zinc-900">
                            <svg class="h-4 w-4 text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12.5l4 4L15 7.5" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 16.5l1.5 1.5L22 7.5" />
                            </svg>
                            <span>Dibaca</span>
                        </div>
                        <p class="mt-1 text-zinc-500" x-text="infoModal?.readAt || '-'"></p>
                    </div>

                    <div data-chat-stagger-item>
                        <div class="flex items-center gap-2 font-medium text-zinc-900">
                            <svg class="h-4 w-4 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12.5l4 4L15 7.5" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 16.5l1.5 1.5L22 7.5" />
                            </svg>
                            <span>Tersampaikan</span>
                        </div>
                        <p class="mt-1 text-zinc-500" x-text="infoModal?.deliveredAt || '-'"></p>
                    </div>

                    <div data-chat-stagger-item x-show="Boolean(infoModal?.editedAt)" class="border-t border-zinc-100 pt-3">
                        <p class="font-medium text-zinc-700">Diedit</p>
                        <p class="mt-0.5 text-zinc-500" x-text="infoModal?.editedAt || ''"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Lightbox Preview Foto Terenkripsi --}}
    <div
        x-show="lightboxImage !== null"
        x-transition:enter="sonex-chat-t-backdrop-enter"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="sonex-chat-t-backdrop-leave"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="closeLightbox()"
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/85 p-4 backdrop-blur-xs"
    >
        <div
            x-show="lightboxImage !== null"
            x-transition:enter="sonex-chat-t-modal-enter"
            x-transition:enter-start="opacity-0 scale-[0.9] translate-y-6"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="sonex-chat-t-modal-leave"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-[0.92] translate-y-5"
            @click.stop
            class="relative flex max-h-[90vh] max-w-4xl flex-col items-center gap-3"
        >
            <div class="flex w-full items-center justify-between gap-4 text-xs text-white">
                <span class="truncate font-medium" x-text="lightboxImage?.name || ''"></span>
                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        @click="lightboxImage && downloadAttachment(lightboxImage.msgId)"
                        class="rounded-lg bg-white/15 px-3 py-1.5 font-semibold text-white transition hover:bg-white/25"
                    >
                        Unduh
                    </button>
                    <button
                        type="button"
                        @click="closeLightbox()"
                        aria-label="Tutup pratinjau gambar"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/15 text-white transition hover:bg-white/25"
                    >
                        ✕
                    </button>
                </div>
            </div>
            <img
                :src="lightboxImage?.url || ''"
                :alt="lightboxImage?.name || ''"
                class="max-h-[82vh] max-w-full rounded-2xl object-contain shadow-2xl"
            >
        </div>
    </div>
</div>
