<div x-data="{ isMac: false, showIcsConfirm: false }"
     x-init="isMac = /Mac/i.test(navigator.platform) || /Mac/i.test(navigator.userAgent)">
    @if ($trip)
        @php
            $weekdays = ['日', '一', '二', '三', '四', '五', '六'];
            $tripCur = $trip->currency ?? 'CNY';
            $tripSym = $tripCur === 'USD' ? '$' : ($tripCur === 'EUR' ? '€' : '¥');

            $spent = $trip->days->sum(fn ($d) => $d->items->sum(fn ($i) => isset($i->meta['price']) ? (float) $i->meta['price'] : 0));
            $daySpent = [];
            foreach ($trip->days as $d) {
                $daySpent[$d->id] = $d->items->sum(fn ($i) => isset($i->meta['price']) ? (float) $i->meta['price'] : 0);
            }
            $hasBudget = $trip->budget_total !== null && $trip->budget_total > 0;
            $pct = $hasBudget ? min(100, (int) round($spent / $trip->budget_total * 100)) : 0;
            $over = $hasBudget && $spent > $trip->budget_total;
            $barColor = $over ? 'bg-rose-500' : ($pct > 80 ? 'bg-amber-500' : 'bg-emerald-500');

            $typeStyle = [
                'poi'      => ['bar' => 'bg-indigo-500', 'chip' => 'bg-indigo-500/15 text-indigo-600 dark:text-indigo-300'],
                'meal'     => ['bar' => 'bg-amber-500', 'chip' => 'bg-amber-500/15 text-amber-600 dark:text-amber-300'],
                'transit'  => ['bar' => 'bg-teal-500', 'chip' => 'bg-teal-500/15 text-teal-600 dark:text-teal-300'],
                'hotel'    => ['bar' => 'bg-purple-500', 'chip' => 'bg-purple-500/15 text-purple-600 dark:text-purple-300'],
                'lodging'  => ['bar' => 'bg-purple-500', 'chip' => 'bg-purple-500/15 text-purple-600 dark:text-purple-300'],
                'buffer'   => ['bar' => 'bg-slate-400', 'chip' => 'bg-slate-400/15 text-slate-500 dark:text-slate-300'],
                'flight'   => ['bar' => 'bg-sky-500', 'chip' => 'bg-sky-500/15 text-sky-600 dark:text-sky-300'],
                'activity' => ['bar' => 'bg-rose-500', 'chip' => 'bg-rose-500/15 text-rose-600 dark:text-rose-300'],
            ];
        @endphp

        <section wire:key="trip-{{ $trip->id }}" class="mt-2" id="trip-detail">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-2xl font-semibold">{{ $trip->title }}</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ $trip->days->count() }} 天
                        · 状态：<span class="font-medium">{{ $typeLabel['status'][$trip->status] ?? $trip->status }}</span>
                        @if ($trip->budget_total)
                            · 总预算 {{ number_format($trip->budget_total, 0) }} {{ $trip->currency }}
                        @endif
                    </p>

                    @if ($hasBudget)
                        <div class="mt-2 max-w-xs">
                            <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                                <span>已用预算 {{ $tripSym }}{{ number_format($spent, 0) }} / {{ $tripSym }}{{ number_format($trip->budget_total, 0) }}</span>
                                <span class="{{ $over ? 'font-medium text-rose-500' : '' }}">{{ $pct }}%{{ $over ? ' · 超支' : '' }}</span>
                            </div>
                            <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-200/70 dark:bg-slate-700/60">
                                <div class="h-full rounded-full {{ $barColor }} transition-all duration-500"
                                     style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center no-print">
                    <button wire:click="regenerate({{ $trip->id }})" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white/70 px-4 py-2 text-sm font-medium transition hover:border-indigo-400 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900/60">
                        <span wire:loading class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-slate-400/40 border-t-slate-600"></span>
                        <span wire:loading.remove>↻ 重新生成</span>
                        <span wire:loading>生成中…</span>
                    </button>
                    @auth
                        <button type="button"
                            @click="if (isMac) { showIcsConfirm = true } else { window.location.href = '{{ route('itinerary.export', $trip) }}' }"
                            class="rounded-xl border border-slate-300 bg-white/70 px-4 py-2 text-sm font-medium transition hover:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                            ⬇ 日历（.ics）
                        </button>
                        <a href="{{ route('itinerary.export.text', $trip) }}"
                           class="rounded-xl border border-slate-300 bg-white/70 px-4 py-2 text-sm font-medium transition hover:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                            📄 文本（.txt）
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center gap-2 rounded-xl border border-indigo-300 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-600 transition hover:border-indigo-400 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-300">
                            🔒 登录后导出
                        </a>
                    @endauth
                </div>
            </div>

            @if ($runStatus === 'generating')
                <div class="mt-4 rounded-xl border border-indigo-300 bg-indigo-50 px-4 py-3 text-sm text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-300">
                    正在重新生成行程…（可在后台运行，稍候刷新）
                </div>
                <div wire:poll.2s="pollRun"></div>
            @endif

            @if ($errorMessage)
                <div class="mt-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300">
                    {{ $errorMessage }}
                </div>
            @endif

            <div class="mt-6 space-y-8">
                @foreach ($trip->days as $day)
                    <div class="relative">
                        <span class="pointer-events-none absolute left-[17px] top-9 bottom-0 w-px bg-gradient-to-b from-slate-300/70 via-slate-300/50 to-transparent dark:from-slate-600/70 dark:via-slate-600/40"></span>

                        <div class="relative mb-3 flex flex-wrap items-center gap-3">
                            <span class="grid h-9 w-9 place-items-center rounded-full bg-indigo-500/10 text-sm font-semibold text-indigo-600 ring-4 ring-slate-50 dark:text-indigo-300 dark:ring-slate-950">
                                {{ $day->day_index }}
                            </span>
                            <span class="text-sm font-medium text-slate-600 dark:text-slate-300">
                                @if ($day->date)
                                    {{ $day->date->format('n月j日') }} 周{{ $weekdays[$day->date->dayOfWeek] }}
                                @else
                                    —
                                @endif
                            </span>
                            @if ($day->day_budget)
                                <span class="rounded-full bg-emerald-500/10 px-2.5 py-0.5 text-xs font-medium text-emerald-600 dark:text-emerald-300">
                                    当日预算 {{ $tripSym }}{{ number_format($day->day_budget, 0) }}
                                </span>
                                @if (isset($daySpent[$day->id]) && $daySpent[$day->id] > 0)
                                    <span class="text-xs text-slate-400">
                                        当日花费 {{ $tripSym }}{{ number_format($daySpent[$day->id], 0) }}
                                    </span>
                                @endif
                            @endif
                        </div>

                        <div class="space-y-3 pl-10 sm:pl-12">
                            @forelse ($day->items as $item)
                                @php
                                    $style = $typeStyle[$item->type] ?? $typeStyle['buffer'];
                                    $pc = $item->meta['currency'] ?? $tripCur;
                                    $ps = $pc === 'USD' ? '$' : ($pc === 'EUR' ? '€' : '¥');
                                @endphp
                                <div class="luxury-glass relative overflow-hidden rounded-2xl p-4 pl-5">
                                    <span class="absolute left-0 top-0 bottom-0 w-1 {{ $style['bar'] }}"></span>

                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-start gap-3">
                                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-base {{ $style['chip'] }}">
                                                {{ $typeIcon[$item->type] ?? '•' }}
                                            </span>
                                            <div>
                                                <p class="font-medium leading-tight">{{ $item->title }}</p>
                                                <p class="mt-0.5 text-xs tracking-wide text-slate-400 dark:text-slate-500">
                                                    {{ $typeLabel['item'][$item->type] ?? $item->type }}
                                                </p>
                                            </div>
                                        </div>
                                        <div class="text-right text-sm text-slate-500 dark:text-slate-400">
                                            @if ($item->start_at)
                                                <div>{{ $item->start_at->format('H:i') }}</div>
                                            @endif
                                            @if ($item->duration_min)
                                                <div class="text-xs">{{ $item->duration_min }} 分钟</div>
                                            @endif
                                        </div>
                                    </div>

                                    @if (!empty($item->meta))
                                        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                            @if (isset($item->meta['price']) && $item->meta['price'] !== null)
                                                <span>{{ $ps }} {{ number_format($item->meta['price'], 0) }}</span>
                                            @endif
                                            @if (isset($item->meta['lat']) && isset($item->meta['lon']))
                                                <span>📍 {{ rtrim($item->meta['lat'], '0') }}, {{ rtrim($item->meta['lon'], '0') }}</span>
                                            @endif
                                            @if (!empty($item->meta['booking_link']))
                                                <a href="{{ $item->meta['booking_link'] }}" target="_blank" rel="noopener"
                                                   class="text-indigo-600 underline dark:text-indigo-300">预订链接</a>
                                            @endif
                                            @if (!empty($item->meta['note']))
                                                <span class="text-slate-400">— {{ $item->meta['note'] }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-slate-400">暂无安排。</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Feedback --}}
            <section class="luxury-glass mt-8 rounded-2xl p-5 no-print">
                <h3 class="font-medium">这份行程怎么样？</h3>
                @if ($feedbackMessage)
                    <div class="mt-3 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                        {{ $feedbackMessage }}
                    </div>
                @endif
                <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="flex items-center gap-1" role="radiogroup" aria-label="评分">
                        @for ($i = 1; $i <= 5; $i++)
                            <button type="button" wire:click="setScore({{ $i }})"
                                class="text-2xl leading-none transition hover:scale-110"
                                :class="$feedbackScore >= {{ $i }} ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600'">★</button>
                        @endfor
                    </div>
                    <input type="hidden" wire:model="feedbackScore">
                    <input wire:model="feedbackComment" type="text" placeholder="留下你的建议（可选）"
                        class="flex-1 rounded-lg border border-slate-200 bg-white/70 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-900/60">
                    <button wire:click="submitFeedback" wire:loading.attr="disabled"
                        class="rounded-xl bg-gradient-to-br from-indigo-500 to-fuchsia-500 px-4 py-2 text-sm font-semibold text-white transition hover:opacity-90 disabled:opacity-60">
                        提交反馈
                    </button>
                </div>
            </section>

            {{-- macOS 确认导出到「日历」应用（不下载文件，直接打开系统日历） --}}
            <div x-show="showIcsConfirm" x-cloak
                 x-transition.opacity
                 @click="showIcsConfirm = false"
                 @keydown.escape.window="showIcsConfirm = false"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 px-4 no-print">
                <div @click.stop
                     class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl dark:bg-slate-800">
                    <h3 class="text-base font-semibold">导出到「日历」应用</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                        确认将「{{ $trip->title }}」的行程添加到 macOS 日历吗？
                        将直接打开「日历」应用，不会下载文件。
                    </p>
                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" @click="showIcsConfirm = false"
                            class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium transition hover:border-slate-400 dark:border-slate-600 dark:text-slate-200">
                            取消
                        </button>
                        <button type="button"
                            @click="showIcsConfirm = false; window.open('{{ route('itinerary.export', $trip) }}?inline=1', '_blank')"
                            class="rounded-xl bg-gradient-to-br from-indigo-500 to-fuchsia-500 px-4 py-2 text-sm font-semibold text-white transition hover:opacity-90">
                            确认导出
                        </button>
                    </div>
                </div>
            </div>
        </section>
    @endif
</div>
