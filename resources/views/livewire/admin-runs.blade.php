<div class="mx-auto max-w-5xl px-4 py-10">
    <header class="mb-8 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold">任务与反馈</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">排查失败任务，查看用户反馈。</p>
        </div>
        <a href="/admin" class="rounded-xl border border-slate-300 bg-white/70 px-4 py-2 text-sm font-medium transition hover:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">← 返回概览</a>
    </header>

    {{-- Failed tasks --}}
    <section class="mb-8">
        <h2 class="mb-3 font-medium">失败任务</h2>
        @if ($this->failedRuns->isEmpty())
            <div class="luxury-glass rounded-2xl p-6 text-center text-sm text-slate-400">暂无失败任务 🎉</div>
        @else
            <div class="space-y-3">
                @foreach ($this->failedRuns as $run)
                    <div class="luxury-glass rounded-2xl p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-medium">
                                #{{ $run->id }}
                                @if ($run->trip)· 行程 #{{ $run->trip_id }}：{{ $run->trip->title }}@endif
                            </p>
                            <span class="rounded-full bg-rose-500/15 px-2 py-0.5 text-xs text-rose-600 dark:text-rose-300">failed</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            provider: {{ $run->provider ?? '—' }}
                            · latency: {{ $run->latency_ms ?? '—' }} ms
                            · {{ $run->created_at->format('n/j H:i') }}
                        </p>
                        @if ($run->error_message)
                            <pre class="mt-2 overflow-x-auto rounded-lg bg-slate-900/80 p-3 text-xs text-rose-200">{{ $run->error_message }}</pre>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Feedback --}}
    <section>
        <h2 class="mb-3 font-medium">用户反馈</h2>
        @if ($this->feedbacks->isEmpty())
            <div class="luxury-glass rounded-2xl p-6 text-center text-sm text-slate-400">暂无反馈。</div>
        @else
            <div class="space-y-3">
                @foreach ($this->feedbacks as $fb)
                    <div class="luxury-glass rounded-2xl p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-medium">
                                @if ($fb->trip)行程 #{{ $fb->trip_id }}：{{ $fb->trip->title }}@else 行程 #{{ $fb->trip_id }}@endif
                            </p>
                            <span class="text-sm text-amber-500">{{ str_repeat('★', $fb->score) }}{{ str_repeat('☆', 5 - $fb->score) }}</span>
                        </div>
                        @if ($fb->comment)
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $fb->comment }}</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-400">{{ $fb->created_at->format('n/j H:i') }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
