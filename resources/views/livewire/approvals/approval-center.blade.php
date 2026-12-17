<div class="mx-auto min-w-0 max-w-7xl space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Human-in-the-Loop Gate</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950">Approval Center</h2>
            <p class="mt-1 max-w-2xl text-sm text-zinc-500">
                Tinjau rencana aksi agen sebelum invoice diterbitkan dan email dikirim ke klien.
                Tidak ada aksi eksternal yang berjalan tanpa persetujuan Anda.
            </p>
        </div>

        <a
            href="{{ route('projects.index') }}"
            class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 shadow-2xs transition hover:border-zinc-300 hover:bg-zinc-50"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Proyek</span>
        </a>
    </div>

    <x-toast />

    {{-- Summary --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4">
        <div class="min-w-0 rounded-2xl border border-amber-200/80 bg-amber-50/50 p-4 shadow-2xs sm:p-5">
            <p class="text-xs font-medium text-amber-800">Menunggu Persetujuan</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-amber-950 tabular-nums">{{ $counts['pending'] }}</p>
            <p class="mt-2 text-xs text-amber-700">Perlu review sebelum eksekusi</p>
        </div>

        <div class="min-w-0 rounded-2xl border border-zinc-200/80 bg-white p-4 shadow-2xs sm:p-5">
            <p class="text-xs font-medium text-zinc-500">Tereksekusi</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">{{ $counts['executed'] }}</p>
            <p class="mt-2 text-xs text-zinc-500">Invoice & email terkirim</p>
        </div>

        <div class="min-w-0 rounded-2xl border border-zinc-200/80 bg-white p-4 shadow-2xs sm:p-5">
            <p class="text-xs font-medium text-zinc-500">Ditolak</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">{{ $counts['rejected'] }}</p>
            <p class="mt-2 text-xs text-zinc-500">Dibatalkan oleh manusia</p>
        </div>

        <div class="min-w-0 rounded-2xl border border-zinc-200/80 bg-white p-4 shadow-2xs sm:p-5">
            <p class="text-xs font-medium text-zinc-500">Gagal Eksekusi</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">{{ $counts['failed'] }}</p>
            <p class="mt-2 text-xs text-zinc-500">Dapat di-retry dengan aman</p>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-col gap-3 border-b border-zinc-200/80 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex flex-wrap items-center gap-1">
            <button
                type="button"
                wire:click="showPending"
                class="min-h-11 border-b-2 px-3 py-2.5 text-xs font-semibold whitespace-nowrap transition sm:px-4 sm:text-sm {{ $tab === 'pending' ? 'border-zinc-950 text-zinc-950' : 'border-transparent text-zinc-500 hover:text-zinc-800' }}"
            >
                Antrean Persetujuan
                @if ($counts['pending'] > 0)
                    <span class="ml-1.5 inline-flex min-w-5 items-center justify-center rounded-full bg-amber-500 px-1.5 py-0.5 text-[11px] font-semibold text-white tabular-nums">
                        {{ $counts['pending'] }}
                    </span>
                @endif
            </button>

            <button
                type="button"
                wire:click="showHistory"
                class="min-h-11 border-b-2 px-3 py-2.5 text-xs font-semibold whitespace-nowrap transition sm:px-4 sm:text-sm {{ $tab === 'history' ? 'border-zinc-950 text-zinc-950' : 'border-transparent text-zinc-500 hover:text-zinc-800' }}"
            >
                Riwayat Eksekusi
            </button>

            <span
                wire:loading
                wire:target="showPending,showHistory,historyStatus,historySearch,historyFrom,historyTo,gotoPage,nextPage,previousPage"
                class="inline-flex items-center gap-1.5 self-center px-2 text-xs text-zinc-500"
            >
                <svg class="h-3.5 w-3.5 animate-spin text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                </svg>
                Memuat…
            </span>
        </div>

        @if ($tab === 'history')
            <div class="flex flex-wrap items-end gap-2 pb-2">
                <div class="min-w-0">
                    <label for="history-status" class="sr-only">Filter status riwayat</label>
                    <select
                        id="history-status"
                        wire:model.live="historyStatus"
                        class="max-w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-xs font-medium text-zinc-700 focus:border-zinc-950 focus:outline-none"
                    >
                        <option value="">Semua status</option>
                        <option value="EXECUTED">Tereksekusi</option>
                        <option value="REJECTED">Ditolak</option>
                        <option value="FAILED">Gagal Eksekusi</option>
                    </select>
                </div>

                <div class="min-w-0 w-full sm:w-auto">
                    <label for="history-search" class="sr-only">Cari proyek atau klien</label>
                    <input
                        id="history-search"
                        type="search"
                        wire:model.live.debounce.300ms="historySearch"
                        placeholder="Cari proyek / klien…"
                        class="w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-xs font-medium text-zinc-700 focus:border-zinc-950 focus:outline-none sm:w-48"
                    >
                </div>

                <div class="min-w-0">
                    <label for="history-from" class="sr-only">Dari tanggal</label>
                    <input
                        id="history-from"
                        type="date"
                        wire:model.live="historyFrom"
                        title="Dari tanggal"
                        class="max-w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-xs font-medium text-zinc-700 focus:border-zinc-950 focus:outline-none"
                    >
                </div>

                <div class="min-w-0">
                    <label for="history-to" class="sr-only">Sampai tanggal</label>
                    <input
                        id="history-to"
                        type="date"
                        wire:model.live="historyTo"
                        title="Sampai tanggal"
                        class="max-w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-xs font-medium text-zinc-700 focus:border-zinc-950 focus:outline-none"
                    >
                </div>
            </div>
        @endif
    </div>

    {{-- Pending Queue --}}
    @if ($tab === 'pending')
        <div class="space-y-4">
            @forelse ($actions as $action)
                @php
                    $project = $action->project;
                    $newRequest = data_get($action->tool_payload, 'comparison_data.new_request')
                        ?? data_get($action->tool_payload, 'comparison_data.request')
                        ?? $action->trigger_message;
                    $newRequestText = is_array($newRequest)
                        ? (json_encode($newRequest, JSON_UNESCAPED_UNICODE) ?: '')
                        : (string) $newRequest;
                @endphp

                <article
                    wire:key="pending-action-{{ $action->id }}"
                    class="min-w-0 rounded-2xl border border-zinc-200/80 bg-white p-4 shadow-2xs transition hover:border-zinc-300 sm:p-5"
                >
                    <div class="flex flex-col gap-4 sm:gap-5 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1 space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $action->status->badgeClasses() }}">
                                    {{ $action->status->label() }}
                                </span>
                                <span class="inline-flex items-center rounded-full bg-zinc-100 px-2.5 py-0.5 text-[11px] font-medium text-zinc-700">
                                    {{ $action->action_type->label() }}
                                </span>
                                <span class="text-xs text-zinc-400">{{ $action->created_at->diffForHumans() }}</span>
                            </div>

                            <div>
                                <h3 class="text-base font-bold tracking-tight break-words text-zinc-950">{{ $project->title }}</h3>
                                <p class="mt-1 text-xs break-words text-zinc-500">
                                    Klien: <span class="font-medium text-zinc-700">{{ $project->client_name }}</span>
                                    · <span class="break-all">{{ $project->client_email }}</span>
                                </p>
                            </div>

                            <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/80 p-3.5">
                                <p class="text-[11px] font-semibold tracking-wider text-zinc-400 uppercase">Permintaan Baru dari Klien</p>
                                <p class="mt-1 text-sm leading-relaxed break-words text-zinc-700">
                                    {{ \Illuminate\Support\Str::limit(trim($newRequestText), 260) }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-zinc-500">
                                <span>
                                    Nilai add-on:
                                    <strong class="font-semibold text-zinc-950 tabular-nums">
                                        {{ \App\Models\Project::formatRupiah((int) $action->final_addon_fee) }}
                                    </strong>
                                </span>
                                <span>
                                    Gaya bahasa:
                                    <strong class="font-medium text-zinc-700">{{ $action->selected_tone->label() }}</strong>
                                </span>
                                @if ($action->invoice_number)
                                    <span class="font-mono text-[11px] text-zinc-400">{{ $action->invoice_number }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-col items-stretch gap-2 lg:w-52">
                            <button
                                type="button"
                                wire:click="openAction({{ $action->id }})"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-zinc-950 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-zinc-800"
                            >
                                Review & Approve
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>

                            <p class="text-center text-[11px] leading-relaxed text-zinc-400">
                                Invoice & email belum dikirim sampai Anda menekan Approve.
                            </p>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-zinc-300 bg-white px-6 py-16 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <p class="mt-4 text-sm font-semibold text-zinc-900">Tidak ada antrean persetujuan</p>
                    <p class="mt-1 text-xs text-zinc-500">
                        Semua rencana aksi agen sudah ditinjau. Antrean baru akan muncul setelah Scope Creep Radar mendeteksi permintaan di luar kesepakatan.
                    </p>
                </div>
            @endforelse
        </div>
    @else
        {{-- History --}}
        <div class="overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-2xs">
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-zinc-200/80 text-left text-sm">
                    <thead class="bg-zinc-50/80">
                        <tr class="text-[11px] font-semibold tracking-wider text-zinc-500 uppercase">
                            <th class="px-5 py-3">Proyek / Klien</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Nominal</th>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($actions as $action)
                            <tr wire:key="history-action-{{ $action->id }}" class="align-top transition hover:bg-zinc-50/70">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-zinc-950">{{ $action->project->title }}</p>
                                    <p class="mt-0.5 text-xs text-zinc-500">{{ $action->project->client_name }}</p>
                                    @if ($action->invoice_number)
                                        <p class="mt-1 font-mono text-[11px] text-zinc-400">{{ $action->invoice_number }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $action->status->badgeClasses() }}">
                                        {{ $action->status->label() }}
                                    </span>
                                    @if ($action->status === \App\Enums\ActionStatus::FAILED && $action->execution_error)
                                        <p class="mt-1.5 max-w-xs text-[11px] leading-relaxed text-rose-600">
                                            {{ \Illuminate\Support\Str::limit($action->execution_error, 120) }}
                                        </p>
                                    @endif
                                    @if ($action->status === \App\Enums\ActionStatus::REJECTED && $action->rejection_reason)
                                        <p class="mt-1.5 max-w-xs text-[11px] leading-relaxed text-zinc-500">
                                            {{ \Illuminate\Support\Str::limit($action->rejection_reason, 120) }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 font-semibold text-zinc-950 tabular-nums">
                                    {{ \App\Models\Project::formatRupiah((int) $action->final_addon_fee) }}
                                </td>
                                <td class="px-5 py-4 text-xs text-zinc-500">
                                    @if ($action->executed_at)
                                        <p>Eksekusi {{ $action->executed_at->format('d M Y H:i') }}</p>
                                    @elseif ($action->rejected_at)
                                        <p>Ditolak {{ $action->rejected_at->format('d M Y H:i') }}</p>
                                    @else
                                        <p>Dibuat {{ $action->created_at->format('d M Y H:i') }}</p>
                                    @endif
                                    @if ($action->approver)
                                        <p class="mt-0.5 text-[11px] text-zinc-400">oleh {{ $action->approver->name }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($action->status === \App\Enums\ActionStatus::EXECUTED && $action->invoice_pdf_path)
                                            <a
                                                href="{{ route('approvals.download-pdf', $action) }}"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-zinc-700 transition hover:border-zinc-300 hover:bg-zinc-50"
                                            >
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                </svg>
                                                PDF
                                            </a>
                                        @endif

                                        <button
                                            type="button"
                                            wire:click="openAction({{ $action->id }})"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-zinc-700 transition hover:border-zinc-300 hover:bg-zinc-50"
                                        >
                                            {{ $action->status === \App\Enums\ActionStatus::FAILED ? 'Review & Retry' : 'Detail' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-14 text-center">
                                    <p class="text-sm font-semibold text-zinc-900">Belum ada riwayat eksekusi</p>
                                    <p class="mt-1 text-xs text-zinc-500">Aksi yang sudah dieksekusi, ditolak, atau gagal akan tampil di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <div class="divide-y divide-zinc-100 md:hidden">
                @forelse ($actions as $action)
                    <div wire:key="history-card-{{ $action->id }}" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-zinc-950">{{ $action->project->title }}</p>
                                <p class="mt-0.5 text-xs text-zinc-500">{{ $action->project->client_name }}</p>
                                @if ($action->invoice_number)
                                    <p class="mt-1 font-mono text-[11px] text-zinc-400">{{ $action->invoice_number }}</p>
                                @endif
                            </div>
                            <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $action->status->badgeClasses() }}">
                                {{ $action->status->label() }}
                            </span>
                        </div>

                        @if ($action->status === \App\Enums\ActionStatus::FAILED && $action->execution_error)
                            <p class="rounded-lg bg-rose-50 px-2.5 py-2 text-[11px] leading-relaxed text-rose-600">
                                {{ \Illuminate\Support\Str::limit($action->execution_error, 120) }}
                            </p>
                        @endif
                        @if ($action->status === \App\Enums\ActionStatus::REJECTED && $action->rejection_reason)
                            <p class="rounded-lg bg-zinc-50 px-2.5 py-2 text-[11px] leading-relaxed text-zinc-500">
                                {{ \Illuminate\Support\Str::limit($action->rejection_reason, 120) }}
                            </p>
                        @endif

                        <div class="flex flex-wrap items-end justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-zinc-950 tabular-nums">
                                    {{ \App\Models\Project::formatRupiah((int) $action->final_addon_fee) }}
                                </p>
                                <p class="mt-0.5 text-[11px] text-zinc-500">
                                    @if ($action->executed_at)
                                        Eksekusi {{ $action->executed_at->format('d M Y H:i') }}
                                    @elseif ($action->rejected_at)
                                        Ditolak {{ $action->rejected_at->format('d M Y H:i') }}
                                    @else
                                        Dibuat {{ $action->created_at->format('d M Y H:i') }}
                                    @endif
                                    @if ($action->approver)
                                        · oleh {{ $action->approver->name }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                @if ($action->status === \App\Enums\ActionStatus::EXECUTED && $action->invoice_pdf_path)
                                    <a
                                        href="{{ route('approvals.download-pdf', $action) }}"
                                        class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-zinc-700 transition hover:border-zinc-300 hover:bg-zinc-50"
                                    >
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        PDF
                                    </a>
                                @endif

                                <button
                                    type="button"
                                    wire:click="openAction({{ $action->id }})"
                                    class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-zinc-700 transition hover:border-zinc-300 hover:bg-zinc-50"
                                >
                                    {{ $action->status === \App\Enums\ActionStatus::FAILED ? 'Review & Retry' : 'Detail' }}
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-14 text-center">
                        <p class="text-sm font-semibold text-zinc-900">Belum ada riwayat eksekusi</p>
                        <p class="mt-1 text-xs text-zinc-500">Aksi yang sudah dieksekusi, ditolak, atau gagal akan tampil di sini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    @if ($actions->hasPages())
        <div class="pt-1">
            {{ $actions->links() }}
        </div>
    @endif

    {{-- Detail modal --}}
    @if ($selectedActionId)
        <livewire:approvals.approval-detail-modal
            :action-id="$selectedActionId"
            wire:key="approval-detail-modal-{{ $selectedActionId }}"
        />
    @endif
</div>
