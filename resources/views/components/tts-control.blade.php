<div
    data-tts-root
    data-tts-state="idle"
    data-tts-ignore
    {{ $attributes->merge([
        'class' => 'inline-flex items-center rounded-full border border-slate-200 bg-white text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 shadow-2xs transition',
    ]) }}
>
    <button
        type="button"
        data-tts-play
        aria-label="Read aloud"
        aria-pressed="false"
        title="Read highlighted text or page aloud"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold hover:bg-slate-50 hover:text-slate-900 dark:hover:bg-slate-700 dark:hover:text-white transition focus:outline-none focus:ring-2 focus:ring-[#0d9488] disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
    >
        <svg class="tts-icon-idle w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5L6 9H3v6h3l5 4V5z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.54 8.46a5 5 0 010 7.07M19.07 4.93a10 10 0 010 14.14" />
        </svg>
        <svg class="tts-icon-pause w-4 h-4 shrink-0 text-[#0d9488] dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <svg class="tts-icon-resume w-4 h-4 shrink-0 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span data-tts-play-label class="hidden sm:inline">Read</span>
    </button>

    <button
        type="button"
        data-tts-rate
        hidden
        aria-label="Speech speed 1x. Click to change speed"
        title="Speech speed: 1x"
        class="px-2 py-1 text-[11px] font-bold border-l border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white transition focus:outline-none cursor-pointer"
    >
        1x
    </button>

    <button
        type="button"
        data-tts-stop
        hidden
        aria-label="Stop reading"
        title="Stop reading"
        class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-r-full border-l border-slate-200 dark:border-slate-700 text-rose-500 hover:bg-rose-50 hover:text-rose-700 dark:text-rose-400 dark:hover:bg-rose-950/40 transition focus:outline-none cursor-pointer"
    >
        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
            <rect x="5" y="5" width="10" height="10" rx="1.5" />
        </svg>
    </button>
</div>
