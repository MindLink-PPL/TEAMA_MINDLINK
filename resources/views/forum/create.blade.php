<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Community Forum: Creating New Forum
        </h1>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Top Back Button -->
        <div class="flex items-center justify-between">
            <a
                href="{{ route('forum.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold shadow-2xs transition"
            >
                <img src="{{ asset('images/icons/square-arrow-left-exit.png') }}" alt="" class="w-4 h-4 object-contain">
                <span>Back to Forum</span>
            </a>
        </div>

        <!-- Validation Errors -->
        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-2xs">
                <p class="font-bold mb-1">Please fix the following before publishing:</p>
                <ul class="list-disc pl-5 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form Card -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-6 sm:p-8">
            <form method="POST" action="{{ route('forum.store') }}" class="space-y-5">
                @csrf

                <!-- Category (Required by DB & PBI-38) -->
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
                        <option value="">-- Select a discussion topic --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) old('category_id') === (string) $category->id ? 'selected' : '' }}>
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
                        value="{{ old('title') }}"
                        required
                        minlength="5"
                        maxlength="200"
                        placeholder="Give your discussion a clear, supportive title..."
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c] transition"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">Minimum 5 characters, maximum 200 characters.</p>
                </div>

                <!-- Forum Description / Content -->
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
                        placeholder="Share what is on your mind or ask a question for your peers..."
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c] transition"
                    >{{ old('content') }}</textarea>
                    <p class="text-[11px] text-slate-400 mt-1">Minimum 10 characters. Submissions are automatically checked for respectful language.</p>
                </div>

                <!-- Anonymous Posting Option -->
                <div class="flex items-center gap-3 p-3.5 rounded-xl bg-[#f8fafc] border border-slate-200/80">
                    <input
                        id="is_anonymous"
                        type="checkbox"
                        name="is_anonymous"
                        value="1"
                        {{ old('is_anonymous') ? 'checked' : '' }}
                        class="rounded border-slate-300 text-[#1c9c8c] focus:ring-[#1c9c8c]"
                    >
                    <label for="is_anonymous" class="text-xs sm:text-sm font-semibold text-[#0f2a4a] cursor-pointer">
                        Post this forum anonymously
                        <span class="block text-[11px] font-normal text-slate-500">
                            Your display name will appear as "Anonymous Student" to other students.
                        </span>
                    </label>
                </div>

                <!-- Community Guidelines Notice & Submit Button -->
                <div class="pt-2 flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="flex-1 p-3.5 rounded-xl bg-rose-600 text-white text-xs leading-relaxed shadow-2xs">
                        <strong>Community Reminder:</strong> Please keep discussions respectful and constructive. Posts containing offensive language are blocked automatically, and reported content will be reviewed by MindLink administrators.
                    </div>

                    <button
                        type="submit"
                        dusk="submit-forum-btn"
                        class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-sm font-bold shadow-2xs transition shrink-0"
                    >
                        <span>Publish</span>
                        <img src="{{ asset('images/icons/send-horizontal.png') }}" alt="" class="w-4 h-4 object-contain">
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>