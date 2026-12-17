<div class="min-w-0 rounded-2xl border border-zinc-200/80 bg-white shadow-2xs" x-data="{ traceFilter: 'all' }">
    {{-- Header --}}
    <div class="border-b border-zinc-200/80 px-4 py-4 sm:px-5">
        <div class="flex items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                <span class="relative flex h-2.5 w-2.5">
                    @if ($hasHitlPause)
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75"></span>
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                    @elseif ($hasFailure)
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-rose-500"></span>
                    @elseif ($logs->isNotEmpty())
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                    @else
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-zinc-300"></span>
                    @endif
                </span>
                <h3 class="text-sm font-semibold text-zinc-950">Live Agent Trace</h3>
            </div>

            @if ($effectiveRunId)
                <span class="max-w-[45%] truncate rounded-md bg-zinc-100 px-2 py-0.5 font-mono text-[11px] text-zinc-600" title="{{ $effectiveRunId }}">
                    #{{ substr($effectiveRunId, 0, 8) }}
                </span>
            @endif
        </div>

        <p class="mt-1 text-xs text-zinc-500">
            Log transparansi langkah penalaran & pemanggilan tool nyata oleh Gemini API.
        </p>

        @if ($recentRuns->count() > 1)
            <div class="mt-3">
                <label class="sr-only" for="trace-run-selector">Pilih sesi trace</label>
                <select
                    id="trace-run-selector"
                    wire:change="selectRun($event.target.value)"
                    class="block w-full rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 font-mono text-xs text-zinc-700 focus:border-zinc-950 focus:outline-none"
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
    <div class="p-4 sm:p-5">
        @if ($logs->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-200 bg-zinc-50/70 px-4 py-6 text-center">
                <p class="text-xs font-semibold text-zinc-800">Belum ada jejak eksekusi agen</p>
                <p class="mt-1 text-xs leading-relaxed text-zinc-500">
                    Jalankan analisis di Scope Creep Radar untuk melihat alur pemanggilan tool secara kronologis:
                </p>
                <div class="mt-3 flex flex-wrap items-center justify-center gap-1.5 font-mono text-[11px] text-zinc-600">
                    <span class="rounded-md border border-zinc-200 bg-white px-2 py-0.5">get_project_baseline</span>
                    <span>→</span>
                    <span class="rounded-md border border-zinc-200 bg-white px-2 py-0.5">calculate_addon_price</span>
                    <span>→</span>
                    <span class="rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-amber-800">create_approval_task</span>
                </div>
            </div>
        @else
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-zinc-200/80 bg-zinc-50 px-3 py-2 text-xs">
                <span class="font-medium text-zinc-600">{{ $logs->count() }} langkah tercatat</span>
                <span class="font-mono text-zinc-700 tabular-nums">
                    {{ $totalDurationMs > 0 ? $totalDurationMs.' ms' : '< 1 ms' }}
                </span>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="traceFilter = 'all'"
                        :class="traceFilter === 'all' ? 'text-zinc-950 underline underline-offset-2' : ''"
                        class="text-[11px] font-medium text-zinc-500 hover:text-zinc-900"
                    >
                        Semua
                    </button>
                    @foreach (['running' => 'Berlangsung', 'completed' => 'Selesai', 'waiting_hitl' => 'HITL', 'failed' => 'Gagal'] as $statusValue => $statusLabel)
                        @if ($logs->contains('status', $statusValue))
                            <button
                                type="button"
                                @click="traceFilter = '{{ $statusValue }}'"
                                :class="traceFilter === '{{ $statusValue }}' ? 'text-zinc-950 underline underline-offset-2' : ''"
                                class="text-[11px] font-medium text-zinc-500 hover:text-zinc-900"
                            >
                                {{ $statusLabel }}
                            </button>
                        @endif
                    @endforeach
                    <span class="text-zinc-300">|</span>
                    <button
                        type="button"
                        @click="$dispatch('trace-set-open', { open: true })"
                        class="text-[11px] font-medium text-zinc-500 hover:text-zinc-900"
                    >
                        Buka semua
                    </button>
                    <button
                        type="button"
                        @click="$dispatch('trace-set-open', { open: false })"
                        class="text-[11px] font-medium text-zinc-500 hover:text-zinc-900"
                    >
                        Tutup semua
                    </button>
                </div>
            </div>

            <ol class="relative space-y-4 before:absolute before:top-3 before:bottom-3 before:left-3 before:w-px before:bg-zinc-200">
                @foreach ($logs as $log)
                    <li wire:key="trace-log-{{ $log->id }}" data-status="{{ $log->status }}" class="relative pl-9" x-data="{ open: false }" x-show="traceFilter === 'all' || traceFilter === '{{ $log->status }}'" x-on:trace-set-open.window="open = $event.detail.open">
                        {{-- Status Marker --}}
                        @if ($log->status === 'waiting_hitl')
                            <span class="absolute top-0.5 left-0 flex h-6 w-6 items-center justify-center rounded-full bg-amber-100 text-amber-700 ring-4 ring-white">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </span>
                        @elseif ($log->status === 'failed')
                            <span class="absolute top-0.5 left-0 flex h-6 w-6 items-center justify-center rounded-full bg-rose-100 text-rose-700 ring-4 ring-white">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </span>
                        @elseif ($log->status === 'running')
                            <span class="absolute top-0.5 left-0 flex h-6 w-6 items-center justify-center rounded-full bg-sky-100 text-sky-700 ring-4 ring-white">
                                <span class="h-2 w-2 animate-pulse rounded-full bg-sky-600"></span>
                            </span>
                        @else
                            <span class="absolute top-0.5 left-0 flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 ring-4 ring-white">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                        @endif

                        <div class="rounded-xl border {{ $log->status === 'waiting_hitl' ? 'border-amber-200 bg-amber-50/50' : ($log->status === 'failed' ? 'border-rose-200 bg-rose-50/40' : 'border-zinc-200/70 bg-white') }} p-3">
                            <div class="flex items-start justify-between gap-2">
                                <p class="min-w-0 text-xs font-semibold leading-snug break-words text-zinc-900">
                                    <span class="mr-1 font-mono text-[11px] text-zinc-400">{{ str_pad((string) $log->step_order, 2, '0', STR_PAD_LEFT) }}</span>
                                    {{ $log->step_name }}
                                </p>
                                @if ($log->duration_ms !== null)
                                    <span class="shrink-0 font-mono text-[11px] text-zinc-400 tabular-nums">{{ $log->duration_ms }}ms</span>
                                @endif
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                @if ($log->tool_name)
                                    <span class="inline-flex max-w-full items-center rounded-md bg-zinc-900 px-2 py-0.5 font-mono text-[10px] font-medium break-all text-zinc-100">
                                        {{ $log->tool_name }}()
                                    </span>
                                @endif

                                @if ($log->status === 'waiting_hitl')
                                    <span class="inline-flex items-center rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                                        HITL Stop · Menunggu Persetujuan
                                    </span>
                                @elseif ($log->status === 'failed')
                                    <span class="inline-flex items-center rounded-md bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-800">
                                        Gagal
                                    </span>
                                @endif

                                @if (! empty($log->detail))
                                    <div class="ml-auto flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            @click="navigator.clipboard && navigator.clipboard.writeText($refs.jsonPayload?.textContent || '')"
                                            class="text-[11px] font-medium text-zinc-500 hover:text-zinc-900"
                                        >
                                            Salin JSON
                                        </button>
                                        <button
                                            type="button"
                                            @click="open = !open"
                                            class="text-[11px] font-medium text-zinc-500 hover:text-zinc-900"
                                        >
                                            <span x-text="open ? 'Sembunyikan detail' : 'Detail payload'"></span>
                                        </button>
                                    </div>
                                @endif
                            </div>

                            @if (! empty($log->detail))
                                <div x-show="open" style="display: none;" class="mt-2.5 overflow-x-auto rounded-lg bg-zinc-950 p-2.5">
                                    <pre x-ref="jsonPayload" class="font-mono text-[11px] leading-relaxed text-zinc-200">{{ json_encode($log->detail, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>

            @if ($hasHitlPause)
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-900">
                    <p class="font-semibold">Guardrail HITL Aktif</p>
                    <p class="mt-0.5">
                        Agen berhenti otomatis setelah mengunci rencana di Approval Center. Pembuatan PDF invoice dan pengiriman email hanya berjalan setelah Anda menekan <strong>Approve & Execute</strong>.
                    </p>
                </div>
            @endif
        @endif
    </div>
</div>
