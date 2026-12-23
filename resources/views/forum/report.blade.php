<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Community Forum: Reporting a Content
        </h1>
    </x-slot>

    @php
        $isCommentReport = $comment !== null;
        $targetAuthor = $isCommentReport ? $comment->display_author : $post->display_author;
        $targetContent = $isCommentReport ? $comment->content : $post->content;
    @endphp

    <div class="max-w-4xl mx-auto space-y-6" x-data="{ showPreview: true }">
        <!-- Back Button -->
        <div>
            <a
                href="{{ route('forum.show', $parentPost) }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold shadow-2xs transition"
            >
                <img src="{{ asset('images/icons/square-arrow-left-exit.png') }}" alt="" class="w-4 h-4 object-contain">
                <span>Back to Discussion</span>
            </a>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-2xs">
                <p class="font-bold mb-1">Unable to submit your report:</p>
                <ul class="list-disc pl-5 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Report Card -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-6 sm:p-8 space-y-5">
            <div class="border-b border-slate-100 pb-4 space-y-2">
                <h2 class="text-lg sm:text-xl font-bold text-[#0f2a4a]">
                    {{ $isCommentReport ? 'Reporting an Inappropriate Comment / Reply' : 'Reporting an Inappropriate Forum' }}
                </h2>

                @if (! $isCommentReport)
                    <p class="text-xs sm:text-sm text-slate-600">
                        <strong class="text-[#0f2a4a]">Flagged Forum:</strong> {{ $post->title }}
                    </p>
                @else
                    <p class="text-xs sm:text-sm text-slate-600">
                        <strong class="text-[#0f2a4a]">Parent Discussion:</strong> {{ $parentPost->title }}
                    </p>
                @endif

                <p class="text-xs sm:text-sm text-slate-600">
                    <strong class="text-[#0f2a4a]">
                        {{ $isCommentReport ? 'User Associated with the Comment:' : 'User Associated with the Forum:' }}
                    </strong>
                    {{ $targetAuthor }}
                </p>
            </div>

            <!-- Collapsible Flagged Content Preview -->
            <div class="space-y-2">
                <button
                    type="button"
                    @click="showPreview = !showPreview"
                    class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-[#0f2a4a] hover:text-[#1c9c8c] transition"
                >
                    <span>{{ $isCommentReport ? 'Flagged Comment Content' : 'Forum Content' }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[11px] font-semibold text-slate-600" x-text="showPreview ? 'Hide' : 'Show'"></span>
                </button>

                <div
                    x-show="showPreview"
                    class="p-4 rounded-xl bg-slate-100 border border-slate-200 text-xs sm:text-sm text-slate-700 whitespace-pre-line leading-relaxed"
                >
                    {{ $targetContent }}
                </div>
            </div>

            <!-- Explanation / Reason Form -->
            <form method="POST" action="{{ route('forum.report') }}" class="space-y-4">
                @csrf

                @if ($isCommentReport)
                    <input type="hidden" name="comment_id" value="{{ $comment->id }}">
                @else
                    <input type="hidden" name="post_id" value="{{ $post->id }}">
                @endif

                <div>
                    <label for="reason" class="block text-sm font-bold text-[#0f2a4a] mb-1.5">
                        Explanation <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        id="reason"
                        name="reason"
                        rows="6"
                        required
                        minlength="10"
                        maxlength="1000"
                        placeholder="Describe clearly why this content violates community guidelines..."
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c]"
                    >{{ old('reason') }}</textarea>
                    <p class="text-[11px] text-slate-400 mt-1">Minimum 10 characters, maximum 1000 characters.</p>
                </div>

                <!-- Red Warning Banner & Submit -->
                <div class="pt-2 flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="flex-1 p-3.5 rounded-xl bg-rose-600 text-white text-xs leading-relaxed shadow-2xs">
                        <strong>Reporting Policy:</strong> Your report will be reviewed by MindLink administrators. Please submit accurate explanations—misuse of the reporting tool may be dismissed.
                    </div>

                    <button
                        type="submit"
                        dusk="submit-report-btn"
                        class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-sm font-bold shadow-2xs transition shrink-0"
                    >
                        <span>Submit Report</span>
                        <img src="{{ asset('images/icons/send-horizontal.png') }}" alt="" class="w-4 h-4 object-contain">
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>