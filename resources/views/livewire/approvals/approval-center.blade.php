@php
    $actionBadgeHelper = fn ($status) => match ($status) {
        \App\Enums\ActionStatus::PENDING_APPROVAL => 'bg-[#FFD56C] text-[#1C1B1B]',
        \App\Enums\ActionStatus::APPROVED => 'bg-[#E5F4F2] text-[#1C1B1B]',
        \App\Enums\ActionStatus::EXECUTED => 'bg-[#60B2AB] text-[#1C1B1B]',
        \App\Enums\ActionStatus::FAILED => 'bg-[#FF7E67] text-[#1C1B1B]',
        default => 'bg-[#EFEAE0] text-[#4D4844]',
    };
@endphp

<div class="sonex-space-bg relative isolate mx-auto max-w-7xl rounded-3xl px-2 py-2 sm:px-4 sm:py-3">
    <div data-sonex-bg-fallback aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 hidden overflow-hidden rounded-3xl sm:block">
        <div class="sonex-space-item sonex-float opacity-75" style="top: 4px; right: 230px;">
            <span class="sonex-space-star text-[24px]">✦</span>
        </div>
        <div class="sonex-space-item sonex-float-slow opacity-55 lg:opacity-70" style="bottom: 10px; left: 20px;">
            <div class="sonex-space-planet scale-75">
                <span class="sonex-space-planet-face">:)</span>
            </div>
        </div>
    </div>

    <div class="relative z-10 space-y-6">
        {{-- Header --}}
        <div class="neo-hero-panel flex flex-col gap-3.5 rounded-3xl p-4 sm:flex-row sm:items-end sm:justify-between sm:p-5">
            <div>
                <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] bg-[#FFD56C] px-2.5 py-0.5 text-[10px] font-black tracking-wider text-[#1C1B1B] uppercase shadow-[2px_2px_0_#1C1B1B]">
                    Human-in-the-Loop Gate
                </span>
                <h2 class="mt-2.5 text-2xl font-black tracking-tight text-[#1C1B1B] sm:text-3xl">Approval Center</h2>
                <p class="mt-1.5 max-w-2xl text-sm font-medium leading-relaxed text-[#5C5550]">
                    Tinjau rencana aksi agen sebelum invoice diterbitkan dan email dikirim ke klien.
                    Tidak ada aksi eksternal yang berjalan tanpa persetujuan Anda.
                </p>
            </div>

            <a
                href="{{ route('projects.index') }}"
                class="neo-btn inline-flex shrink-0 items-center gap-2 self-start rounded-2xl bg-white px-3.5 py-2 text-xs font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6] sm:self-end"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Proyek</span>
            </a>
        </div>

        <x-toast />

        {{-- Summary KPI Strip --}}
        <div data-gsap-card-group="approval-kpi" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="neo-card rounded-3xl bg-[#FFF5D6] p-5">
                <p class="text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Menunggu Persetujuan</p>
                <p class="mt-2 text-3xl font-black tracking-tight text-[#1C1B1B] tabular-nums">{{ $counts['pending'] }}</p>
                <p class="mt-2 text-xs font-bold text-[#B45309]">Perlu review sebelum eksekusi</p>
            </div>

            <div class="neo-card rounded-3xl bg-[#E5F4F2] p-5">
                <p class="text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Tereksekusi</p>
                <p class="mt-2 text-3xl font-black tracking-tight text-[#256D67] tabular-nums">{{ $counts['executed'] }}</p>
                <p class="mt-2 text-xs font-bold text-[#4D4844]">Invoice &amp; email terkirim</p>
            </div>

            <div class="neo-card rounded-3xl p-5">
                <p class="text-xs font-extrabold tracking-wide text-[#77716C] uppercase">Ditolak</p>
                <p class="mt-2 text-3xl font-black tracking-tight text-[#1C1B1B] tabular-nums">{{ $counts['rejected'] }}</p>
                <p class="mt-2 text-xs font-semibold text-[#77716C]">Dibatalkan oleh manusia</p>
            </div>

            <div class="neo-card rounded-3xl bg-[#FFE8E3] p-5">
                <p class="text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Gagal Eksekusi</p>
                <p class="mt-2 text-3xl font-black tracking-tight text-[#C93A2B] tabular-nums">{{ $counts['failed'] }}</p>
                <p class="mt-2 text-xs font-bold text-[#4D4844]">Dapat di-retry dengan aman</p>
            </div>
        </div>

        {{-- Tabs (Stabil: tidak loncat tinggi saat ganti tab, tombol aktif tidak fire AJAX ulang) --}}
        <div class="space-y-3 border-b-2 border-[#1C1B1B]/15 pb-3">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    wire:key="approval-tab-btn-pending"
                    @if ($tab !== 'pending') wire:click="showPending" @endif
                    aria-pressed="{{ $tab === 'pending' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border-2 border-[#1C1B1B] px-4 py-2 text-xs font-black transition-colors sm:text-sm {{ $tab === 'pending' ? 'bg-[#1C1B1B] text-[#FFD56C] shadow-[2px_2px_0_#FFD56C]' : 'bg-white text-[#4D4844] shadow-[2px_2px_0_#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]' }}"
                >
                    <span>Antrean Persetujuan</span>
                    @if ($counts['pending'] > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full border border-[#1C1B1B] bg-[#FF7E67] px-1.5 py-0.5 text-[10px] font-black text-[#1C1B1B] tabular-nums">
                            {{ $counts['pending'] }}
                        </span>
                    @endif
                </button>

                <button
                    type="button"
                    wire:key="approval-tab-btn-history"
                    @if ($tab !== 'history') wire:click="showHistory" @endif
                    aria-pressed="{{ $tab === 'history' ? 'true' : 'false' }}"
                    class="inline-flex items-center rounded-xl border-2 border-[#1C1B1B] px-4 py-2 text-xs font-black transition-colors sm:text-sm {{ $tab === 'history' ? 'bg-[#1C1B1B] text-[#FFD56C] shadow-[2px_2px_0_#FFD56C]' : 'bg-white text-[#4D4844] shadow-[2px_2px_0_#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]' }}"
                >
                    Riwayat Eksekusi
                </button>

                <span
                    wire:loading.inline-flex
                    wire:target="showPending,showHistory,historyStatus,historySearch,historyFrom,historyTo,gotoPage,nextPage,previousPage"
                    class="items-center gap-1.5 self-center px-2 text-xs font-bold text-[#4D4844]"
                >
                    <svg class="h-3.5 w-3.5 animate-spin text-[#1C1B1B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                    </svg>
                    Memuat…
                </span>
            </div>

            @if ($tab === 'history')
                <div wire:key="approval-history-filters" class="flex flex-wrap items-end gap-2">
                    <div>
                        <label for="history-status" class="sr-only">Filter status riwayat</label>
                        <select
                            id="history-status"
                            wire:model.live="historyStatus"
                            class="neo-input-sm rounded-xl px-3 py-2 text-xs font-bold"
                        >
                            <option value="">Semua status</option>
                            <option value="EXECUTED">Tereksekusi</option>
                            <option value="REJECTED">Ditolak</option>
                            <option value="FAILED">Gagal Eksekusi</option>
                        </select>
                    </div>

                    <div>
                        <label for="history-search" class="sr-only">Cari proyek atau klien</label>
                        <input
                            id="history-search"
                            type="search"
                            wire:model.live.debounce.300ms="historySearch"
                            placeholder="Cari proyek / klien…"
                            class="neo-input-sm w-full rounded-xl px-3 py-2 text-xs font-semibold sm:w-48"
                        >
                    </div>

                    <div>
                        <label for="history-from" class="sr-only">Dari tanggal</label>
                        <input
                            id="history-from"
                            type="date"
                            wire:model.live="historyFrom"
                            title="Dari tanggal"
                            class="neo-input-sm rounded-xl px-3 py-2 text-xs font-semibold"
                        >
                    </div>

                    <div>
                        <label for="history-to" class="sr-only">Sampai tanggal</label>
                        <input
                            id="history-to"
                            type="date"
                            wire:model.live="historyTo"
                            title="Sampai tanggal"
                            class="neo-input-sm rounded-xl px-3 py-2 text-xs font-semibold"
                        >
                    </div>
                </div>
            @endif
        </div>

        {{-- Pending Queue --}}
        @if ($tab === 'pending')
            <div wire:key="approval-tab-panel-pending" class="space-y-4">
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
                        class="neo-card rounded-3xl p-5 sm:p-6"
                    >
                        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2.5 py-0.5 text-[10px] font-black {{ $actionBadgeHelper($action->status) }}">
                                        {{ $action->status->label() }}
                                    </span>
                                    <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B]/20 bg-[#FFFBF4] px-2.5 py-0.5 text-[10px] font-extrabold text-[#4D4844]">
                                        {{ $action->action_type->label() }}
                                    </span>
                                    <span class="text-xs font-semibold text-[#77716C]">{{ $action->created_at->diffForHumans() }}</span>
                                </div>

                                <div>
                                    <h3 class="text-base font-black tracking-tight text-[#1C1B1B]">{{ $project->title }}</h3>
                                    <p class="mt-1 text-xs font-medium text-[#77716C]">
                                        Klien: <span class="font-bold text-[#1C1B1B]">{{ $project->client_name }}</span>
                                        · {{ $project->client_email }}
                                    </p>
                                </div>

                                <div class="rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] p-3.5">
                                    <p class="text-[10px] font-black tracking-wider text-[#77716C] uppercase">Permintaan Baru dari Klien</p>
                                    <p class="mt-1 text-sm font-medium leading-relaxed text-[#1C1B1B]">
                                        {{ \Illuminate\Support\Str::limit(trim($newRequestText), 260) }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs font-medium text-[#77716C]">
                                    <span>
                                        Nilai add-on:
                                        <strong class="font-black text-[#1C1B1B] tabular-nums">
                                            {{ \App\Models\Project::formatRupiah((int) $action->final_addon_fee) }}
                                        </strong>
                                    </span>
                                    <span>
                                        Gaya bahasa:
                                        <strong class="font-extrabold text-[#1C1B1B]">{{ $action->selected_tone->label() }}</strong>
                                    </span>
                                    @if ($action->invoice_number)
                                        <span class="rounded-md border border-[#1C1B1B]/20 bg-[#FFF5D6] px-1.5 py-0.5 font-mono text-[11px] font-bold text-[#1C1B1B]">{{ $action->invoice_number }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex shrink-0 flex-col items-stretch gap-2.5 lg:w-52">
                                <button
                                    type="button"
                                    wire:click="openAction({{ $action->id }})"
                                    class="neo-btn inline-flex items-center justify-center gap-2 rounded-2xl bg-[#FF7E67] px-4 py-3 text-sm font-black text-[#1C1B1B]"
                                >
                                    <span>Review & Approve</span>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>

                                <p class="text-center text-[11px] font-medium leading-relaxed text-[#77716C]">
                                    Invoice &amp; email belum dikirim sampai Anda menekan Approve.
                                </p>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="neo-card rounded-3xl px-6 py-16 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl border-2 border-[#1C1B1B] bg-[#60B2AB] text-[#1C1B1B] shadow-[3px_3px_0_#1C1B1B]">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <p class="mt-4 text-base font-black text-[#1C1B1B]">Tidak ada antrean persetujuan</p>
                        <p class="mt-1 text-xs font-medium text-[#77716C]">
                            Semua rencana aksi agen sudah ditinjau. Antrean baru akan muncul setelah Scope Creep Radar mendeteksi permintaan di luar kesepakatan.
                        </p>
                    </div>
                @endforelse
            </div>
        @else
            {{-- History --}}
            <div wire:key="approval-tab-panel-history" class="neo-card overflow-hidden rounded-3xl">
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y-2 divide-[#1C1B1B]/12 text-left text-sm">
                        <thead class="border-b-2 border-[#1C1B1B] bg-[#FFF5D6]">
                            <tr class="text-[11px] font-black tracking-wider text-[#1C1B1B] uppercase">
                                <th class="px-5 py-3.5">Proyek / Klien</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5">Nominal</th>
                                <th class="px-5 py-3.5">Waktu</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y-2 divide-[#1C1B1B]/10">
                            @forelse ($actions as $action)
                                <tr wire:key="history-action-{{ $action->id }}" class="align-top transition-colors hover:bg-[#FFFBF4]">
                                    <td class="px-5 py-4">
                                        <p class="font-black text-[#1C1B1B]">{{ $action->project->title }}</p>
                                        <p class="mt-0.5 text-xs font-medium text-[#77716C]">{{ $action->project->client_name }}</p>
                                        @if ($action->invoice_number)
                                            <p class="mt-1 font-mono text-[11px] font-bold text-[#4D4844]">{{ $action->invoice_number }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2.5 py-0.5 text-[10px] font-black {{ $actionBadgeHelper($action->status) }}">
                                            {{ $action->status->label() }}
                                        </span>
                                        @if ($action->status === \App\Enums\ActionStatus::FAILED && $action->execution_error)
                                            <p class="mt-1.5 max-w-xs text-[11px] font-semibold leading-relaxed text-[#C93A2B]">
                                                {{ \Illuminate\Support\Str::limit($action->execution_error, 120) }}
                                            </p>
                                        @endif
                                        @if ($action->status === \App\Enums\ActionStatus::REJECTED && $action->rejection_reason)
                                            <p class="mt-1.5 max-w-xs text-[11px] font-medium leading-relaxed text-[#77716C]">
                                                {{ \Illuminate\Support\Str::limit($action->rejection_reason, 120) }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 font-black text-[#1C1B1B] tabular-nums">
                                        {{ \App\Models\Project::formatRupiah((int) $action->final_addon_fee) }}
                                    </td>
                                    <td class="px-5 py-4 text-xs font-medium text-[#77716C]">
                                        @if ($action->executed_at)
                                            <p>Eksekusi {{ $action->executed_at->format('d M Y H:i') }}</p>
                                        @elseif ($action->rejected_at)
                                            <p>Ditolak {{ $action->rejected_at->format('d M Y H:i') }}</p>
                                        @else
                                            <p>Dibuat {{ $action->created_at->format('d M Y H:i') }}</p>
                                        @endif
                                        @if ($action->approver)
                                            <p class="mt-0.5 text-[11px] font-semibold text-[#4D4844]">oleh {{ $action->approver->name }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            @if ($action->status === \App\Enums\ActionStatus::EXECUTED && $action->invoice_pdf_path)
                                                <a
                                                    href="{{ route('approvals.download-pdf', $action) }}"
                                                    class="neo-btn inline-flex items-center gap-1.5 rounded-xl bg-[#E5F4F2] px-2.5 py-1.5 text-[11px] font-black text-[#1C1B1B]"
                                                >
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                    </svg>
                                                    PDF
                                                </a>
                                            @endif

                                            <button
                                                type="button"
                                                wire:click="openAction({{ $action->id }})"
                                                class="neo-btn inline-flex items-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-[11px] font-black text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                            >
                                                {{ $action->status === \App\Enums\ActionStatus::FAILED ? 'Review & Retry' : 'Detail' }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-14 text-center">
                                        <p class="text-sm font-black text-[#1C1B1B]">Belum ada riwayat eksekusi</p>
                                        <p class="mt-1 text-xs font-medium text-[#77716C]">Aksi yang sudah dieksekusi, ditolak, atau gagal akan tampil di sini.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile cards --}}
                <div class="divide-y-2 divide-[#1C1B1B]/10 md:hidden">
                    @forelse ($actions as $action)
                        <div wire:key="history-card-{{ $action->id }}" class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-black text-[#1C1B1B]">{{ $action->project->title }}</p>
                                    <p class="mt-0.5 text-xs font-medium text-[#77716C]">{{ $action->project->client_name }}</p>
                                    @if ($action->invoice_number)
                                        <p class="mt-1 font-mono text-[11px] font-bold text-[#4D4844]">{{ $action->invoice_number }}</p>
                                    @endif
                                </div>
                                <span class="inline-flex shrink-0 items-center rounded-lg border-2 border-[#1C1B1B] px-2 py-0.5 text-[10px] font-black {{ $actionBadgeHelper($action->status) }}">
                                    {{ $action->status->label() }}
                                </span>
                            </div>

                            @if ($action->status === \App\Enums\ActionStatus::FAILED && $action->execution_error)
                                <p class="rounded-xl border border-[#1C1B1B] bg-[#FFE8E3] px-2.5 py-2 text-[11px] font-semibold leading-relaxed text-[#C93A2B]">
                                    {{ \Illuminate\Support\Str::limit($action->execution_error, 120) }}
                                </p>
                            @endif
                            @if ($action->status === \App\Enums\ActionStatus::REJECTED && $action->rejection_reason)
                                <p class="rounded-xl border border-[#1C1B1B]/20 bg-[#FFFBF4] px-2.5 py-2 text-[11px] font-medium leading-relaxed text-[#4D4844]">
                                    {{ \Illuminate\Support\Str::limit($action->rejection_reason, 120) }}
                                </p>
                            @endif

                            <div class="flex flex-wrap items-end justify-between gap-2">
                                <div>
                                    <p class="text-sm font-black text-[#1C1B1B] tabular-nums">
                                        {{ \App\Models\Project::formatRupiah((int) $action->final_addon_fee) }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] font-medium text-[#77716C]">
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

                                <div class="flex items-center gap-2">
                                    @if ($action->status === \App\Enums\ActionStatus::EXECUTED && $action->invoice_pdf_path)
                                        <a
                                            href="{{ route('approvals.download-pdf', $action) }}"
                                            class="neo-btn inline-flex items-center gap-1.5 rounded-xl bg-[#E5F4F2] px-2.5 py-1.5 text-[11px] font-black text-[#1C1B1B]"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                            </svg>
                                            PDF
                                        </a>
                                    @endif

                                    <button
                                        type="button"
                                        wire:click="openAction({{ $action->id }})"
                                        class="neo-btn inline-flex items-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-[11px] font-black text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                    >
                                        {{ $action->status === \App\Enums\ActionStatus::FAILED ? 'Review & Retry' : 'Detail' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-14 text-center">
                            <p class="text-sm font-black text-[#1C1B1B]">Belum ada riwayat eksekusi</p>
                            <p class="mt-1 text-xs font-medium text-[#77716C]">Aksi yang sudah dieksekusi, ditolak, atau gagal akan tampil di sini.</p>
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
    </div>

    {{-- Detail modal --}}
    @if ($selectedActionId)
        <livewire:approvals.approval-detail-modal
            :action-id="$selectedActionId"
            wire:key="approval-detail-modal-{{ $selectedActionId }}"
        />
    @endif
</div>
