<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            Wellbeing Follow-Ups
        </h1>
    </x-slot>

    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-sm text-slate-500">
                Monitor student wellbeing after counselling sessions, document confidential outcomes, and share post-session feedback.
            </p>
            <a href="{{ route('counsellor.follow-ups.create') }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition shadow-sm shrink-0">
                <span>+ Log New Follow-Up</span>
            </a>
        </div>

        {{-- KPI Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Follow-Ups</p>
                <p class="mt-2 text-2xl font-bold text-[#0f2a4a]">{{ $stats['total'] }}</p>
                <p class="mt-1 text-[11px] font-medium text-teal-700">{{ $stats['shared'] }} shared to students</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Needs Attention</p>
                <p class="mt-2 text-2xl font-bold text-amber-600">{{ $stats['needs_attention'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Improving</p>
                <p class="mt-2 text-2xl font-bold text-[#1c9c8c]">{{ $stats['improving'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Upcoming Check-Ins</p>
                <p class="mt-2 text-2xl font-bold text-sky-700">{{ $stats['upcoming'] }}</p>
            </div>
        </div>

        {{-- Filters & Search --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('counsellor.follow-ups.index', array_filter(['search' => $search])) }}"
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $status === 'all' ? 'bg-[#0f2a4a] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        All
                    </a>
                    @foreach($statuses as $key => $label)
                        <a href="{{ route('counsellor.follow-ups.index', array_filter(['status' => $key, 'search' => $search])) }}"
                           class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $status === $key ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('counsellor.follow-ups.index') }}" class="flex items-center gap-2">
                    @if($status !== 'all')
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Search student, code, or outcome..."
                           class="w-full sm:w-64 rounded-xl border border-slate-300 px-3.5 py-2 text-xs text-slate-700 focus:ring-teal-500 focus:border-teal-500">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0f2a4a] hover:bg-[#163a63] text-white text-xs font-semibold transition cursor-pointer">
                        Search
                    </button>
                </form>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto border-t border-slate-100 pt-4">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            <th class="py-3 pr-4">Student &amp; Session</th>
                            <th class="py-3 px-4">Wellbeing</th>
                            <th class="py-3 px-4">Dates</th>
                            <th class="py-3 px-4">Internal Outcome</th>
                            <th class="py-3 px-4">Feedback Status</th>
                            <th class="py-3 pl-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($followUps as $item)
                            @php
                                $badgeClass = match($item->wellbeing_status) {
                                    'improving' => 'bg-[#e6f5f0] text-[#1c9c8c]',
                                    'stable' => 'bg-sky-50 text-sky-700',
                                    'needs_support' => 'bg-amber-50 text-amber-700',
                                    'urgent' => 'bg-rose-50 text-rose-700',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 align-top">
                                <td class="py-4 pr-4">
                                    <div class="font-bold text-[#0f2a4a]">{{ optional($item->student)->name ?? 'Unknown Student' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ optional($item->student)->email ?? '-' }}</div>
                                    @if($item->counsellingRequest)
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 font-mono text-[10px] font-semibold text-slate-600">
                                                {{ $item->counsellingRequest->display_code }}
                                            </span>
                                            <span class="text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($item->counsellingRequest->concern, 28) }}</span>
                                        </div>
                                    @else
                                        <span class="mt-1 inline-block text-[11px] text-slate-400">General check-in</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $item->wellbeing_label }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="text-slate-700 font-semibold">
                                        {{ optional($item->follow_up_date)->format('d M Y') ?? '-' }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        Next: {{ optional($item->next_follow_up_at)->format('d M Y') ?? 'Not scheduled' }}
                                    </div>
                                </td>
                                <td class="py-4 px-4 max-w-xs">
                                    <span class="inline-block mb-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-semibold uppercase tracking-wide">
                                        Internal Only
                                    </span>
                                    <p class="text-slate-600 leading-relaxed">
                                        {{ $item->follow_up_outcome ? \Illuminate\Support\Str::limit($item->follow_up_outcome, 110) : 'No outcome documented yet.' }}
                                    </p>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    @if($item->is_shared)
                                        @if($item->is_reviewed)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#e6f5f0] text-[#1c9c8c]">
                                                Shared &bull; Reviewed
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700">
                                                Shared &bull; Pending
                                            </span>
                                        @endif
                                    @elseif($item->feedback_message || $item->recommendations)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700">
                                            Draft Saved
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500">
                                            Not Shared
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 pl-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('counsellor.follow-ups.feedback.edit', $item) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg border font-semibold transition {{ $item->is_shared ? 'border-teal-300 bg-teal-50 hover:bg-teal-100 text-teal-700' : 'border-teal-600 bg-teal-600 hover:bg-teal-700 text-white' }}">
                                            {{ $item->is_shared ? 'Edit Feedback' : 'Share Feedback' }}
                                        </a>
                                        <a href="{{ route('counsellor.follow-ups.edit', $item) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold transition">
                                            Edit
                                        </a>
                                        <form action="{{ route('counsellor.follow-ups.destroy', $item) }}"
                                              method="POST"
                                              class="inline"
                                              onsubmit="return confirm('Delete this follow-up record?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex items-center px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold transition cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center">
                                    <p class="font-bold text-[#0f2a4a] text-sm">No follow-up records found</p>
                                    <p class="text-xs text-slate-500 mt-1">Start tracking student wellbeing after a counselling session by logging a new follow-up.</p>
                                    <a href="{{ route('counsellor.follow-ups.create') }}"
                                       class="mt-3 inline-flex items-center px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition">
                                        + Log First Follow-Up
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>