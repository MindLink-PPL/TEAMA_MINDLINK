<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Community Forum: Edit Forum
        </h1>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Top Navigation -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('forum.my-posts') }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold shadow-2xs transition"
            >
                <img src="{{ asset('images/icons/square-arrow-left-exit.png') }}" alt="" class="w-4 h-4 object-contain">
                <span>Back to Library</span>
            </a>

            <a
                href="{{ route('forum.show', $post) }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#0f2a4a] text-xs font-bold shadow-2xs transition"
            >
                <span>View Discussion</span>
            </a>
        </div>

        <!-- Validation Errors -->
        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-2xs">
                <p class="font-bold mb-1">Please fix the following before saving changes:</p>
                <ul class="list-disc pl-5 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($post->isUnderReview())
            <div class="p-4 rounded-2xl bg-[#fff3e6] border border-[#fde2c8] text-[#9a3412] text-xs sm:text-sm font-medium">
                This discussion is currently marked <strong>Under Review by Admin</strong>. You can still revise your text or hide it while review is pending.
            </div>
        @endif

        <!-- Edit Form Card -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-6 sm:p-8 space-y-6">
            <form id="editForumForm" method="POST" action="{{ route('forum.update', $post) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <!-- Category -->
                <div>
                    <label for="category_id" class="block text-sm font-bold text-[#0f2a4a] mb-1.5">
                        Forum Category <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="category_id"
                        name="category_id"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c] transition"
                    >
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) old('category_id', $post->category_id) === (string) $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Forum Title -->
                <div>
                    <label for="title" class="block text-sm font-bold text-[#0f2a4a] mb-1.5">
                        Forum Title <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="title"
                        type="text"
                        name="title"
                        value="{{ old('title', $post->title) }}"
                        required
                        minlength="5"
                        maxlength="200"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c] transition"
                    >
                </div>

                <!-- Forum Description -->
                <div>
                    <label for="content" class="block text-sm font-bold text-[#0f2a4a] mb-1.5">
                        Forum Description <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        id="content"
                        name="content"
                        rows="8"
                        required
                        minlength="10"
                        maxlength="5000"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c] transition"
                    >{{ old('content', $post->content) }}</textarea>
                </div>

                <!-- Anonymity & Student Visibility Controls -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex items-center gap-3 p-3.5 rounded-xl bg-[#f8fafc] border border-slate-200/80">
                        <input
                            id="is_anonymous"
                            type="checkbox"
                            name="is_anonymous"
                            value="1"
                            {{ old('is_anonymous', $post->is_anonymous) ? 'checked' : '' }}
                            class="rounded border-slate-300 text-[#1c9c8c] focus:ring-[#1c9c8c]"
                        >
                        <label for="is_anonymous" class="text-xs sm:text-sm font-semibold text-[#0f2a4a] cursor-pointer">
                            Post this forum anonymously
                        </label>
                    </div>

                    <div>
                        <label for="visibility" class="block text-xs font-bold text-[#0f2a4a] mb-1.5">
                            Forum Visibility (Owner Control)
                        </label>
                        @php
                            $currentVisibility = old('visibility', $post->isHiddenByOwner() ? 'hidden' : 'published');
                        @endphp
                        <select
                            id="visibility"
                            name="visibility"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c] transition"
                        >
                            <option value="published" {{ $currentVisibility === 'published' ? 'selected' : '' }}>
                                Published (Visible in public catalog)
                            </option>
                            <option value="hidden" {{ $currentVisibility === 'hidden' ? 'selected' : '' }}>
                                Hidden (Only visible to you)
                            </option>
                        </select>
                    </div>
                </div>

                <!-- Guidelines Bar & Save Button -->
                <div class="pt-2 flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="flex-1 p-3.5 rounded-xl bg-rose-600 text-white text-xs leading-relaxed shadow-2xs">
                        <strong>Notice:</strong> Hiding your forum removes it from the public catalog until you unhide it. If an administrator hides or removes a forum during moderation, only an administrator can restore it.
                    </div>

                    <button
                        type="submit"
                        dusk="update-forum-btn"
                        class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-sm font-bold shadow-2xs transition shrink-0"
                    >
                        <span>Save Changes</span>
                        <img src="{{ asset('images/icons/send-horizontal.png') }}" alt="" class="w-4 h-4 object-contain">
                    </button>
                </div>
            </form>

            <!-- Separate Delete Form (Never nested inside Update form) -->
            <div class="pt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="text-xs text-slate-500">
                    Want to permanently remove this discussion and its comments?
                </p>

                <form
                    method="POST"
                    action="{{ route('forum.destroy', $post) }}"
                    onsubmit="return confirm('Are you sure you want to permanently delete this discussion?');"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        dusk="delete-forum-btn"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-2xs transition"
                    >
                        <img src="{{ asset('images/icons/trash_white.png') }}" alt="" class="w-4 h-4 object-contain">
                        <span>Delete Forum</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>