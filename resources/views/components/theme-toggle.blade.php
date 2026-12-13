<button
    type="button"
    data-theme-toggle
    data-tts-ignore
    aria-label="Toggle dark mode"
    aria-pressed="false"
    title="Switch light/dark mode"
    {{ $attributes->merge([
        'class' => 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700 dark:hover:text-white shadow-2xs transition focus:outline-none focus:ring-2 focus:ring-[#0d9488] cursor-pointer',
    ]) }}
>
    <span class="theme-toggle-moon inline-flex items-center gap-1.5">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
        </svg>
        <span class="hidden sm:inline">Dark</span>
    </span>
    <span class="theme-toggle-sun inline-flex items-center gap-1.5">
        <svg class="w-4 h-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m8.66-10h-1M4.34 12h-1m14.95 6.36l-.7-.7M6.41 6.41l-.7-.7m12.58 0l-.7.7M6.41 17.59l-.7.7M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
        </svg>
        <span class="hidden sm:inline">Light</span>
    </span>
</button>
