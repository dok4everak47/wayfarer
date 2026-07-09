<div>
    {{-- Full-screen loading overlay (shown only while the sync generation runs) --}}
    <div wire:loading wire:target="submit"
         class="fixed inset-0 z-50 overflow-hidden bg-gradient-to-br from-cyan-50/90 to-teal-50/90 backdrop-blur-sm dark:from-slate-900/90 dark:to-slate-800/90">
        <div x-data="{ step: 0, steps: ['🌊 正在拉取真实地点数据…', '🗺 规划每日路线与交通…', '💰 计算预算与实时汇率…', '✨ 生成你的专属行程…'], t: null }"
             x-init="t = setInterval(() => step = (step + 1) % steps.length, 1300)"
             class="luxury-glass absolute left-1/2 top-1/2 w-[min(90vw,28rem)] -translate-x-1/2 -translate-y-1/2 rounded-3xl px-8 py-9 text-center">
            {{-- spinning sun --}}
            <div class="relative mx-auto mb-6 h-20 w-20">
                <div class="absolute inset-0 animate-spin rounded-full border-4 border-cyan-200 border-t-cyan-500 dark:border-cyan-800 dark:border-t-cyan-400"></div>
                <div class="absolute inset-0 grid place-items-center text-4xl">☀️</div>
            </div>
            <h2 class="text-xl font-semibold tracking-tight text-slate-800 dark:text-slate-100">正在为你规划行程</h2>
            <p class="mt-2 min-h-[1.25rem] text-sm text-slate-500 dark:text-slate-400" x-text="steps[step]"></p>
            {{-- sliding progress bar --}}
            <div class="mt-6 h-1.5 w-full overflow-hidden rounded-full bg-cyan-100 dark:bg-slate-700">
                <div class="h-full w-1/3 animate-[loading-bar_1.4s_ease-in-out_infinite] rounded-full bg-gradient-to-r from-cyan-400 via-teal-400 to-emerald-400"></div>
            </div>
            <p class="mt-4 text-xs text-slate-400 dark:text-slate-500">约需 30–60 秒，请稍候，海风正在吹过你的行程 🏖️</p>
        </div>
    </div>

    {{-- Guest trial banner --}}
    @guest
        <div class="mb-6 flex flex-col gap-3 rounded-2xl border border-cyan-300/60 bg-cyan-50/80 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-cyan-800/60 dark:bg-cyan-950/40">
            <p class="text-sm text-cyan-700 dark:text-cyan-300">
                <span class="font-semibold">🌊 未登录试用中</span> —— 你可自由生成行程，但导出为日历 / 文本需登录后使用。
            </p>
            <div class="flex shrink-0 gap-2">
                <a href="{{ route('login') }}" class="rounded-xl border border-cyan-400 px-4 py-2 text-sm font-medium text-cyan-600 transition hover:bg-cyan-100 dark:text-cyan-300 dark:hover:bg-cyan-900/50">登录</a>
                <a href="{{ route('register') }}" class="rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 px-4 py-2 text-sm font-semibold text-white shadow transition hover:shadow-cyan-400/30 hover:brightness-110">免费注册</a>
            </div>
        </div>
    @endguest

    {{-- Hero + input --}}
    <section class="mb-8">
        <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">
            告诉我你想去哪里。
        </h1>
        <p class="mt-2 max-w-2xl text-slate-500 dark:text-slate-400">
            用一句话描述你的旅行，或用结构化字段细化需求。Wayfarer 会拉取
            <span class="text-slate-700 dark:text-slate-200">真实</span>的地点、路线与汇率，
            然后交付一份可加入日历的行程。
        </p>

        <div class="luxury-glass mt-6 rounded-2xl p-5">
            <label class="mb-2 block text-sm font-medium text-slate-600 dark:text-slate-300">
                自然语言描述
            </label>
            <textarea wire:model="prompt" rows="3"
                placeholder="例如：11月去京都4天，以美食为主，预算约¥1500，两人，节奏轻松，不吃海鲜。"
                class="w-full resize-none rounded-xl border border-slate-200 bg-white/70 p-3 text-sm outline-none transition
                       focus:border-indigo-400 focus:ring-2 focus:ring-indigo-300/40
                       dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100"></textarea>

            <details class="mt-4 group" {{ $destination || $startDate || $endDate || $budget || $dietary || $origin || !empty($preferences) ? 'open' : '' }}>
                <summary class="cursor-pointer text-sm font-medium text-indigo-600 dark:text-indigo-300">
                    + 结构化字段（可选）
                </summary>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">出发地</label>
                        <input wire:model="origin" type="text" placeholder="上海"
                            class="w-full rounded-lg border border-slate-200 bg-white/70 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">目的地</label>
                        <input wire:model="destination" type="text" placeholder="成都"
                            class="w-full rounded-lg border border-slate-200 bg-white/70 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">出发日期</label>
                        <input wire:model="startDate" type="date"
                            class="w-full rounded-lg border border-slate-200 bg-white/70 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">返回日期</label>
                        <input wire:model="endDate" type="date"
                            class="w-full rounded-lg border border-slate-200 bg-white/70 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">预算</label>
                        <input wire:model="budget" type="number" min="0" step="50" placeholder="8000"
                            class="w-full rounded-lg border border-slate-200 bg-white/70 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">出行人数</label>
                        <input wire:model="travelers" type="number" min="1" max="20"
                            class="w-full rounded-lg border border-slate-200 bg-white/70 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">节奏</label>
                        <select wire:model="pace"
                            class="w-full rounded-lg border border-slate-200 bg-white/70 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                            <option value="relaxed">轻松</option>
                            <option value="balanced">适中</option>
                            <option value="packed">紧凑</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="mb-1 block text-xs text-slate-500">饮食偏好</label>
                        <input wire:model="dietary" type="text" placeholder="不吃海鲜；素食为主"
                            class="w-full rounded-lg border border-slate-200 bg-white/70 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                    </div>

                    {{-- Preference tags (multi-select) --}}
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="mb-1.5 block text-xs text-slate-500">兴趣偏好（可多选）</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($preferenceOptions as $tag)
                                <button type="button" wire:click="togglePreference('{{ $tag }}')"
                                    class="rounded-full border px-3 py-1.5 text-sm transition
                                        {{ in_array($tag, $preferences) ? 'border-indigo-500 bg-indigo-500 text-white shadow' : 'border-slate-200 bg-white/70 text-slate-600 hover:border-indigo-300 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-300' }}">
                                    {{ $tag }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </details>

            @if ($errorMessage)
                <div class="mt-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300">
                    {{ $errorMessage }}
                </div>
            @endif

            <div class="mt-5 flex items-center gap-3">
                <button wire:click="submit" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-fuchsia-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg transition hover:opacity-90 disabled:opacity-60">
                    <span wire:loading.class.remove="hidden" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                    <span>生成行程</span>
                </button>
                <span wire:loading class="text-sm text-slate-400">已提交，后台生成中…</span>
            </div>
        </div>
    </section>

    {{-- Async generation progress --}}
    @if ($runStatus === 'generating')
        <section class="luxury-glass mb-8 rounded-2xl p-6 text-center">
            <div class="mx-auto mb-3 h-8 w-8 animate-spin rounded-full border-2 border-indigo-200 border-t-indigo-500"></div>
            <p class="font-medium text-indigo-600 dark:text-indigo-300">行程生成中…</p>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">正在调用真实 POI / 路线 / 汇率数据，约需 30–60 秒，可稍候自动刷新。</p>
        </section>
        <div wire:poll.2s="pollRun"></div>
    @endif

    {{-- Generated trip (canonical display component, also used by /trips/{id}) --}}
    @if ($tripId)
        <livewire:trip-view :tripId="$tripId" :key="'tv-'.$tripId" />
    @endif
</div>
