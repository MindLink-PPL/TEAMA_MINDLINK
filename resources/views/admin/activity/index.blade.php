<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Anonymized Counselling Activity
        </h1>
    </x-slot>

    <div class="space-y-6">
        <!-- Header & Privacy Assurance -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-[#0f2a4a] tracking-tight">Service usage &amp; operational summary</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Monitor first-time vs follow-up counselling traffic, completion rates, and cancellation trends without exposing student identities or private notes.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-[#ecfdf5] text-[#059669] border border-[#a7f3d0]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span>
                    Anonymized Data Only
                </span>
                <a href="{{ route('admin.reports.index', ['topic' => 'counselling_activity', 'period' => $filters['period']]) }}" class="px-3.5 py-2 rounded-xl bg-[#0f2a4a] hover:bg-slate-800 text-white text-xs font-bold transition shadow-2xs">
                    Export Report &rarr;
                </a>
                <a href="{{ route('dashboard') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-[#0f2a4a] hover:bg-slate-50 transition shadow-2xs">
                    &larr; Overview
                </a>
            </div>
        </div>

        <!-- Privacy Boundary Banner -->
        <div class="bg-[#0f2a4a] text-white rounded-2xl p-5 shadow-2xs border border-[#1b3d66] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#f59e0b]">Privacy Boundary Enforced</span>
                <p class="text-xs text-slate-200 mt-1 leading-relaxed">
                    Student names, emails, student IDs, concern descriptions, and confidential counsellor session notes are strictly excluded from all administrative analytics.
                </p>
            </div>
            <span class="shrink-0 px-3 py-1.5 rounded-xl bg-[#1b3d66] text-teal-300 text-[11px] font-bold">
                UU PDP Compliant
            </span>
        </div>

        <!-- Filter Controls -->
        <form method="GET" action="{{ route('admin.activity.index') }}" class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="filter_period" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Reporting Period</label>
                    <select id="filter_period" name="period" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-xs sm:text-sm text-[#0f2a4a] font-medium focus:ring-[#1c9c8c] focus:border-[#1c9c8c]">
                        <option value="all" {{ $filters['period'] === 'all' ? 'selected' : '' }}>All Recorded Activity</option>
                        <option value="7d" {{ $filters['period'] === '7d' ? 'selected' : '' }}>Last 7 Days</option>
                        <option value="30d" {{ $filters['period'] === '30d' ? 'selected' : '' }}>Last 30 Days</option>
                        <option value="90d" {{ $filters['period'] === '90d' ? 'selected' : '' }}>Last 90 Days</option>
                    </select>
                </div>

                <div>
                    <label for="filter_mode" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Session Mode</label>
                    <select id="filter_mode" name="mode" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-xs sm:text-sm text-[#0f2a4a] font-medium focus:ring-[#1c9c8c] focus:border-[#1c9c8c]">
                        <option value="all" {{ $filters['mode'] === 'all' ? 'selected' : '' }}>All Formats</option>
                        <option value="In person" {{ $filters['mode'] === 'In person' ? 'selected' : '' }}>In person</option>
                        <option value="Online" {{ $filters['mode'] === 'Online' ? 'selected' : '' }}>Online</option>
                    </select>
                </div>

                <div>
                    <label for="filter_request_type" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Request Type</label>
                    <select id="filter_request_type" name="request_type" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-xs sm:text-sm text-[#0f2a4a] font-medium focus:ring-[#1c9c8c] focus:border-[#1c9c8c]">
                        <option value="all" {{ $filters['request_type'] === 'all' ? 'selected' : '' }}>First-time &amp; Follow-up</option>
                        <option value="first_time" {{ $filters['request_type'] === 'first_time' ? 'selected' : '' }}>First-time Only</option>
                        <option value="follow_up" {{ $filters['request_type'] === 'follow_up' ? 'selected' : '' }}>Follow-up Only</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-[#0f2a4a] hover:bg-slate-800 text-white text-xs sm:text-sm font-bold rounded-xl transition shadow-2xs cursor-pointer">
                        Apply Filters
                    </button>
                    <a href="{{ route('admin.activity.index') }}" class="px-3.5 py-2.5 border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold rounded-xl transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="text-xs font-medium text-slate-500">Total counselling requests</div>
                    <div class="text-4xl font-extrabold text-[#0f2a4a] mt-2">{{ $kpis['total_requests'] }}</div>
                </div>
                <div class="text-xs text-slate-500 mt-4">
                    {{ $kpis['first_time_count'] }} First-time ({{ $kpis['first_time_rate'] }}%) &bull;
                    {{ $kpis['follow_up_count'] }} Follow-up ({{ $kpis['follow_up_rate'] }}%)
                </div>
            </div>

            <div class="p-6 rounded-2xl bg-[#ebf8f3] border border-[#bbf7d0] shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="text-xs font-medium text-slate-600">Finished session rate</div>
                    <div class="text-4xl font-extrabold text-[#059669] mt-2">{{ $kpis['completion_rate'] }}%</div>
                </div>
                <div class="text-xs text-slate-600 mt-4">
                    {{ $kpis['completed_count'] }} completed &bull; {{ $kpis['active_pending_count'] }} active/pending
                </div>
            </div>

            <div class="p-6 rounded-2xl bg-[#fef4ea] border border-[#fed7aa] shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="text-xs font-medium text-slate-600">Cancellation rate</div>
                    <div class="text-4xl font-extrabold text-[#ea580c] mt-2">{{ $kpis['cancellation_rate'] }}%</div>
                </div>
                <div class="text-xs text-[#9a3412] mt-4">
                    {{ $kpis['cancelled_count'] }} cancelled &bull; {{ $kpis['declined_count'] }} declined ({{ $kpis['declined_rate'] }}%)
                </div>
            </div>

            <div class="p-6 rounded-2xl bg-rose-50/70 border border-rose-200 shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="text-xs font-medium text-rose-800">High-urgency demand</div>
                    <div class="text-4xl font-extrabold text-rose-700 mt-2">{{ $kpis['urgent_rate'] }}%</div>
                </div>
                <div class="text-xs text-rose-700 mt-4">
                    {{ $kpis['urgent_flagged_count'] }} aggregate urgent-flagged requests
                </div>
            </div>
        </div>

        <!-- Weekly Trend & Breakdown Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Weekly Traffic Trend -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-[#0f2a4a]">Weekly anonymized request volume</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Last 5 weeks of aggregate request traffic (completed and cancelled counts included).</p>
                    </div>
                    <span class="text-xs font-semibold text-[#1c9c8c] bg-[#e6f5f0] px-3 py-1 rounded-full self-start">
                        5-Week Window
                    </span>
                </div>

                <div class="bg-[#f8fafc] rounded-xl p-6 sm:p-8 flex items-end justify-around h-64 border border-slate-100">
                    @foreach($weeklyTrend as $week)
                        <div class="flex flex-col items-center gap-1.5 h-full justify-end">
                            <span class="text-xs font-bold text-[#0f2a4a]">{{ $week['total'] }}</span>
                            <div class="w-10 sm:w-12 bg-[#14b8a6] hover:bg-[#0d9488] transition-all rounded-lg" style="height: {{ $week['height_pct'] }}%;"></div>
                            <span class="text-xs font-bold text-slate-600 mt-1">{{ $week['label'] }}</span>
                            <span class="text-[10px] text-slate-400 hidden sm:inline">{{ $week['range'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-1">
                    @foreach($weeklyTrend as $week)
                        <div class="p-2.5 rounded-xl bg-[#f8fafc] border border-slate-100 text-[11px] text-center">
                            <div class="font-bold text-[#0f2a4a]">{{ $week['label'] }} ({{ $week['range'] }})</div>
                            <div class="text-slate-500 mt-0.5">{{ $week['completed'] }} done &bull; {{ $week['cancelled'] }} canc.</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Status, Mode & Severity Distributions -->
            <div class="space-y-6">
                <!-- Status Distribution -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-3.5">
                    <h3 class="text-base font-bold text-[#0f2a4a]">Status breakdown</h3>
                    @foreach($statusBreakdown as $item)
                        @php
                            $barClass = match ($item['tone']) {
                                'teal' => 'bg-[#1c9c8c]',
                                'emerald' => 'bg-emerald-500',
                                'amber' => 'bg-amber-400',
                                'orange' => 'bg-orange-500',
                                default => 'bg-rose-500',
                            };
                        @endphp
                        <div class="space-y-1 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-slate-700">{{ $item['label'] }}</span>
                                <span class="text-slate-500 font-bold">{{ $item['count'] }} ({{ $item['rate'] }}%)</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $item['rate'] }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Session Mode & Severity Split -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-4">
                    <div>
                        <h3 class="text-base font-bold text-[#0f2a4a] mb-2.5">Session format</h3>
                        <div class="grid grid-cols-2 gap-3">
                            @foreach($modeBreakdown as $modeItem)
                                <div class="p-3 rounded-xl bg-[#f8fafc] border border-slate-200/80 text-xs">
                                    <div class="text-slate-500 font-medium">{{ $modeItem['label'] }}</div>
                                    <div class="text-lg font-extrabold text-[#0f2a4a] mt-0.5">{{ $modeItem['count'] }}</div>
                                    <div class="text-[11px] text-[#1c9c8c] font-semibold">{{ $modeItem['rate'] }}%</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Aggregate severity tiers</h4>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            @foreach($severityBreakdown as $sev)
                                <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-[#f8fafc] border border-slate-100">
                                    <span class="text-slate-600 font-medium">{{ $sev['label'] }}</span>
                                    <span class="font-bold text-[#0f2a4a]">{{ $sev['count'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Anonymized Operational Activity Table -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-[#0f2a4a]">Anonymized counselling request activity</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        One-way anonymized case references only. Student identities and concern descriptions are never stored or rendered in this view.
                    </p>
                </div>
                <span class="text-xs font-semibold text-slate-500">
                    Showing {{ count($anonymizedRecords) }} latest {{ count($anonymizedRecords) === 1 ? 'record' : 'records' }}
                </span>
            </div>

            @if(empty($anonymizedRecords))
                <div class="p-10 text-center space-y-2">
                    <div class="text-base font-bold text-[#0f2a4a]">No counselling activity matches the selected filters</div>
                    <p class="text-xs text-slate-500">Try clearing or widening the reporting period or session mode filter.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#f8fafc] border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-semibold">
                                <th class="py-3.5 px-5">Anonymized Ref</th>
                                <th class="py-3.5 px-5">Request Type</th>
                                <th class="py-3.5 px-5">Session Mode</th>
                                <th class="py-3.5 px-5">Severity Tier</th>
                                <th class="py-3.5 px-5">Status</th>
                                <th class="py-3.5 px-5 text-right">Recorded Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach($anonymizedRecords as $record)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="py-3.5 px-5 font-mono text-xs font-bold text-[#0f2a4a]">{{ $record['anonymized_ref'] }}</td>
                                    <td class="py-3.5 px-5 text-xs">
                                        <span class="px-2.5 py-1 rounded-full font-semibold {{ $record['request_type'] === 'Follow-up' ? 'bg-indigo-50 text-indigo-700' : 'bg-[#e6f5f0] text-[#1c9c8c]' }}">
                                            {{ $record['request_type'] }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-5 text-xs font-medium text-slate-600">{{ $record['session_mode'] }}</td>
                                    <td class="py-3.5 px-5 text-xs">
                                        <span class="px-2.5 py-1 rounded-full font-semibold {{ in_array($record['severity_tier'], ['Critical', 'High Urgency'], true) ? 'bg-rose-50 text-rose-700' : ($record['severity_tier'] === 'Moderate' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                            {{ $record['severity_tier'] }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-5 text-xs">
                                        <span class="px-2.5 py-1 rounded-full font-semibold {{ $record['status'] === 'Completed' || $record['status'] === 'Approved' ? 'bg-[#e6f5f0] text-[#1c9c8c]' : ($record['status'] === 'Cancelled' || $record['status'] === 'Declined' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                            {{ $record['status'] }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-5 text-xs text-slate-500 text-right">{{ $record['activity_date'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
