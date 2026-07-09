<x-layouts.app>
    <section class="py-16 text-center relative">
        {{-- Decorative sun behind the heading --}}
        <div class="pointer-events-none absolute -top-4 left-1/2 -translate-x-1/2 h-48 w-80 rounded-full bg-gradient-to-b from-amber-300/30 via-orange-200/15 to-transparent blur-2xl"></div>

        <div class="mx-auto max-w-3xl relative">
            <span class="inline-flex items-center gap-2 rounded-full border border-cyan-200 bg-cyan-50/80 px-4 py-1.5 text-sm font-medium text-cyan-700 dark:border-cyan-800 dark:bg-cyan-950/40 dark:text-cyan-300">
                🌊 AI 驱动的旅行规划平台
            </span>
            <h1 class="mt-6 text-4xl font-bold tracking-tight sm:text-5xl">
                用一句话，生成一份
                <span class="bg-gradient-to-r from-cyan-500 via-teal-500 to-emerald-500 bg-clip-text text-transparent">真实可执行</span>
                的旅行行程
            </h1>
            <p class="mt-6 text-lg text-slate-500 dark:text-slate-400">
                Wayfarer 接入真实的 POI、路线与汇率数据，通过 AI Agent 编排，
                为你生成按天拆分、含预算分配、可导出日历的结构化行程——不是一段文字，而是一份计划。
            </p>
            <div class="mt-8 flex items-center justify-center gap-4">
                @auth
                    <a href="/planner"
                       class="rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-cyan-500/25 transition hover:shadow-cyan-400/40 hover:brightness-110">
                        🌴 开始规划
                    </a>
                @else
                    <a href="/register"
                       class="rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-cyan-500/25 transition hover:shadow-cyan-400/40 hover:brightness-110">
                        🌊 免费注册
                    </a>
                    <a href="/login"
                       class="rounded-xl border border-slate-300 bg-white/70 px-6 py-3 text-sm font-semibold text-slate-700 transition hover:border-cyan-400 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-200">
                        登录
                    </a>
                @endauth
            </div>
        </div>
    </section>

    <section class="py-12">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
            <div class="luxury-glass rounded-2xl p-6">
                <div class="grid h-10 w-10 place-items-center rounded-xl bg-cyan-100 text-cyan-600 dark:bg-cyan-950/40 dark:text-cyan-300">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 1"/></svg>
                </div>
                <h3 class="mt-4 font-semibold">真实数据驱动</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    接入 Photon POI 搜索、OpenRouteService 路线规划、实时汇率 API，
                    每个景点、路线、费用都有真实数据支撑。
                </p>
            </div>
            <div class="luxury-glass rounded-2xl p-6">
                <div class="grid h-10 w-10 place-items-center rounded-xl bg-orange-100 text-orange-600 dark:bg-orange-950/40 dark:text-orange-300">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                </div>
                <h3 class="mt-4 font-semibold">Agent 编排生成</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    AI Agent 自主调用工具：搜索景点 → 规划路线 → 计算汇率 → 提交行程，
                    多轮推理产出结构化的按天行程，而非一段自由文本。
                </p>
            </div>
            <div class="luxury-glass rounded-2xl p-6">
                <div class="grid h-10 w-10 place-items-center rounded-xl bg-teal-100 text-teal-600 dark:bg-teal-950/40 dark:text-teal-300">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <h3 class="mt-4 font-semibold">一键导出日历</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    生成后一键导出 .ics 日历文件（macOS 直接加入系统日历），
                    或导出纯文本行程，随时带走你的计划。
                </p>
            </div>
        </div>
    </section>

    @php
        $demoTriips = App\Models\Trip::with('days.items')->latest()->limit(3)->get();
    @endphp

    @if ($demoTriips->isNotEmpty())
    <section class="py-12">
        <h2 class="text-2xl font-semibold tracking-tight">Demo 行程</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">看看其他用户生成的旅行计划。</p>
        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ($demoTriips as $trip)
                <a href="/trips/{{ $trip->id }}" class="luxury-glass rounded-2xl p-5 transition hover:ring-2 hover:ring-cyan-300/60">
                    <h3 class="font-semibold text-slate-800 dark:text-slate-100">{{ $trip->title }}</h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {{ $trip->destination }} · {{ $trip->days->count() }} 天 · ¥{{ number_format((float) $trip->budget_total) }}
                    </p>
                    <div class="mt-3 flex flex-wrap gap-1">
                        @foreach (($trip->constraints['preferences'] ?? []) as $pref)
                            <span class="rounded-full bg-cyan-50 px-2 py-0.5 text-xs text-cyan-700 dark:bg-cyan-950/40 dark:text-cyan-300">{{ $pref }}</span>
                        @endforeach
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    <section class="py-16 text-center">
        <div class="luxury-glass mx-auto max-w-2xl rounded-2xl p-8">
            <h2 class="text-2xl font-semibold tracking-tight">准备好出发了吗？</h2>
            <p class="mt-2 text-slate-500 dark:text-slate-400">输入你的目的地和偏好，30 秒内生成完整行程。</p>
            <a href="/planner" class="mt-6 inline-flex rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-cyan-500/25 transition hover:shadow-cyan-400/40 hover:brightness-110">
                🌴 开始规划行程
            </a>
        </div>
    </section>
</x-layouts.app>
