<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Counsellor Dashboard - MindLink</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased h-full bg-[#f4f7fa] text-slate-800">
    <div class="min-h-screen flex" x-data="counsellorDashboard()">
        @include('layouts.navigation')

        <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
            <header class="bg-white border-b border-slate-200/80 sticky top-0 z-30 px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <button
                        type="button"
                        onclick="window.dispatchEvent(new CustomEvent('toggle-sidebar'))"
                        class="lg:hidden p-2 rounded-xl text-slate-500 hover:text-slate-700 hover:bg-slate-100 transition focus:outline-none"
                        aria-label="Toggle Navigation"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">Counsellor Dashboard &amp; Portal</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Manage availability schedules and review incoming student counselling requests.</p>
                    </div>
                </div>
                <div class="flex items-center space-x-3">
    <x-text-size-control />
    <x-tts-control />
    <x-theme-toggle />

    {{-- Notification Dropdown --}}
    <details class="relative">
        <summary class="relative flex items-center justify-center w-10 h-10 rounded-xl text-slate-600 hover:bg-slate-100 cursor-pointer list-none">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11 a6 6 0 00-5-5.9V4a1 1 0 00-2 0v1.1 A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 01-6 0v-1m6 0H9"/>
            </svg>

            @if ($unreadCount > 0)
                <span class="absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-rose-500 text-white text-xs flex items-center justify-center font-bold">
                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                </span>
            @endif
        </summary>

        <div class="absolute right-0 mt-3 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-200 z-50 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900">Notifications</h3>
                <span class="text-xs text-slate-500">{{ $unreadCount }} unread</span>
            </div>

            <div class="max-h-96 overflow-y-auto">
                @forelse ($notifications as $notification)
                    <div class="px-5 py-4 border-b border-slate-100 {{ $notification->unread() ? 'bg-blue-50/60' : 'bg-white' }}">
                        <p class="text-sm font-semibold text-slate-800">
                            {{ $notification->data['title'] ?? 'Notification' }}
                        </p>

                        <p class="mt-1 text-sm text-slate-600">
                            {{ $notification->data['message'] ?? '' }}
                        </p>

                        <p class="mt-2 text-xs text-slate-400">
                            {{ $notification->created_at->diffForHumans() }}
                        </p>

                        @if ($notification->unread())
                            <div class="mt-3 text-right">
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-medium text-slate-500 hover:text-blue-600">
                                        Mark as read
                                    </button>
                                </form>
                            </div>
                        @endif
                    @if(($urgentPendingCount ?? 0) > 0)
                        <div class="bg-rose-50 text-rose-700 border border-rose-200 px-3.5 py-1.5 rounded-full text-xs font-bold shadow-2xs">
                            Urgent Flags: {{ $urgentPendingCount }}
                        </div>
                    @endif
                    <div class="bg-[#e6f5f0] text-[#1c9c8c] border border-[#cdece2] px-4 py-1.5 rounded-full text-xs font-semibold shadow-2xs">
                        Total Requests: {{ $requests->count() }}
                    </div>
                @empty
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm text-slate-500">You're all caught up!</p>
                    </div>
                @endforelse
            </div>

            <div class="px-5 py-3 bg-slate-50 text-center">
                <span class="text-xs text-slate-500">Showing your 5 most recent notifications</span>
            </div>
        </div>
    </details>

    <div class="bg-[#e6f5f0] text-[#1c9c8c] border border-[#cdece2] px-4 py-1.5 rounded-full text-xs font-semibold shadow-2xs">
        Total Requests: {{ $requests->count() }}
    </div>
</div>
            </header>

            <main class="flex-1 p-6 sm:p-8 max-w-7xl w-full mx-auto space-y-8">
                @if ($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-800 px-5 py-3.5 rounded-xl text-sm shadow-sm">
                        <ul class="list-disc pl-5 text-xs space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(session('success'))
                    <div class="bg-teal-50 border border-teal-200 text-teal-800 px-5 py-3.5 rounded-xl text-sm font-medium shadow-sm">
                        {{ session('success') }}
                    </div>
                @endif

                {{-- FRIEND'S FEATURE: AVAILABILITY SCHEDULING MANAGEMENT --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-slate-900 mb-1">My Availability Slots</h3>
                    <p class="text-xs text-slate-500 mb-6">Set the dates and times when students can book appointments with you.</p>

                    <form action="{{ route('counsellor.availability.store') }}" method="POST" class="border border-slate-200 rounded-2xl p-5 mb-6 bg-slate-50/50">
                        @csrf
                        <h4 class="font-semibold text-xs uppercase tracking-wider text-slate-700 mb-4">Add New Availability</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Available Date</label>
                                <input type="date" name="date" min="{{ date('Y-m-d') }}" value="{{ old('date') }}" required class="w-full border border-slate-300 rounded-xl p-3 text-xs bg-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Start Time</label>
                                <input type="time" name="start_time" value="{{ old('start_time') }}" required class="w-full border border-slate-300 rounded-xl p-3 text-xs bg-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1.5">End Time</label>
                                <input type="time" name="end_time" value="{{ old('end_time') }}" required class="w-full border border-slate-300 rounded-xl p-3 text-xs bg-white">
                            </div>
                        </div>
                        <button type="submit" class="bg-slate-900 text-white text-xs font-bold px-5 py-2.5 rounded-xl mt-4 hover:bg-slate-800 transition cursor-pointer">
                            + Add Availability Slot
                        </button>
                    </form>

                    <div class="space-y-3">
                        @forelse ($availabilities ?? [] as $availability)
                            <div class="border border-slate-200 rounded-xl p-4 flex justify-between items-center bg-white">
                                <div>
                                    <p class="font-semibold text-sm text-slate-900">{{ \Carbon\Carbon::parse($availability->date)->format('d M Y') }}</p>
                                    <p class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($availability->time)->format('h:i A') }}</p>
                                </div>
                                <div class="flex items-center space-x-3">
                                    <span class="bg-teal-50 text-teal-700 border border-teal-200 px-3 py-1 rounded-full text-xs font-bold">Available</span>
                                    <form action="{{ route('counsellor.availability.destroy', $availability->id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" onclick="return confirm('Remove this availability slot?')" class="bg-red-50 text-red-700 border border-red-200 text-xs font-bold px-3 py-1.5 rounded-lg hover:bg-red-100 transition cursor-pointer">
                                            Remove
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500 italic">No availability slots added yet.</p>
                        @endforelse
                    </div>
                </div>

                {{-- YOUR FEATURE: STUDENT COUNSELLING REQUESTS & REVIEW TABLE --}}
                <div class="space-y-4">
                    @if(($urgentPendingCount ?? 0) > 0)
                        <div class="bg-rose-50 border border-rose-200 rounded-2xl px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-2xs">
                            <div class="flex items-start gap-3">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-rose-100 text-rose-700 font-bold text-sm shrink-0">!</span>
                                <div>
                                    <p class="text-sm font-bold text-rose-900">
                                        {{ $urgentPendingCount }} {{ $urgentPendingCount === 1 ? 'request' : 'requests' }} flagged for immediate support &amp; help
                                    </p>
                                    <p class="text-xs text-rose-700 mt-0.5">
                                        Flagged requests are prioritized at the top of your queue so you can review urgent student concerns first.
                                    </p>
                                </div>
                            </div>
                            <button type="button"
                                @click="filterStatus = 'Urgent Flagged'"
                                class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer shrink-0">
                                View Flagged Requests
                            </button>
                        </div>
                    @endif

                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                        <h3 class="text-lg font-bold text-slate-900">Student Counselling Requests</h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-for="tab in ['All', 'Urgent Flagged', 'Under Review', 'Approved', 'Declined']">
                                <button type="button"
                                    @click="filterStatus = tab"
                                    :class="filterStatus === tab
                                        ? (tab === 'Urgent Flagged' ? 'bg-rose-600 text-white shadow-sm' : 'bg-slate-900 text-white shadow-sm')
                                        : (tab === 'Urgent Flagged' ? 'bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50')"
                                    class="px-4 py-2 rounded-xl text-xs font-semibold transition cursor-pointer"
                                    x-text="tab">
                                </button>
                            </template>
                        </div>
                    </div>

                    @if($requests->isEmpty())
                        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center space-y-3 shadow-sm">
                            <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto text-2xl">📭</div>
                            <h3 class="text-lg font-bold text-slate-800">No requests found</h3>
                            <p class="text-xs text-slate-500 max-w-sm mx-auto">When students submit requests through the portal, they will appear here instantly for review.</p>
                        </div>
                    @else
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-semibold">
                                            <th class="p-4"># ID</th>
                                            <th class="p-4">Counsellor</th>
                                            <th class="p-4">Concern Summary</th>
                                            <th class="p-4">Urgency Flag</th>
                                            <th class="p-4">Schedule</th>
                                            <th class="p-4">Status</th>
                                            <th class="p-4 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                                        @foreach($requests as $req)
                                            @php
                                                $isUrgent = $req->is_urgent_flagged;
                                                $severityBadge = match ($req->severity_level) {
                                                    'critical' => 'bg-rose-100 text-rose-800 border-rose-300',
                                                    'high' => 'bg-orange-50 text-orange-800 border-orange-200',
                                                    'moderate' => 'bg-amber-50 text-amber-800 border-amber-200',
                                                    default => $isUrgent
                                                        ? 'bg-orange-50 text-orange-800 border-orange-200'
                                                        : 'bg-slate-100 text-slate-600 border-slate-200',
                                                };
                                            @endphp
                                            <tr x-show="filterStatus === 'All' || (filterStatus === 'Urgent Flagged' && {{ $isUrgent ? 'true' : 'false' }}) || filterStatus === '{{ $req->status ?? 'Under Review' }}'"
                                                class="transition {{ $isUrgent && !in_array($req->status, ['Approved', 'Declined', 'Completed', 'Completed & Notified'], true) ? 'bg-rose-50/40 hover:bg-rose-50/70 border-l-4 border-l-rose-500' : 'hover:bg-slate-50/60' }}">
                                                <td class="p-4 font-bold text-slate-900">#{{ $req->request_id }}</td>
                                                <td class="p-4 font-semibold text-teal-700">{{ $req->counsellor_name }}</td>
                                                <td class="p-4 max-w-xs">
                                                    <p class="font-medium text-slate-900 truncate">{{ $req->concern }}</p>
                                                    @if($req->goals)
                                                        <p class="text-xs text-slate-500 truncate">Goals: {{ $req->goals }}</p>
                                                    @endif
                                                    @if($req->flag_reason)
                                                        <p class="text-[11px] {{ $isUrgent ? 'text-rose-700 font-semibold' : 'text-amber-700' }} truncate mt-0.5">{{ $req->flag_reason }}</p>
                                                    @endif
                                                    @if($req->counsellor_notes)
                                                        <p class="text-[11px] text-teal-700 truncate mt-0.5">Note: {{ $req->counsellor_notes }}</p>
                                                    @endif
                                                </td>
                                                <td class="p-4">
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $severityBadge }}">
                                                        @if($isUrgent)
                                                            <span>&#9873;</span>
                                                        @endif
                                                        <span>{{ $req->severity_label }}</span>
                                                    </span>
                                                </td>
                                                <td class="p-4 text-xs space-y-0.5">
                                                    <p class="font-semibold text-slate-800">{{ $req->appointment_date }} at {{ $req->appointment_time }}</p>
                                                    <span class="inline-block bg-slate-100 text-slate-600 px-2 py-0.5 rounded font-medium">{{ $req->appointment_mode }}</span>
                                                </td>
                                                <td class="p-4">
                                                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold border
                                                        {{ $req->status === 'Approved' ? 'bg-teal-50 text-teal-700 border-teal-200' : '' }}
                                                        {{ $req->status === 'Declined' ? 'bg-red-50 text-red-700 border-red-200' : '' }}
                                                        {{ !in_array($req->status, ['Approved', 'Declined']) ? 'bg-amber-50 text-amber-700 border-amber-200' : '' }}">
                                                        {{ $req->status ?? 'Under Review' }}
                                                    </span>
                                                </td>
                                                <td class="p-4 text-right">
                                                    <button type="button" 
                                                        @click="openModal({{ Js::from($req) }})"
                                                        class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2 rounded-xl transition cursor-pointer">
                                                        {{ in_array($req->status, ['Approved', 'Declined']) ? 'View Details' : 'Review & Assess' }}
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </main>
        </div>

        {{-- MODAL COMPONENT FOR YOUR REVIEW SYSTEM --}}
        <div x-show="selectedRequest" 
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto py-8" 
            style="display: none;">
            
            <div @click.away="selectedRequest = null" class="bg-white rounded-3xl border border-slate-200 max-w-lg w-full p-6 space-y-5 shadow-2xl max-h-[90vh] overflow-y-auto my-auto">
                <div class="flex justify-between items-start border-b border-slate-100 pb-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-teal-600">Request #<span x-text="selectedRequest?.request_id"></span></span>
                        <h3 class="text-xl font-bold text-slate-900 mt-0.5">Student Concern Assessment</h3>
                    </div>
                    <button @click="selectedRequest = null" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
                </div>

                <div class="space-y-4 text-sm text-slate-700">
                    <template x-if="selectedRequest?.is_urgent_flagged">
                        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-rose-800">&#9873; Immediate Support Flag</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300" x-text="selectedRequest?.severity_label"></span>
                            </div>
                            <p class="text-xs text-rose-800 leading-relaxed" x-text="selectedRequest?.flag_reason || 'This concern has been flagged for immediate counsellor attention and support.'"></p>
                        </div>
                    </template>

                    <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 space-y-3">
                        <div>
                            <span class="text-xs font-bold uppercase text-slate-400 block">Full Concern Description</span>
                            <p class="text-slate-900 mt-1 whitespace-pre-line" x-text="selectedRequest?.concern"></p>
                        </div>
                        <template x-if="selectedRequest?.goals">
                            <div class="pt-2 border-t border-slate-200/60">
                                <span class="text-xs font-bold uppercase text-slate-400 block">Student Goals</span>
                                <p class="text-slate-800 mt-1 whitespace-pre-line" x-text="selectedRequest?.goals"></p>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs bg-teal-50/50 border border-teal-100 rounded-xl p-3.5">
                        <div>
                            <span class="text-slate-400 font-semibold uppercase block">Requested Slot</span>
                            <span class="font-bold text-slate-800" x-text="selectedRequest?.appointment_date + ' • ' + selectedRequest?.appointment_time"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 font-semibold uppercase block">Session Mode</span>
                            <span class="font-bold text-teal-700" x-text="selectedRequest?.appointment_mode"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                            Condition Severity Level
                        </label>
                        <select
                            x-model="severityLevel"
                            :disabled="isFinalized()"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 bg-white focus:ring-2 focus:ring-teal-600 disabled:bg-slate-100 disabled:text-slate-500">
                            <option value="normal">Standard</option>
                            <option value="moderate">Moderate Concern</option>
                            <option value="high">High Urgency • Priority Flag</option>
                            <option value="critical">Critical • Immediate Support</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                            Counsellor Assessment / Referral Notes
                            <span class="text-slate-400 normal-case font-normal">(Required if declining)</span>
                        </label>
                        <textarea rows="3"
                            x-model="notes"
                            @input="modalError = ''"
                            :disabled="isFinalized()"
                            class="w-full rounded-xl border border-slate-300 p-3 text-xs text-slate-800 focus:ring-2 focus:ring-teal-600 disabled:bg-slate-100 disabled:text-slate-500"
                            placeholder="Write session preparation notes or referral instructions for the student..."></textarea>
                        <p x-show="modalError" x-text="modalError" class="text-xs font-semibold text-red-600 mt-2 bg-red-50 border border-red-200 px-3 py-2 rounded-lg"></p>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <template x-if="isFinalized()">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-semibold text-slate-500">Status finalized as <strong x-text="selectedRequest?.status"></strong>.</span>
                            <button type="button" @click="selectedRequest = null" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-semibold">Close</button>
                        </div>
                    </template>

                    <template x-if="!isFinalized()">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 mb-3">Determine Next Steps:</p>
                            <div class="flex items-center justify-end space-x-3">
                                <form x-ref="declineForm" :action="'/counsellor/requests/' + selectedRequest?.request_id + '/status'" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="Declined">
                                    <input type="hidden" name="counsellor_notes" :value="notes">
                                    <input type="hidden" name="severity_level" :value="severityLevel">
                                    <button type="button" @click="submitDecline()" class="px-4 py-2.5 rounded-xl border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 text-xs font-bold transition cursor-pointer">
                                        Decline / Refer
                                    </button>
                                </form>

                                <form :action="'/counsellor/requests/' + selectedRequest?.request_id + '/status'" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="Approved">
                                    <input type="hidden" name="counsellor_notes" :value="notes">
                                    <input type="hidden" name="severity_level" :value="severityLevel">
                                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                                        Approve & Confirm Session
                                    </button>
                                </form>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <script>
        function counsellorDashboard() {
            return {
                filterStatus: 'All',
                selectedRequest: null,
                notes: '',
                severityLevel: 'normal',
                modalError: '',

                openModal(req) {
                    this.selectedRequest = req;
                    this.notes = req.counsellor_notes || '';
                    this.severityLevel = req.severity_level || (req.is_urgent_flagged ? 'high' : 'normal');
                    this.modalError = '';
                },

                isFinalized() {
                    return ['Approved', 'Declined'].includes(this.selectedRequest?.status);
                },

                submitDecline() {
                    if (!this.notes.trim()) {
                        this.modalError = 'Please provide assessment or referral notes before declining a request.';
                        return;
                    }
                    this.$refs.declineForm.submit();
                }
            }
        }
    </script>
</body>
</html>