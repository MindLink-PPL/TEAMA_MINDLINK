<div
    data-text-size-root
    data-text-size-value="md"
    data-tts-ignore
    role="group"
    aria-label="Text size controls"
    {{ $attributes->merge([
        'class' => 'inline-flex items-center rounded-full border border-slate-200 bg-white text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 shadow-2xs transition',
    ]) }}
>
    <button
        type="button"
        data-text-size-decrease
        aria-label="Decrease text size"
        title="Decrease text size"
        class="px-2.5 py-1.5 rounded-l-full text-xs font-bold leading-none hover:bg-slate-50 hover:text-slate-900 dark:hover:bg-slate-700 dark:hover:text-white transition focus:outline-none focus:ring-2 focus:ring-[#0d9488] disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
    >
        A-
    </button>

    <button
        type="button"
        data-text-size-reset
        aria-label="Text size is default 100%"
        title="Text size: Default (100%)"
        class="px-2 py-1.5 text-[11px] font-semibold leading-none border-x border-slate-200 dark:border-slate-700 text-slate-500 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white transition focus:outline-none focus:ring-2 focus:ring-[#0d9488] cursor-pointer"
    >
        A
    </button>

    <button
        type="button"
        data-text-size-increase
        aria-label="Increase text size"
        title="Increase text size"
        class="px-2.5 py-1.5 rounded-r-full text-xs font-bold leading-none hover:bg-slate-50 hover:text-slate-900 dark:hover:bg-slate-700 dark:hover:text-white transition focus:outline-none focus:ring-2 focus:ring-[#0d9488] disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
    >
        A+
    </button>
</div>
