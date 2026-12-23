<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            Learn About Mental Health
        </h1>
    </x-slot>

    <div class="space-y-6" x-data="{
        articles: [],
        topics: [],
        search: '',
        topic: '',
        loading: true,
        selected: null,
        async fetchArticles() {
            this.loading = true;
            const params = new URLSearchParams();
            if (this.search.trim()) params.set('search', this.search.trim());
            if (this.topic) params.set('topic', this.topic);
            const res = await fetch('/api/articles?' + params.toString());
            const data = await res.json();
            this.articles = data.articles || [];
            this.topics = data.topics || [];
            this.loading = false;
        }
    }" x-init="fetchArticles()">
        <div>
            <h2 class="text-2xl font-bold text-[#0f2a4a] tracking-tight">Mental Health Literacy</h2>
            <p class="text-sm text-slate-500 mt-1">Read published articles reviewed by authorised staff.</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs flex flex-col sm:flex-row gap-3">
            <input
                type="text"
                x-model="search"
                @keyup.enter="fetchArticles()"
                dusk="article-search-input"
                placeholder="Search by title or keyword..."
                class="flex-1 rounded-xl border border-slate-200 bg-[#f8fafc] px-4 py-2.5 text-sm"
            >
            <select
                x-model="topic"
                @change="fetchArticles()"
                dusk="article-topic-select"
                class="rounded-xl border border-slate-200 bg-[#f8fafc] px-4 py-2.5 text-sm"
            >
                <option value="">All Topics</option>
                <template x-for="t in topics" :key="t">
                    <option :value="t" x-text="t"></option>
                </template>
            </select>
            <button
                type="button"
                dusk="article-search-btn"
                @click="fetchArticles()"
                class="px-5 py-2.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold cursor-pointer"
            >
                Search
            </button>
        </div>

        <template x-if="!loading && articles.length === 0">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-10 text-center shadow-2xs">
                <h3 class="text-base font-bold text-[#0f2a4a]">No articles are available</h3>
                <p class="text-sm text-slate-500 mt-1">Try a different keyword or topic filter.</p>
            </div>
        </template>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" x-show="!loading && articles.length > 0">
            <template x-for="article in articles" :key="article.id">
                <div
                    @click="selected = article"
                    class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs hover:border-[#f58a42] transition cursor-pointer flex flex-col justify-between"
                >
                    <div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#fff3e6] text-[#f58a42]" x-text="article.topic"></span>
                        <h3 class="text-base font-bold text-[#0f2a4a] mt-3" x-text="article.title"></h3>
                        <p class="text-xs text-slate-500 mt-2 line-clamp-3" x-text="article.content"></p>
                    </div>
                    <span class="text-xs font-bold text-[#f58a42] mt-4">Read article &rarr;</span>
                </div>
            </template>
        </div>

        <div x-show="selected" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="selected = null" class="bg-white rounded-3xl border border-slate-200 max-w-2xl w-full p-6 shadow-2xl space-y-4 max-h-[85vh] overflow-y-auto">
                <div class="flex justify-between items-start border-b border-slate-100 pb-3">
                    <div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#fff3e6] text-[#f58a42]" x-text="selected?.topic"></span>
                        <h3 class="text-xl font-bold text-[#0f2a4a] mt-2" x-text="selected?.title"></h3>
                    </div>
                    <button type="button" @click="selected = null" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>
                <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line" x-text="selected?.content"></p>
                <template x-if="selected?.source">
                    <p class="text-xs text-slate-400 pt-2 border-t border-slate-100">
                        Source: <a :href="selected.source" target="_blank" class="underline hover:text-[#1c9c8c]" x-text="selected.source"></a>
                    </p>
                </template>
            </div>
        </div>
    </div>
</x-app-layout>
