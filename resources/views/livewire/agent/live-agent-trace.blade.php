<div class="neo-card overflow-hidden rounded-3xl" x-data="{ traceFilter: 'all' }">
    {{-- Header --}}
    <div class="border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-5 py-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="relative flex h-3 w-3">
                    @if ($hasHitlPause)
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#FF7E67] opacity-75"></span>
                        <span class="relative inline-flex h-3 w-3 rounded-full border-2 border-[#1C1B1B] bg-[#FF7E67]"></span>
                    @elseif ($hasFailure)
                        <span class="relative inline-flex h-3 w-3 rounded-full border-2 border-[#1C1B1B] bg-[#C93A2B]"></span>
                    @elseif ($logs->isNotEmpty())
                        <span class="relative inline-flex h-3 w-3 rounded-full border-2 border-[#1C1B1B] bg-[#60B2AB]"></span>
                    @else
                        <span class="relative inline-flex h-3 w-3 rounded-full border-2 border-[#1C1B1B] bg-white"></span>
                    @endif
                </span>
                <h3 class="text-sm font-black tracking-tight text-[#1C1B1B]">Live Agent Trace</h3>
            </div>

            @if ($effectiveRunId)
                <span class="rounded-lg border-2 border-[#1C1B1B] bg-[#1C1B1B] px-2 py-0.5 font-mono text-[10px] font-bold text-[#FFD56C]" title="{{ $effectiveRunId }}">
                    #{{ substr($effectiveRunId, 0, 8) }}
                </span>
            @endif
        </div>

        <p class="mt-1 text-xs font-medium text-[#4D4844]">
            Log transparansi langkah penalaran &amp; pemanggilan tool nyata oleh agen AI SONEX.
        </p>

        @if ($recentRuns->count() > 1)
            <div class="mt-3">
                <label class="sr-only" for="trace-run-selector">Pilih sesi trace</label>
                <select
                    id="trace-run-selector"
                    wire:change="selectRun($event.target.value)"
                    class="neo-input-sm block w-full rounded-xl px-2.5 py-1.5 font-mono text-xs font-bold"
                >
                    @foreach ($recentRuns as $run)
                        <option value="{{ $run->run_id }}" @selected($run->run_id === $effectiveRunId)>
                            #{{ substr($run->run_id, 0, 8) }} · {{ $run->steps_count }} langkah · {{ \Illuminate\Support\Carbon::parse($run->last_seen_at)->format('H:i:s') }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    {{-- Timeline Body --}}
    <div class="p-5">
        @if ($logs->isEmpty())
            <div class="rounded-2xl border-2 border-dashed border-[#1C1B1B]/25 bg-[#FFFBF4] px-4 py-6 text-center">
                <p class="text-xs font-black text-[#1C1B1B]">Belum ada jejak eksekusi agen</p>
                <p class="mt-1 text-xs font-medium leading-relaxed text-[#77716C]">
                    Jalankan analisis di Scope Creep Radar untuk melihat alur pemanggilan tool secara kronologis:
                </p>
                <div class="mt-3 flex flex-wrap items-center justify-center gap-1.5 font-mono text-[10px] font-bold text-[#1C1B1B]">
                    <span class="rounded-lg border-2 border-[#1C1B1B] bg-white px-2 py-0.5">get_project_baseline</span>
                    <span>→</span>
                    <span class="rounded-lg border-2 border-[#1C1B1B] bg-white px-2 py-0.5">calculate_addon_price</span>
                    <span>→</span>
                    <span class="rounded-lg border-2 border-[#1C1B1B] bg-[#FFD56C] px-2 py-0.5">create_approval_task</span>
                </div>
            </div>
        @else
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] px-3 py-2 text-xs">
                <span class="font-extrabold text-[#1C1B1B]">{{ $logs->count() }} langkah tercatat</span>
                <span class="rounded-md border border-[#1C1B1B]/20 bg-white px-1.5 py-0.5 font-mono text-[11px] font-bold text-[#1C1B1B] tabular-nums">
                    {{ $totalDurationMs > 0 ? $totalDurationMs.' ms' : '< 1 ms' }}
                </span>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="traceFilter = 'all'"
                        :class="traceFilter === 'all' ? 'text-[#1C1B1B] font-black underline decoration-2 decoration-[#FFD56C] underline-offset-2' : 'font-bold text-[#77716C]'"
                        class="text-[11px] hover:text-[#1C1B1B]"
                    >
                        Semua
                    </button>
                    @foreach (['running' => 'Berlangsung', 'completed' => 'Selesai', 'waiting_hitl' => 'HITL', 'failed' => 'Gagal'] as $statusValue => $statusLabel)
                        @if ($logs->contains('status', $statusValue))
                            <button
                                type="button"
                                @click="traceFilter = '{{ $statusValue }}'"
                                :class="traceFilter === '{{ $statusValue }}' ? 'text-[#1C1B1B] font-black underline decoration-2 decoration-[#FFD56C] underline-offset-2' : 'font-bold text-[#77716C]'"
                                class="text-[11px] hover:text-[#1C1B1B]"
                            >
                                {{ $statusLabel }}
                            </button>
                        @endif
                    @endforeach
                    <span class="text-[#1C1B1B]/25">|</span>
                    <button
                        type="button"
                        @click="$dispatch('trace-set-open', { open: true })"
                        class="text-[11px] font-bold text-[#4D4844] hover:text-[#1C1B1B]"
                    >
                        Buka semua
                    </button>
                    <button
                        type="button"
                        @click="$dispatch('trace-set-open', { open: false })"
                        class="text-[11px] font-bold text-[#4D4844] hover:text-[#1C1B1B]"
                    >
                        Tutup semua
                    </button>
                </div>
            </div>

            <ol class="relative space-y-4 before:absolute before:top-3 before:bottom-3 before:left-3 before:w-0.5 before:bg-[#1C1B1B]/20">
                @foreach ($logs as $log)
                    <li wire:key="trace-log-{{ $log->id }}" data-status="{{ $log->status }}" class="relative pl-9" x-data="{ open: false }" x-show="traceFilter === 'all' || traceFilter === '{{ $log->status }}'" x-on:trace-set-open.window="open = $event.detail.open">
                        {{-- Status Marker --}}
                        @if ($log->status === 'waiting_hitl')
                            <span class="absolute top-0.5 left-0 flex h-6.5 w-6.5 items-center justify-center rounded-full border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B]">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </span>
                        @elseif ($log->status === 'failed')
                            <span class="absolute top-0.5 left-0 flex h-6.5 w-6.5 items-center justify-center rounded-full border-2 border-[#1C1B1B] bg-[#FF7E67] text-[#1C1B1B]">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </span>
                        @elseif ($log->status === 'running')
                            <span class="absolute top-0.5 left-0 flex h-6.5 w-6.5 items-center justify-center rounded-full border-2 border-[#1C1B1B] bg-[#E5F4F2] text-[#1C1B1B]">
                                <span class="h-2 w-2 animate-pulse rounded-full bg-[#1C1B1B]"></span>
                            </span>
                        @else
                            <span class="absolute top-0.5 left-0 flex h-6.5 w-6.5 items-center justify-center rounded-full border-2 border-[#1C1B1B] bg-[#60B2AB] text-[#1C1B1B]">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                        @endif

                        <div class="min-w-0 rounded-2xl border-2 border-[#1C1B1B] p-3 {{ $log->status === 'waiting_hitl' ? 'bg-[#FFF5D6]' : ($log->status === 'failed' ? 'bg-[#FFE8E3]' : 'bg-white') }}">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-extrabold leading-snug text-[#1C1B1B]">
                                    <span class="mr-1 font-mono text-[11px] font-bold text-[#77716C]">{{ str_pad((string) $log->step_order, 2, '0', STR_PAD_LEFT) }}</span>
                                    {{ $log->step_name }}
                                </p>
                                @if ($log->duration_ms !== null)
                                    <span class="shrink-0 font-mono text-[11px] font-bold text-[#77716C] tabular-nums">{{ $log->duration_ms }}ms</span>
                                @endif
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                @if ($log->tool_name)
                                    <span class="inline-flex items-center rounded-md border border-[#1C1B1B] bg-[#1C1B1B] px-2 py-0.5 font-mono text-[10px] font-bold text-[#FFD56C]">
                                        {{ $log->tool_name }}()
                                    </span>
                                @endif

                                @if ($log->status === 'waiting_hitl')
                                    <span class="inline-flex items-center rounded-md border border-[#1C1B1B] bg-white px-2 py-0.5 text-[10px] font-black text-[#1C1B1B]">
                                        HITL Stop · Menunggu Persetujuan
                                    </span>
                                @elseif ($log->status === 'failed')
                                    <span class="inline-flex items-center rounded-md border border-[#1C1B1B] bg-[#FF7E67] px-2 py-0.5 text-[10px] font-black text-[#1C1B1B]">
                                        Gagal
                                    </span>
                                @endif

                                @if (! empty($log->detail))
                                    <div class="ml-auto flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="navigator.clipboard && navigator.clipboard.writeText($refs.jsonPayload?.textContent || '')"
                                            class="text-[11px] font-bold text-[#4D4844] hover:text-[#1C1B1B]"
                                        >
                                            Salin JSON
                                        </button>
                                        <button
                                            type="button"
                                            @click="open = !open"
                                            class="text-[11px] font-extrabold text-[#1C1B1B] underline decoration-2 decoration-[#FFD56C] underline-offset-2"
                                        >
                                            <span x-text="open ? 'Sembunyikan detail' : 'Detail payload'"></span>
                                        </button>
                                    </div>
                                @endif
                            </div>

                            @if (! empty($log->detail))
                                <div
                                    x-show="open"
                                    x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="opacity-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 -translate-y-1"
                                    style="display: none;"
                                    class="mt-2.5 max-w-full overflow-x-auto rounded-xl border-2 border-[#1C1B1B] bg-[#1C1B1B] p-2.5"
                                >
                                    <pre x-ref="jsonPayload" class="whitespace-pre-wrap break-words font-mono text-[11px] leading-relaxed text-[#FFFBF4]">{{ json_encode($log->detail, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>

            @if ($hasHitlPause)
                <div class="neo-card-sm mt-4 rounded-2xl bg-[#FFF5D6] p-3.5 text-xs leading-relaxed text-[#1C1B1B]">
                    <p class="font-black">Guardrail HITL Aktif</p>
                    <p class="mt-0.5 font-medium text-[#4D4844]">
                        Agen berhenti otomatis setelah mengunci rencana di Approval Center. Pembuatan PDF invoice dan pengiriman email hanya berjalan setelah Anda menekan <strong>Approve &amp; Execute</strong>.
                    </p>
                </div>
            @endif
        @endif
    </div>
</div>
