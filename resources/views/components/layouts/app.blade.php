<!DOCTYPE html>
<html lang="zh-CN" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Wayfarer —— 用一句话生成真实可订、可加入日历的旅行行程。">
    <title>Wayfarer · 旅行规划助手</title>

    {{-- Set theme before first paint to avoid flash --}}
    <script>
        (function () {
            try {
                var t = localStorage.getItem('theme') || 'system';
                var dark = t === 'dark' ||
                    (t === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (dark) document.documentElement.classList.add('dark');
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Clean print / "Save as PDF" output: hide chrome, expand surfaces. */
        @media print {
            .no-print { display: none !important; }
            header, footer, .fixed.inset-0 { display: none !important; }
            body { background: #fff !important; }
            main { max-width: 100% !important; padding: 0 !important; }
            .luxury-glass {
                background: #fff !important;
                border: 1px solid #e2e8f0 !important;
                box-shadow: none !important;
                color: #0f172a !important;
            }
            .dark .luxury-glass { background: #fff !important; color: #0f172a !important; }
            .dark { color: #0f172a !important; }
        }
    </style>
</head>
<body class="min-h-screen text-slate-900 antialiased transition-colors duration-300
             dark:text-slate-100">

    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        {{-- ══ SUN ══ --}}
        <div class="absolute -right-16 -top-20 h-80 w-80 rounded-full"
             style="background: radial-gradient(circle, rgba(251,191,36,.45) 0%, rgba(251,146,60,.22) 40%, transparent 70%); filter: blur(2px);"></div>
        <div class="absolute -right-4 -top-8 h-44 w-44 rounded-full bg-amber-300/30 blur-xl dark:bg-amber-400/10"></div>

        {{-- ══ SEA WAVES — layered, visible, at the bottom ══ --}}
        {{-- Back wave (deepest, slow) --}}
        <svg class="absolute inset-x-0 bottom-[-2px] h-52 w-full text-cyan-400/35 dark:text-cyan-800/25" viewBox="0 0 1440 160" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
            <path d="M0,96C180,140 360,48 540,72C720,96 900,156 1080,132C1260,108 1380,56 1440,76L1440,160L0,160Z"></path>
            <animate attributeName="d" dur="12s" repeatCount="indefinite"
                values="
                    M0,96C180,140 360,48 540,72C720,96 900,156 1080,132C1260,108 1380,56 1440,76L1440,160L0,160Z;
                    M0,76C180,100 360,68 540,92C720,116 900,136 1080,112C1260,88 1380,76 1440,96L1440,160L0,160Z;
                    M0,96C180,140 360,48 540,72C720,96 900,156 1080,132C1260,108 1380,56 1440,76L1440,160L0,160Z
                " />
        </svg>

        {{-- Mid wave (brighter, medium speed) --}}
        <svg class="absolute inset-x-0 bottom-[-2px] h-36 w-full text-cyan-300/50 dark:text-cyan-700/30" viewBox="0 0 1440 120" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
            <path d="M0,64C240,112 480,24 720,48C960,84 1200,128 1440,88L1440,120L0,120Z"></path>
            <animate attributeName="d" dur="8s" repeatCount="indefinite"
                values="
                    M0,64C240,112 480,24 720,48C960,84 1200,128 1440,88L1440,120L0,120Z;
                    M0,48C240,80 480,56 720,72C960,104 1200,96 1440,64L1440,120L0,120Z;
                    M0,64C240,112 480,24 720,48C960,84 1200,128 1440,88L1440,120L0,120Z
                " />
        </svg>

        {{-- Front wave (foam, fastest) --}}
        <svg class="absolute inset-x-0 bottom-[-2px] h-24 w-full text-white/40 dark:text-slate-700/30" viewBox="0 0 1440 90" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
            <path d="M0,42C288,86 576,14 864,38C1152,62 1344,94 1440,54L1440,90L0,90Z"></path>
            <animate attributeName="d" dur="6s" repeatCount="indefinite"
                values="
                    M0,42C288,86 576,14 864,38C1152,62 1344,94 1440,54L1440,90L0,90Z;
                    M0,30C288,58 576,46 864,54C1152,78 1344,66 1440,42L1440,90L0,90Z;
                    M0,42C288,86 576,14 864,38C1152,62 1344,94 1440,54L1440,90L0,90Z
                " />
        </svg>

        {{-- Floating sparkles (light dots in the upper area) --}}
        <div class="absolute left-[15%] top-[18%] h-2 w-2 rounded-full bg-amber-300/60 animate-pulse"></div>
        <div class="absolute right-[25%] top-[32%] h-1.5 w-1.5 rounded-full bg-cyan-300/50 animate-pulse [animation-delay:.7s]"></div>
        <div class="absolute left-[55%] top-[12%] h-1 w-1 rounded-full bg-rose-200/50 animate-pulse [animation-delay:1.3s]"></div>
        <div class="absolute right-[12%] top-[26%] h-1.5 w-1.5 rounded-full bg-amber-200/50 animate-pulse [animation-delay:2s]"></div>
    </div>

    <header class="sticky top-0 z-20 backdrop-blur-xl bg-white/55 border-b border-white/50
                   dark:bg-slate-900/55 dark:border-slate-800/60 transition-colors duration-300">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-5 py-3">
            <a href="/" class="flex items-center gap-2 font-semibold tracking-tight">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-amber-400 via-cyan-400 to-indigo-500 text-white shadow-lg">☀</span>
                <span class="text-lg bg-gradient-to-r from-cyan-600 to-teal-500 bg-clip-text text-transparent dark:from-cyan-300 dark:to-teal-200">Wayfarer</span>
            </a>

            {{-- Mobile menu toggle --}}
            <button x-data="{ open: false }" @click="open = !open" class="md:hidden rounded-lg p-2 text-slate-500 hover:bg-slate-200/60 dark:hover:bg-slate-800/60">
                <svg x-show="!open" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg x-show="open" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="display:none"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>

            <div class="hidden md:flex items-center gap-1 text-sm">
                <a href="/" class="rounded-full px-3 py-1.5 transition hover:bg-slate-200/60 dark:hover:bg-slate-800/60">首页</a>

                @auth
                    <a href="/planner" class="rounded-full px-3 py-1.5 transition hover:bg-slate-200/60 dark:hover:bg-slate-800/60">规划</a>
                    <a href="/history" class="rounded-full px-3 py-1.5 transition hover:bg-slate-200/60 dark:hover:bg-slate-800/60">历史</a>
                    @if (auth()->user()->isAdmin())
                        <a href="/admin" class="rounded-full px-3 py-1.5 transition hover:bg-slate-200/60 dark:hover:bg-slate-800/60">后台</a>
                    @endif

                    <div class="ml-2 flex items-center gap-2">
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->name }}</span>
                        <form method="POST" action="/logout">
                            @csrf
                            <button type="submit" class="rounded-full border border-slate-200/70 bg-white/70 px-3 py-1.5 text-slate-600 transition hover:border-red-300 hover:text-red-500 dark:border-slate-700/70 dark:bg-slate-800/70 dark:text-slate-300">
                                登出
                            </button>
                        </form>
                    </div>
                @else
                    <a href="/login" class="rounded-full px-3 py-1.5 transition hover:bg-slate-200/60 dark:hover:bg-slate-800/60">登录</a>
                    <a href="/register" class="rounded-full bg-gradient-to-br from-indigo-500 to-fuchsia-500 px-4 py-1.5 font-medium text-white shadow transition hover:opacity-90">注册</a>
                @endauth

                {{-- Theme switcher: light / dark / system --}}
                <div x-data="themeSwitcher()" x-init="init()" class="ml-1 flex items-center gap-1 rounded-full border border-slate-200/70 bg-white/70 p-1 dark:border-slate-700/70 dark:bg-slate-800/70">
                    <template x-for="opt in ['light','dark','system']" :key="opt">
                        <button type="button" @click="set(opt)"
                                :title="labels[opt]"
                                class="grid h-8 w-8 place-items-center rounded-full text-sm transition"
                                :class="theme === opt ? 'bg-indigo-500 text-white shadow' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                                x-text="icon(opt)"></button>
                    </template>
                </div>
            </div>

            {{-- Mobile menu --}}
            <div x-data="{ open: false }" x-show="open" x-transition class="absolute left-0 right-0 top-full hidden border-b border-slate-200/60 bg-white/95 backdrop-blur-xl dark:border-slate-800/60 dark:bg-slate-900/95 md:!hidden" style="display:none">
                <div class="flex flex-col gap-1 px-5 py-4 text-sm">
                    <a href="/" class="rounded-lg px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800">首页</a>
                    @auth
                        <a href="/planner" class="rounded-lg px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800">规划</a>
                        <a href="/history" class="rounded-lg px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800">历史</a>
                        @if (auth()->user()->isAdmin())
                            <a href="/admin" class="rounded-lg px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800">后台</a>
                        @endif
                        <span class="px-3 py-1 text-xs text-slate-400">{{ auth()->user()->name }}</span>
                        <form method="POST" action="/logout">
                            @csrf
                            <button type="submit" class="rounded-lg px-3 py-2 text-left text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30">登出</button>
                        </form>
                    @else
                        <a href="/login" class="rounded-lg px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800">登录</a>
                        <a href="/register" class="rounded-lg px-3 py-2 font-medium text-indigo-600 dark:text-indigo-300">注册</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-5 py-8">
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-5xl px-5 py-10 text-center text-xs text-slate-400 dark:text-slate-600">
        Wayfarer · Laravel + Livewire · 真实 POI / 路线 / 汇率数据驱动
    </footer>

    <script>
        function themeSwitcher() {
            return {
                theme: 'system',
                labels: { light: '浅色', dark: '深色', system: '跟随系统' },
                init() {
                    this.theme = (localStorage.getItem('theme') || 'system');
                    this.apply();
                    const mq = window.matchMedia('(prefers-color-scheme: dark)');
                    mq.addEventListener('change', () => { if (this.theme === 'system') this.apply(); });
                },
                set(opt) {
                    this.theme = opt;
                    localStorage.setItem('theme', opt);
                    this.apply();
                },
                apply() {
                    const dark = this.theme === 'dark' ||
                        (this.theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    document.documentElement.classList.toggle('dark', dark);
                },
                icon(opt) {
                    return opt === 'light' ? '☀' : (opt === 'dark' ? '☾' : '◐');
                },
            };
        }
    </script>
</body>
</html>
