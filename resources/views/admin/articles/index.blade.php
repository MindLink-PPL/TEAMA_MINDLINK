<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            Mental Health Article Management
        </h1>
    </x-slot>

    <div class="space-y-6" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }}, viewing: null }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#0f2a4a]">Articles &amp; Drafts</h2>
                <p class="text-sm text-slate-500 mt-0.5">Save drafts safely and publish verified literacy articles to students.</p>
            </div>
            <button
                type="button"
                dusk="add-article-btn"
                @click="showForm = !showForm; viewing = null"
                class="px-4 py-2.5 bg-[#0d9488] hover:bg-[#0f766e] text-white text-xs font-bold rounded-xl shadow-2xs transition cursor-pointer"
            >
                + Add Article
            </button>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-2xl bg-[#ecfdf5] border border-[#a7f3d0] text-[#059669] text-sm font-semibold">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Create Article Form -->
        <div x-show="showForm" x-cloak class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs">
            <h3 class="text-base font-bold text-[#0f2a4a] mb-4">Create Article</h3>
            <form method="POST" action="{{ route('admin.articles.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Article Title</label>
                        <input type="text" name="title" value="{{ old('title') }}" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Topic / Category</label>
                        <select name="category_id" required class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 text-sm">
                            <option value="">-- Select category --</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->category_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Content</label>
                    <textarea name="content" rows="5" required class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 text-sm">{{ old('content') }}</textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="submit" name="action" value="draft" dusk="save-draft-btn" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 cursor-pointer">
                        Save as Draft
                    </button>
                    <button type="submit" name="action" value="publish" dusk="publish-article-btn" class="px-5 py-2.5 rounded-xl bg-[#0d9488] hover:bg-[#0f766e] text-white text-xs font-bold cursor-pointer">
                        Publish
                    </button>
                </div>
            </form>
        </div>

        <!-- Article Table -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8fafc] border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-semibold">
                            <th class="p-4">Title</th>
                            <th class="p-4">Topic</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($articles as $article)
                            <tr>
                                <td class="p-4 font-bold text-[#0f2a4a]">{{ $article->title }}</td>
                                <td class="p-4 text-slate-600">{{ $article->category?->category_name }}</td>
                                <td class="p-4">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $article->status === 'published' ? 'bg-[#ecfdf5] text-[#059669]' : 'bg-slate-100 text-slate-600' }}">
                                        {{ ucfirst($article->status) }}
                                    </span>
                                </td>
                                <td class="p-4 text-right space-x-2">
                                    @if ($article->status === 'draft')
                                        <form method="POST" action="{{ route('admin.articles.publish', $article) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" dusk="publish-existing-{{ $article->id }}" class="px-3.5 py-1.5 rounded-xl bg-[#0d9488] text-white text-xs font-bold hover:bg-[#0f766e] cursor-pointer">
                                                Publish
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Live</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-8 text-center text-sm text-slate-500">No articles created yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
