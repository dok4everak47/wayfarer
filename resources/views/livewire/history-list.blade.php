<div class="mx-auto max-w-4xl px-4 py-10">
    <header class="mb-8 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold">我的行程库</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">查看历史计划，随时重新打开或按原条件再次生成。</p>
        </div>
        <a href="/planner" class="rounded-xl border border-slate-300 bg-white/70 px-4 py-2 text-sm font-medium transition hover:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">+ 新建规划</a>
    </header>

    @if ($errorMessage)
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($this->trips->isEmpty())
        <div class="luxury-glass rounded-2xl p-8 text-center text-slate-500 dark:text-slate-400">
            还没有任何行程。去<a href="/planner" class="text-indigo-600 underline dark:text-indigo-300">规划页</a>生成第一份吧。
        </div>
    @else
        <div class="space-y-3">
            @foreach ($this->trips as $t)
                <div class="luxury-glass flex flex-wrap items-center justify-between gap-3 rounded-2xl p-4">
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ $t->title }}</p>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            @if ($t->destination){{ $t->destination }} · @endif
                            {{ $t->days->count() }} 天
                            @if ($t->start_date && $t->end_date)
                                · {{ $t->start_date->format('Y-m-d') }} ~ {{ $t->end_date->format('Y-m-d') }}
                            @endif
                            @if ($t->budget_total)
                                · {{ $t->currency }} {{ number_format($t->budget_total, 0) }}
                            @endif
                            · {{ $t->created_at->format('n/j H:i') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="/trips/{{ $t->id }}"
                           class="rounded-lg border border-slate-300 bg-white/70 px-3 py-1.5 text-sm transition hover:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">查看</a>
                        <button wire:click="regenerate({{ $t->id }})" wire:loading.attr="disabled"
                                class="rounded-lg bg-gradient-to-br from-indigo-500 to-fuchsia-500 px-3 py-1.5 text-sm font-medium text-white transition hover:opacity-90 disabled:opacity-60">
                            <span wire:loading.remove>重新生成</span>
                            <span wire:loading>生成中…</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
