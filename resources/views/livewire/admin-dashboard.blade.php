<div class="mx-auto max-w-5xl px-4 py-10">
    <header class="mb-8 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold">运营与任务中心</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">任务健康度与平台统计。</p>
        </div>
        <a href="/admin/runs" class="rounded-xl border border-slate-300 bg-white/70 px-4 py-2 text-sm font-medium transition hover:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">任务与反馈 →</a>
    </header>

    @php $s = $this->stats; @endphp

    {{-- KPI cards --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="luxury-glass rounded-2xl p-4">
            <p class="text-xs text-slate-500">规划任务总数</p>
            <p class="mt-1 text-2xl font-semibold">{{ $s['total_runs'] }}</p>
        </div>
        <div class="luxury-glass rounded-2xl p-4">
            <p class="text-xs text-slate-500">成功率</p>
            <p class="mt-1 text-2xl font-semibold text-emerald-500">{{ $s['success_rate'] }}%</p>
        </div>
        <div class="luxury-glass rounded-2xl p-4">
            <p class="text-xs text-slate-500">失败任务</p>
            <p class="mt-1 text-2xl font-semibold text-rose-500">{{ $s['failed'] }}</p>
        </div>
        <div class="luxury-glass rounded-2xl p-4">
            <p class="text-xs text-slate-500">平均耗时</p>
            <p class="mt-1 text-2xl font-semibold">{{ $s['avg_latency'] }} ms</p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="luxury-glass rounded-2xl p-4">
            <p class="text-xs text-slate-500">行程总数</p>
            <p class="mt-1 text-2xl font-semibold">{{ $s['total_trips'] }}</p>
        </div>
        <div class="luxury-glass rounded-2xl p-4">
            <p class="text-xs text-slate-500">反馈数</p>
            <p class="mt-1 text-2xl font-semibold">{{ $s['total_feedback'] }}</p>
        </div>
        <div class="luxury-glass rounded-2xl p-4">
            <p class="text-xs text-slate-500">平均评分</p>
            <p class="mt-1 text-2xl font-semibold">{{ $s['avg_score'] ?? '—' }}</p>
        </div>
        <div class="luxury-glass rounded-2xl p-4">
            <p class="text-xs text-slate-500">进行中</p>
            <p class="mt-1 text-2xl font-semibold text-amber-500">{{ $s['generating'] }}</p>
        </div>
    </div>

    {{-- Popular destinations --}}
    <div class="luxury-glass mt-6 rounded-2xl p-5">
        <h2 class="mb-3 font-medium">热门目的地</h2>
        @if ($s['destinations']->isEmpty())
            <p class="text-sm text-slate-400">暂无数据。</p>
        @else
            <div class="space-y-2">
                @foreach ($s['destinations'] as $d)
                    <div class="flex items-center justify-between text-sm">
                        <span>{{ $d->destination }}</span>
                        <span class="text-slate-500">{{ $d->cnt }} 次</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
