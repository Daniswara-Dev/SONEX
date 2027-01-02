{{-- Smart Delayed Route Skeleton Overlay (tampil otomatis hanya saat perpindahan halaman >220ms / koneksi lambat) --}}
<div
    data-route-skeleton
    wire:ignore
    aria-hidden="true"
    style="display: none; opacity: 0;"
    class="pointer-events-none absolute inset-0 z-10 overflow-x-clip px-4 sm:px-6 lg:px-8"
>
    <div class="sticky top-16 py-6 lg:top-[5.25rem] lg:pt-5">
    {{-- 1. SKELETON DASHBOARD (/dashboard) --}}
    <div data-skeleton-variant="dashboard" class="mx-auto hidden max-w-7xl space-y-6 px-2 py-2 sm:px-4 sm:py-3">
        {{-- Hero Greeting + CTA --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-2">
                <div class="sonex-skeleton h-8 w-52 rounded-2xl"></div>
                <div class="sonex-skeleton h-4 w-64 max-w-full rounded-lg"></div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="sonex-skeleton-warm h-10 w-40 rounded-2xl border-2 border-[#1C1B1B]/15"></div>
                <div class="sonex-skeleton-coral h-10 w-36 rounded-2xl border-2 border-[#1C1B1B]/15"></div>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @for ($k = 0; $k < 4; $k++)
                <div class="neo-card rounded-3xl p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1 space-y-2.5">
                            <div class="sonex-skeleton h-3 w-28 rounded-md"></div>
                            <div class="sonex-skeleton h-7 w-32 rounded-xl"></div>
                        </div>
                        <div class="{{ $k === 1 ? 'sonex-skeleton-teal' : 'sonex-skeleton-warm' }} h-10 w-10 shrink-0 rounded-2xl border-2 border-[#1C1B1B]/15"></div>
                    </div>
                    <div class="mt-4 space-y-2">
                        @if ($k === 0)
                            <div class="sonex-skeleton h-2 w-full rounded-full"></div>
                        @endif
                        <div class="sonex-skeleton h-3 w-36 rounded-md"></div>
                    </div>
                </div>
            @endfor
        </div>

        {{-- Daftar Proyek Header + Filter Pills --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-1.5">
                <div class="sonex-skeleton h-5 w-36 rounded-lg"></div>
                <div class="sonex-skeleton h-3.5 w-60 max-w-full rounded-md"></div>
            </div>
            <div class="flex flex-wrap gap-2">
                <div class="sonex-skeleton-warm h-9 w-24 rounded-xl border-2 border-[#1C1B1B]/15"></div>
                <div class="sonex-skeleton h-9 w-20 rounded-xl border-2 border-[#1C1B1B]/10"></div>
                <div class="sonex-skeleton h-9 w-28 rounded-xl border-2 border-[#1C1B1B]/10"></div>
                <div class="sonex-skeleton h-9 w-28 rounded-xl border-2 border-[#1C1B1B]/10"></div>
            </div>
        </div>

        {{-- Project Cards Grid --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @for ($p = 0; $p < 2; $p++)
                <div class="neo-card overflow-hidden rounded-3xl">
                    <div class="flex items-start justify-between gap-3 border-b-2 border-[#1C1B1B]/12 {{ $p === 0 ? 'bg-[#FFE8E3]/55' : 'bg-[#E5F4F2]/55' }} px-5 py-4">
                        <div class="space-y-2">
                            <div class="flex gap-1.5">
                                <div class="sonex-skeleton h-5 w-14 rounded-lg"></div>
                                <div class="{{ $p === 0 ? 'sonex-skeleton-coral' : 'sonex-skeleton-teal' }} h-5 w-28 rounded-lg"></div>
                            </div>
                            <div class="sonex-skeleton h-3.5 w-32 rounded-md"></div>
                        </div>
                        <div class="sonex-skeleton h-12 w-12 shrink-0 rounded-full border-2 border-[#1C1B1B]/15"></div>
                    </div>
                    <div class="space-y-4 p-5">
                        <div class="sonex-skeleton h-5 w-4/5 rounded-lg"></div>
                        <div class="grid grid-cols-2 gap-3 rounded-2xl border-2 border-[#1C1B1B]/10 bg-[#FFFBF4] p-3">
                            <div class="space-y-1.5">
                                <div class="sonex-skeleton h-2.5 w-20 rounded-md"></div>
                                <div class="sonex-skeleton h-4 w-24 rounded-md"></div>
                            </div>
                            <div class="space-y-1.5">
                                <div class="sonex-skeleton h-2.5 w-24 rounded-md"></div>
                                <div class="sonex-skeleton h-4 w-20 rounded-md"></div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-1">
                            <div class="flex gap-2">
                                <div class="sonex-skeleton h-8 w-20 rounded-xl"></div>
                                <div class="sonex-skeleton h-8 w-16 rounded-xl"></div>
                            </div>
                            <div class="sonex-skeleton-warm h-8 w-28 rounded-xl"></div>
                        </div>
                    </div>
                </div>
            @endfor
        </div>

        {{-- Lower Ops Panels --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @for ($o = 0; $o < 2; $o++)
                <div class="neo-card rounded-3xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="sonex-skeleton-warm h-9 w-9 rounded-xl"></div>
                            <div class="space-y-1.5">
                                <div class="sonex-skeleton h-4 w-40 rounded-md"></div>
                                <div class="sonex-skeleton h-3 w-52 max-w-full rounded-md"></div>
                            </div>
                        </div>
                        <div class="sonex-skeleton h-4 w-16 rounded-md"></div>
                    </div>
                </div>
            @endfor
        </div>
    </div>

    {{-- 2. SKELETON PROYEK & BRIEF (/projects) --}}
    <div data-skeleton-variant="projects" class="mx-auto hidden max-w-7xl space-y-6 px-2 py-2 sm:px-4 sm:py-3">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-2">
                <div class="sonex-skeleton-warm h-5 w-32 rounded-lg border-2 border-[#1C1B1B]/15"></div>
                <div class="sonex-skeleton h-8 w-72 max-w-full rounded-xl"></div>
                <div class="sonex-skeleton h-4 w-96 max-w-full rounded-lg"></div>
            </div>
            <div class="sonex-skeleton-coral h-11 w-40 shrink-0 rounded-2xl border-2 border-[#1C1B1B]/15"></div>
        </div>

        {{-- Filter Card --}}
        <div class="neo-card rounded-3xl p-4 sm:p-5">
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                <div class="space-y-2 lg:col-span-2">
                    <div class="sonex-skeleton h-3 w-28 rounded-md"></div>
                    <div class="sonex-skeleton h-11 w-full rounded-xl border-2 border-[#1C1B1B]/10"></div>
                </div>
                <div class="space-y-2">
                    <div class="sonex-skeleton h-3 w-24 rounded-md"></div>
                    <div class="sonex-skeleton h-11 w-full rounded-xl border-2 border-[#1C1B1B]/10"></div>
                </div>
                <div class="space-y-2">
                    <div class="sonex-skeleton h-3 w-24 rounded-md"></div>
                    <div class="flex gap-2">
                        <div class="sonex-skeleton h-11 flex-1 rounded-xl border-2 border-[#1C1B1B]/10"></div>
                        <div class="sonex-skeleton-warm h-11 w-16 rounded-xl"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- List Card --}}
        <div class="neo-card overflow-hidden rounded-3xl">
            <div class="flex items-center justify-between border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-5 py-3.5">
                <div class="sonex-skeleton-warm h-4 w-28 rounded-md"></div>
                <div class="sonex-skeleton h-7 w-20 rounded-lg border-2 border-[#1C1B1B]/15"></div>
            </div>
            <div class="divide-y-2 divide-[#1C1B1B]/10">
                @for ($r = 0; $r < 3; $r++)
                    <div class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="sonex-skeleton h-4 w-56 max-w-full rounded-md"></div>
                                <div class="{{ $r === 0 ? 'sonex-skeleton-teal' : 'sonex-skeleton-coral' }} h-5 w-24 rounded-lg"></div>
                                <div class="sonex-skeleton-warm h-5 w-16 rounded-lg"></div>
                            </div>
                            <div class="sonex-skeleton h-3.5 w-80 max-w-full rounded-md"></div>
                        </div>
                        <div class="flex shrink-0 items-center justify-between gap-3 sm:justify-end">
                            <div class="space-y-1.5 sm:text-right">
                                <div class="sonex-skeleton h-4 w-24 rounded-md sm:ml-auto"></div>
                                <div class="sonex-skeleton h-3 w-20 rounded-md sm:ml-auto"></div>
                            </div>
                            <div class="flex gap-2">
                                <div class="sonex-skeleton h-8 w-16 rounded-xl"></div>
                                <div class="sonex-skeleton-coral h-8 w-14 rounded-xl"></div>
                            </div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- 3. SKELETON CHAT KLIEN (/chat) --}}
    <div data-skeleton-variant="chat" class="mx-auto hidden max-w-[1600px]">
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
            {{-- Left Room List --}}
            <div class="neo-card flex flex-col overflow-hidden rounded-3xl xl:col-span-3 xl:h-[calc(100dvh-7.75rem)] xl:min-h-[500px] xl:max-h-[760px]">
                <div class="space-y-2.5 border-b-2 border-[#1C1B1B] bg-[#FFF5D6] p-3.5">
                    <div class="flex items-center justify-between">
                        <div class="sonex-skeleton-warm h-3.5 w-32 rounded-md"></div>
                        <div class="sonex-skeleton-teal h-5 w-20 rounded-lg"></div>
                    </div>
                    <div class="sonex-skeleton h-9 w-full rounded-xl"></div>
                </div>
                <div class="divide-y-2 divide-[#1C1B1B]/10 p-3 space-y-2">
                    @for ($c = 0; $c < 3; $c++)
                        <div class="space-y-2 rounded-2xl p-2.5 {{ $c === 0 ? 'bg-[#FFF5D6]/60' : '' }}">
                            <div class="sonex-skeleton h-4 w-4/5 rounded-md"></div>
                            <div class="sonex-skeleton h-3 w-1/2 rounded-md"></div>
                            <div class="sonex-skeleton-warm h-4 w-14 rounded-md"></div>
                        </div>
                    @endfor
                </div>
            </div>

            {{-- Center E2EE Chat --}}
            <div class="neo-card flex flex-col overflow-hidden rounded-3xl xl:col-span-6 xl:h-[calc(100dvh-7.75rem)] xl:min-h-[500px] xl:max-h-[760px]">
                <div class="flex items-center justify-between gap-2 border-b-2 border-[#1C1B1B] bg-[#FFFBF4] px-4 py-3">
                    <div class="space-y-1.5">
                        <div class="sonex-skeleton h-4 w-48 rounded-md"></div>
                        <div class="sonex-skeleton h-3 w-56 max-w-full rounded-md"></div>
                    </div>
                    <div class="hidden gap-2 sm:flex">
                        <div class="sonex-skeleton h-8 w-20 rounded-xl"></div>
                        <div class="sonex-skeleton-warm h-8 w-24 rounded-xl"></div>
                    </div>
                </div>
                <div class="flex-1 space-y-4 bg-[#FFFBF4]/70 p-4">
                    <div class="flex justify-start">
                        <div class="sonex-skeleton h-16 w-60 max-w-[80%] rounded-2xl rounded-tl-sm border-2 border-[#1C1B1B]/10"></div>
                    </div>
                    <div class="flex justify-end">
                        <div class="sonex-skeleton-warm h-14 w-52 max-w-[75%] rounded-2xl rounded-tr-sm border-2 border-[#1C1B1B]/10"></div>
                    </div>
                    <div class="flex justify-start">
                        <div class="sonex-skeleton h-20 w-72 max-w-[82%] rounded-2xl rounded-tl-sm border-2 border-[#1C1B1B]/10"></div>
                    </div>
                </div>
                <div class="flex items-center gap-2 border-t-2 border-[#1C1B1B]/12 bg-[#FFFBF4] p-3">
                    <div class="sonex-skeleton h-10 w-10 shrink-0 rounded-xl"></div>
                    <div class="sonex-skeleton h-10 flex-1 rounded-xl"></div>
                    <div class="sonex-skeleton-coral h-10 w-16 shrink-0 rounded-xl"></div>
                </div>
            </div>

            {{-- Right Panel --}}
            <div class="neo-card hidden flex-col overflow-hidden rounded-3xl xl:col-span-3 xl:flex xl:h-[calc(100dvh-7.75rem)] xl:min-h-[500px] xl:max-h-[760px]">
                <div class="grid grid-cols-3 gap-1.5 border-b-2 border-[#1C1B1B] bg-[#FFF5D6] p-2">
                    <div class="sonex-skeleton-warm h-8 rounded-xl"></div>
                    <div class="sonex-skeleton h-8 rounded-xl"></div>
                    <div class="sonex-skeleton h-8 rounded-xl"></div>
                </div>
                <div class="flex-1 space-y-3 p-4">
                    <div class="sonex-skeleton-teal h-10 w-full rounded-xl"></div>
                    <div class="sonex-skeleton h-28 w-full rounded-2xl"></div>
                    <div class="sonex-skeleton-warm h-20 w-full rounded-2xl"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. SKELETON ASISTEN AI (/assistant) --}}
    <div data-skeleton-variant="assistant" class="mx-auto hidden max-w-6xl">
        <div class="neo-card flex h-[calc(100dvh-8.25rem)] min-h-[460px] overflow-hidden rounded-3xl lg:min-h-[500px]">
            <div class="hidden w-[252px] shrink-0 flex-col border-r-2 border-[#1C1B1B] bg-[#FFFBF4] p-3 lg:flex">
                <div class="sonex-skeleton-warm h-10 w-full rounded-xl border-2 border-[#1C1B1B]/15"></div>
                <div class="mt-4 space-y-2">
                    <div class="sonex-skeleton h-3 w-16 rounded-md"></div>
                    <div class="sonex-skeleton h-9 w-full rounded-xl"></div>
                    <div class="sonex-skeleton h-9 w-full rounded-xl"></div>
                    <div class="sonex-skeleton h-9 w-4/5 rounded-xl"></div>
                </div>
            </div>
            <div class="flex min-w-0 flex-1 flex-col bg-white">
                <div class="flex items-center justify-between border-b-2 border-[#1C1B1B] bg-[#FFF5D6]/60 px-5 py-3">
                    <div class="space-y-1.5">
                        <div class="sonex-skeleton h-4 w-40 rounded-md"></div>
                        <div class="sonex-skeleton h-3 w-64 max-w-full rounded-md"></div>
                    </div>
                    <div class="sonex-skeleton h-8 w-44 rounded-xl"></div>
                </div>
                <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col justify-center space-y-4 p-5">
                    <div class="flex justify-end">
                        <div class="sonex-skeleton-warm h-12 w-64 max-w-[80%] rounded-2xl rounded-tr-sm"></div>
                    </div>
                    <div class="flex justify-start">
                        <div class="sonex-skeleton h-28 w-96 max-w-[88%] rounded-2xl rounded-tl-sm border-2 border-[#1C1B1B]/10"></div>
                    </div>
                </div>
                <div class="mx-auto flex w-full max-w-3xl items-center gap-2 border-t-2 border-[#1C1B1B]/10 p-4">
                    <div class="sonex-skeleton h-10 w-10 shrink-0 rounded-xl"></div>
                    <div class="sonex-skeleton h-10 flex-1 rounded-xl"></div>
                    <div class="sonex-skeleton-coral h-10 w-20 shrink-0 rounded-xl"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. SKELETON APPROVAL CENTER (/approvals) --}}
    <div data-skeleton-variant="approvals" class="mx-auto hidden max-w-6xl space-y-6">
        <div class="space-y-2">
            <div class="sonex-skeleton-warm h-5 w-36 rounded-lg"></div>
            <div class="sonex-skeleton h-8 w-64 max-w-full rounded-xl"></div>
            <div class="sonex-skeleton h-4 w-96 max-w-full rounded-lg"></div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            @for ($a = 0; $a < 3; $a++)
                <div class="neo-card rounded-3xl p-5 space-y-2">
                    <div class="sonex-skeleton h-3 w-28 rounded-md"></div>
                    <div class="sonex-skeleton-warm h-8 w-14 rounded-xl"></div>
                    <div class="sonex-skeleton h-3 w-40 rounded-md"></div>
                </div>
            @endfor
        </div>

        <div class="flex gap-2">
            <div class="sonex-skeleton-warm h-10 w-44 rounded-xl"></div>
            <div class="sonex-skeleton h-10 w-36 rounded-xl"></div>
        </div>

        @for ($c = 0; $c < 2; $c++)
            <div class="neo-card rounded-3xl p-5 sm:p-6">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 flex-1 space-y-3">
                        <div class="flex gap-2">
                            <div class="sonex-skeleton-warm h-5 w-32 rounded-lg"></div>
                            <div class="sonex-skeleton h-5 w-24 rounded-lg"></div>
                        </div>
                        <div class="sonex-skeleton h-5 w-64 max-w-full rounded-lg"></div>
                        <div class="sonex-skeleton h-16 w-full rounded-2xl border-2 border-[#1C1B1B]/10"></div>
                    </div>
                    <div class="flex shrink-0 flex-col gap-2.5 lg:w-52">
                        <div class="sonex-skeleton-coral h-11 w-full rounded-2xl"></div>
                        <div class="sonex-skeleton mx-auto h-3 w-40 rounded-md"></div>
                    </div>
                </div>
            </div>
        @endfor
    </div>

    {{-- 6. SKELETON GENERIC (/settings/rate-card, /projects/intake, /projects/{id}, /projects/{id}/radar) --}}
    <div data-skeleton-variant="generic" class="mx-auto hidden max-w-6xl space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-2">
                <div class="sonex-skeleton-warm h-5 w-36 rounded-lg"></div>
                <div class="sonex-skeleton h-8 w-72 max-w-full rounded-xl"></div>
                <div class="sonex-skeleton h-4 w-96 max-w-full rounded-lg"></div>
            </div>
            <div class="sonex-skeleton h-10 w-36 shrink-0 rounded-2xl"></div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="neo-card space-y-4 rounded-3xl p-5 sm:p-6 lg:col-span-2">
                <div class="sonex-skeleton h-5 w-44 rounded-lg"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sonex-skeleton h-11 w-full rounded-xl sm:col-span-2"></div>
                    <div class="sonex-skeleton h-11 w-full rounded-xl"></div>
                    <div class="sonex-skeleton h-11 w-full rounded-xl"></div>
                    <div class="sonex-skeleton h-11 w-full rounded-xl"></div>
                    <div class="sonex-skeleton h-11 w-full rounded-xl"></div>
                </div>
                <div class="sonex-skeleton h-24 w-full rounded-2xl"></div>
            </div>
            <div class="space-y-4">
                <div class="neo-card space-y-3 rounded-3xl p-5">
                    <div class="sonex-skeleton-teal h-5 w-36 rounded-lg"></div>
                    <div class="sonex-skeleton h-10 w-full rounded-xl"></div>
                    <div class="sonex-skeleton-warm h-10 w-full rounded-xl"></div>
                </div>
                <div class="neo-card space-y-3 rounded-3xl p-5">
                    <div class="sonex-skeleton h-5 w-32 rounded-lg"></div>
                    <div class="sonex-skeleton h-16 w-full rounded-2xl"></div>
                </div>
            </div>
        </div>
    </div>
    </div>
</div>
