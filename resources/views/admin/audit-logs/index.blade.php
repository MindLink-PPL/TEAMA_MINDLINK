<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Data-Access Audit Logs
        </h1>
    </x-slot>

    @php
        $exportQuery = array_filter([
            'outcome' => $filters['outcome'] !== 'all' ? $filters['outcome'] : null,
            'actor_role' => $filters['actor_role'] !== 'all' ? $filters['actor_role'] : null,
            'period' => $filters['period'] !== 'all' ? $filters['period'] : null,
            'search' => $filters['search'] !== '' ? $filters['search'] : null,
        ]);
    @endphp

    <div class="space-y-6">
        <!-- Header & Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-[#0f2a4a] tracking-tight">Sensitive data access monitoring</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Review who accessed counselling records, consent logs, certificates, and reports—plus any blocked unauthorized attempts.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.audit-logs.csv', $exportQuery) }}"
                   class="px-4 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold transition shadow-2xs">
                    Export Audit CSV
                </a>
                <a href="{{ route('dashboard') }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-[#0f2a4a] hover:bg-slate-50 transition shadow-2xs">
                    &larr; Overview
                </a>
            </div>
        </div>

        <!-- Privacy Assurance Banner -->
        <div class="bg-[#0f2a4a] text-white rounded-2xl p-5 shadow-2xs border border-[#1b3d66] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#f59e0b]">Audit Integrity &amp; Privacy</span>
                <p class="text-xs text-slate-200 mt-1 leading-relaxed">
                    Audit logs record metadata (actor, role, action, resource reference, timestamp, and outcome) without ever storing student concern descriptions or clinical session notes.
                </p>
            </div>
            <span class="shrink-0 px-3 py-1.5 rounded-xl bg-[#1b3d66] text-teal-300 text-[11px] font-bold">
                UU PDP Compliant
            </span>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs">
                <div class="text-xs font-medium text-slate-500">Logged access events</div>
                <div class="text-4xl font-extrabold text-[#0f2a4a] mt-2">{{ $kpis['total_events'] }}</div>
                <div class="text-xs text-slate-500 mt-3">Matching current filters</div>
            </div>

            <div class="p-6 rounded-2xl bg-[#ebf8f3] border border-[#bbf7d0] shadow-2xs">
                <div class="text-xs font-medium text-slate-600">Authorized accesses</div>
                <div class="text-4xl font-extrabold text-[#059669] mt-2">{{ $kpis['allowed_count'] }}</div>
                <div class="text-xs text-slate-600 mt-3">Verified role clearance</div>
            </div>

            <div class="p-6 rounded-2xl bg-rose-50/80 border border-rose-200 shadow-2xs">
                <div class="text-xs font-medium text-rose-800">Denied / blocked attempts</div>
                <div class="text-4xl font-extrabold text-rose-700 mt-2">{{ $kpis['denied_count'] }}</div>
                <div class="text-xs text-rose-700 mt-3">Unauthorized or invalid requests</div>
            </div>

            <div class="p-6 rounded-2xl bg-[#fef4ea] border border-[#fed7aa] shadow-2xs">
                <div class="text-xs font-medium text-slate-600">Distinct actors</div>
                <div class="text-4xl font-extrabold text-[#ea580c] mt-2">{{ $kpis['unique_actors'] }}</div>
                <div class="text-xs text-[#9a3412] mt-3">Authenticated users recorded</div>
            </div>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div>
                    <label for="audit_outcome" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Outcome</label>
                    <select id="audit_outcome" name="outcome" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-xs sm:text-sm text-[#0f2a4a] font-medium focus:ring-[#1c9c8c] focus:border-[#1c9c8c]">
                        <option value="all" {{ $filters['outcome'] === 'all' ? 'selected' : '' }}>All Outcomes</option>
                        <option value="allowed" {{ $filters['outcome'] === 'allowed' ? 'selected' : '' }}>Allowed</option>
                        <option value="denied" {{ $filters['outcome'] === 'denied' ? 'selected' : '' }}>Denied / Blocked</option>
                    </select>
                </div>

                <div>
                    <label for="audit_role" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Actor Role</label>
                    <select id="audit_role" name="actor_role" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-xs sm:text-sm text-[#0f2a4a] font-medium focus:ring-[#1c9c8c] focus:border-[#1c9c8c]">
                        <option value="all" {{ $filters['actor_role'] === 'all' ? 'selected' : '' }}>All Roles</option>
                        <option value="admin" {{ $filters['actor_role'] === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="counsellor" {{ $filters['actor_role'] === 'counsellor' ? 'selected' : '' }}>Counsellor</option>
                        <option value="student" {{ $filters['actor_role'] === 'student' ? 'selected' : '' }}>Student</option>
                        <option value="guest" {{ $filters['actor_role'] === 'guest' ? 'selected' : '' }}>Guest</option>
                    </select>
                </div>

                <div>
                    <label for="audit_period" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Timeframe</label>
                    <select id="audit_period" name="period" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-xs sm:text-sm text-[#0f2a4a] font-medium focus:ring-[#1c9c8c] focus:border-[#1c9c8c]">
                        <option value="all" {{ $filters['period'] === 'all' ? 'selected' : '' }}>All Time</option>
                        <option value="24h" {{ $filters['period'] === '24h' ? 'selected' : '' }}>Last 24 Hours</option>
                        <option value="7d" {{ $filters['period'] === '7d' ? 'selected' : '' }}>Last 7 Days</option>
                        <option value="30d" {{ $filters['period'] === '30d' ? 'selected' : '' }}>Last 30 Days</option>
                    </select>
                </div>

                <div>
                    <label for="audit_search" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Search</label>
                    <input id="audit_search"
                           type="text"
                           name="search"
                           value="{{ $filters['search'] }}"
                           placeholder="Actor, action, resource..."
                           class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-xs sm:text-sm text-[#0f2a4a] font-medium focus:ring-[#1c9c8c] focus:border-[#1c9c8c]">
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-[#0f2a4a] hover:bg-slate-800 text-white text-xs sm:text-sm font-bold rounded-xl transition shadow-2xs cursor-pointer">
                        Filter Logs
                    </button>
                    <a href="{{ route('admin.audit-logs.index') }}" class="px-3.5 py-2.5 border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold rounded-xl transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <!-- Audit Log Table -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
            @if($logs->isEmpty())
                <div class="p-10 text-center space-y-2">
                    <div class="text-base font-bold text-[#0f2a4a]">No audit log entries found</div>
                    <p class="text-xs text-slate-500">Sensitive data access events will appear here automatically as users interact with protected resources.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#f8fafc] border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-semibold">
                                <th class="py-3.5 px-5">Timestamp</th>
                                <th class="py-3.5 px-5">Actor &amp; Role</th>
                                <th class="py-3.5 px-5">Action &amp; Context</th>
                                <th class="py-3.5 px-5">Resource</th>
                                <th class="py-3.5 px-5">Outcome</th>
                                <th class="py-3.5 px-5 text-right">IP Address</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach($logs as $log)
                                <tr class="transition {{ $log->outcome === 'denied' ? 'bg-rose-50/40 hover:bg-rose-50/70' : 'hover:bg-slate-50/70' }}">
                                    <td class="py-3.5 px-5 text-xs text-slate-600 whitespace-nowrap">
                                        {{ $log->accessed_at?->format('d M Y, H:i:s') ?? '—' }}
                                    </td>
                                    <td class="py-3.5 px-5 text-xs">
                                        <div class="font-bold text-[#0f2a4a]">{{ $log->actor_label ?? 'System' }}</div>
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 uppercase">
                                            {{ $log->actor_role ?? 'unknown' }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-5 text-xs max-w-xs">
                                        <div class="font-mono font-bold text-[#0f2a4a]">{{ $log->action }}</div>
                                        @if($log->context_summary)
                                            <div class="text-slate-500 mt-0.5">{{ $log->context_summary }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-5 text-xs">
                                        <div class="font-semibold text-slate-800">{{ $log->resource_type }}</div>
                                        @if($log->resource_ref)
                                            <span class="font-mono text-[11px] text-slate-500">{{ $log->resource_ref }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-5 text-xs">
                                        <span class="px-2.5 py-1 rounded-full font-bold {{ $log->outcome === 'denied' ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-[#e6f5f0] text-[#1c9c8c]' }}">
                                            {{ strtoupper($log->outcome) }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-5 text-xs font-mono text-slate-500 text-right">
                                        {{ $log->ip_address ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($logs->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
