<div class="flex min-h-[calc(100vh-5rem)] items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">
        <!-- Brand header -->
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-cyan-500 to-teal-500 shadow-lg shadow-cyan-300/40 dark:shadow-cyan-400/20">
                <span class="text-xl text-white">☀</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-800 dark:text-slate-100">欢迎回来</h1>
            <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">登录后继续规划你的旅行</p>
        </div>

        <!-- Card -->
        <div class="luxury-glass rounded-2xl p-8 shadow-xl shadow-slate-200/60 dark:shadow-black/30">
            <form wire:submit="login" class="space-y-5">
                <div>
                    <label for="email-input" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">邮箱地址</label>
                    <input id="email-input" wire:model="email" type="email" name="email" autocomplete="email" required autofocus
                        class="block w-full rounded-xl border border-slate-200 bg-white/80 px-4 py-2.5 text-sm placeholder-slate-400 outline-none transition-all duration-150
                               focus:border-indigo-400 focus:ring-2 focus:ring-indigo-300/40 focus:bg-white
                               dark:border-slate-600/60 dark:bg-slate-800/70 dark:text-slate-100 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/30 dark:focus:bg-slate-800"
                        placeholder="you@example.com">
                    @error('email')
                        <p class="mt-1.5 flex items-center gap-1 text-sm text-red-500">
                            <svg class="h-3.5 w-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password-input" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">密码</label>
                    </div>
                    <input id="password-input" wire:model="password" type="password" name="password" autocomplete="current-password" required
                        class="block w-full rounded-xl border border-slate-200 bg-white/80 px-4 py-2.5 text-sm outline-none transition-all duration-150
                               focus:border-indigo-400 focus:ring-2 focus:ring-indigo-300/40 focus:bg-white
                               dark:border-slate-600/60 dark:bg-slate-800/70 dark:text-slate-100 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/30 dark:focus:bg-slate-800">
                    @error('password')
                        <p class="mt-1.5 flex items-center gap-1 text-sm text-red-500">
                            <svg class="h-3.5 w-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex cursor-pointer items-center gap-2">
                        <input wire:model="remember" type="checkbox" class="rounded border-slate-300 text-indigo-500 focus:ring-indigo-400/40 dark:border-slate-600 dark:bg-slate-700">
                        <span class="text-sm text-slate-600 dark:text-slate-400">记住我</span>
                    </label>
                </div>

                <button type="submit" wire:loading.attr="disabled"
                    class="group relative w-full overflow-hidden rounded-xl bg-gradient-to-r from-cyan-500 via-teal-500 to-emerald-400 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-cyan-300/40 transition-all duration-200 hover:shadow-xl hover:shadow-cyan-300/50 hover:brightness-105 active:scale-[0.98] disabled:opacity-60 disabled:hover:shadow-lg">
                    <span wire:loading.class.remove="hidden" class="hidden h-4 w-5 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                    <span>登 录</span>
                </button>
            </form>

            <!-- Divider -->
            <div class="my-6 flex items-center gap-3">
                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></div>
                <span class="text-xs text-slate-400 dark:text-slate-500">或</span>
                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></div>
            </div>

            <p class="text-center text-sm text-slate-500 dark:text-slate-400">
                还没有账号？
                <a href="/register" class="font-semibold text-indigo-600 transition-colors hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300">立即注册</a>
            </p>
        </div>

        <!-- Back link -->
        <p class="mt-6 text-center">
            <a href="/" class="text-sm text-slate-400 transition-colors hover:text-slate-600 dark:hover:text-slate-300">&larr; 返回首页</a>
        </p>
    </div>
</div>
