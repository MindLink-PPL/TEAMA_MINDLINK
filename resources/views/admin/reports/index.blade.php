<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Generate &amp; Export Reports
        </h1>
    </x-slot>

    @php
        $meta = $report['meta'];
        $exportQuery = [
            'topic' => $meta['topic'],
            'period' => $meta['period'],
            'sub_org' => $meta['sub_org'],
        ];
    @endphp

    <div class="space-y-6">
        <!-- Header & Action Buttons -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 print:hidden">
            <div>
                <h2 class="text-2xl font-bold text-[#0f2a4a] tracking-tight">Platform activity report builder</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Configure topic-focused summaries with charts and export them as PDF or CSV for Telkom University stakeholders and auditing.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('admin.reports.pdf', $exportQuery) }}"
                   class="px-4 py-2.5 rounded-xl bg-[#0f2a4a] hover:bg-slate-800 text-white text-xs font-bold transition shadow-2xs inline-flex items-center gap-2">
                    <span>Download PDF Report</span>
                </a>
                <a href="{{ route('admin.reports.csv', $exportQuery) }}"
                   class="px-4 py-2.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold transition shadow-2xs inline-flex items-center gap-2">
                    <span>Export CSV</span>
                </a>
                <button type="button"
                        onclick="window.print()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#0f2a4a] text-xs font-bold transition shadow-2xs cursor-pointer">
                    Print View
                </button>
            </div>
        </div>

        <!-- Report Configuration Form -->
        <form method="GET" action="{{ route('admin.reports.index') }}" class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs print:hidden">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="report_topic" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Report Topic</label>
                    <select id="report_topic" name="topic" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-xs sm:text-sm text-[#0f2a4a] font-medium focus:ring-[#1c9c8c] focus:border-[#1c9c8c]">
                        @foreach($topics as $key => $label)
                            <option value="{{ $key }}" {{ $meta['topic'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="report_period" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Reporting Period</label>
                    <select id="report_period" name="period" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-xs sm:text-sm text-[#0f2a4a] font-medium focus:ring-[#1c9c8c] focus:border-[#1c9c8c]">
                        @foreach($periods as $key => $label)
                            <option value="{{ $key }}" {{ $meta['period'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="report_sub_org" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Prepared For (Unit / Org)</label>
                    <input id="report_sub_org"
                           type="text"
                           name="sub_org"
                           maxlength="100"
                           value="{{ request('sub_org', $meta['sub_org']) }}"
                           placeholder="e.g. Telkom University BK Unit"
                           class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-xs sm:text-sm text-[#0f2a4a] font-medium focus:ring-[#1c9c8c] focus:border-[#1c9c8c]">
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-[#0f2a4a] hover:bg-slate-800 text-white text-xs sm:text-sm font-bold rounded-xl transition shadow-2xs cursor-pointer">
                        Generate Preview
                    </button>
                    <a href="{{ route('admin.reports.index') }}" class="px-3.5 py-2.5 border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold rounded-xl transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <!-- Printable / Exportable Report Sheet Preview -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
            <!-- Report Banner -->
            <div class="bg-[#0f2a4a] text-white p-6 sm:p-8 space-y-2">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-teal-300">Official Anonymized Operational Report</span>
                    <span class="text-xs text-slate-300">Generated {{ $meta['generated_at'] }}</span>
                </div>
                <h3 class="text-2xl font-extrabold tracking-tight">{{ $meta['title'] }}</h3>
                <p class="text-sm text-teal-100 font-medium">{{ $meta['topic_label'] }}</p>
                <div class="pt-2 flex flex-wrap gap-4 text-xs text-slate-300">
                    <span><strong>Period:</strong> {{ $meta['period_label'] }}</span>
                    <span><strong>Prepared for:</strong> {{ $meta['sub_org'] }}</span>
                </div>
            </div>

            <div class="p-6 sm:p-8 space-y-8">
                <!-- Privacy Notice -->
                <div class="bg-[#e6f5f0] border border-[#cdece2] text-[#0f766e] px-4 py-3 rounded-xl text-xs font-semibold">
                    Privacy Guarantee: {{ $meta['privacy_notice'] }}
                </div>

                <!-- Highlight KPI Cards -->
                @if(!empty($report['highlights']))
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach($report['highlights'] as $card)
                            <div class="p-5 rounded-2xl bg-[#f8fafc] border border-slate-200/80 space-y-1.5">
                                <div class="text-xs font-semibold text-slate-500">{{ $card['label'] }}</div>
                                <div class="text-3xl font-extrabold text-[#0f2a4a]">{{ $card['value'] }}</div>
                                <div class="text-[11px] text-slate-500">{{ $card['detail'] }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Visual Charts -->
                @if(!empty($report['charts']))
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        @foreach($report['charts'] as $chart)
                            <div class="p-6 rounded-2xl border border-slate-200/90 bg-white space-y-4">
                                <div>
                                    <h4 class="text-base font-bold text-[#0f2a4a]">{{ $chart['title'] }}</h4>
                                    @if(!empty($chart['subtitle']))
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $chart['subtitle'] }}</p>
                                    @endif
                                </div>

                                <div class="space-y-3">
                                    @foreach($chart['items'] as $bar)
                                        <div class="space-y-1 text-xs">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-semibold text-slate-700">{{ $bar['label'] }}</span>
                                                <span class="font-bold text-[#0f2a4a]">{{ $bar['display_value'] }}</span>
                                            </div>
                                            <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden">
                                                <div class="h-full rounded-full bg-[#14b8a6]" style="width: {{ max(0, min(100, (int) $bar['pct'])) }}%;"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Summary Breakdown Tables -->
                @foreach($report['tables'] as $table)
                    <div class="rounded-2xl border border-slate-200/90 overflow-hidden">
                        <div class="bg-[#f8fafc] px-5 py-3.5 border-b border-slate-200">
                            <h4 class="text-sm font-bold text-[#0f2a4a]">{{ $table['title'] }}</h4>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-semibold">
                                        @foreach($table['headers'] as $header)
                                            <th class="py-3 px-5">{{ $header }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700">
                                    @foreach($table['rows'] as $row)
                                        <tr class="hover:bg-slate-50/70">
                                            @foreach($row as $cellIndex => $cell)
                                                <td class="py-3 px-5 text-xs {{ $cellIndex === 0 ? 'font-bold text-[#0f2a4a]' : 'text-slate-600' }}">{{ $cell }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
