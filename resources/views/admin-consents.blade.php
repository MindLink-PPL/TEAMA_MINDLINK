<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Informed Consent Management
        </h1>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 font-medium">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-xl font-bold text-[#0f2a4a]">Student Consent Records</h2>
                    <p class="text-xs text-slate-500 mt-1">View, update, and revoke student informed consent records to maintain compliance and accurate records.</p>
                </div>

                {{-- Filter by status --}}
                <form method="GET" action="{{ route('admin.consents.index') }}" class="flex items-center gap-2">
                    <select name="status" onchange="this.form.submit()" class="rounded-xl border-slate-300 text-xs font-medium text-slate-700 focus:ring-teal-500 focus:border-teal-500">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="withdrawn" {{ request('status') === 'withdrawn' ? 'selected' : '' }}>Withdrawn</option>
                        <option value="revoked" {{ request('status') === 'revoked' ? 'selected' : '' }}>Revoked</option>
                    </select>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-[#f8fafc] border-b border-slate-200 text-slate-600 text-xs font-semibold uppercase tracking-wider">
                            <th class="py-3 px-4">ID</th>
                            <th class="py-3 px-4">Student</th>
                            <th class="py-3 px-4">Policy Version</th>
                            <th class="py-3 px-4">Consent Status</th>
                            <th class="py-3 px-4">Timestamp</th>
                            <th class="py-3 px-4">Admin Notes</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($consents as $consent)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3 px-4 font-semibold text-[#0f2a4a]">{{ $consent->id }}</td>
                            <td class="py-3 px-4 font-medium">{{ $consent->student_id ?? 'N/A' }}</td>
                            <td class="py-3 px-4 text-xs font-mono text-slate-600">{{ $consent->policy_version }}</td>
                            <td class="py-3 px-4">
                                @if($consent->status === 'active')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#e6f5f0] text-[#1c9c8c]">Active</span>
                                @elseif($consent->status === 'withdrawn')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700">Withdrawn</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-600">Revoked</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-500">
                                @if($consent->status === 'revoked' && $consent->revoked_at)
                                    Revoked: {{ $consent->revoked_at->format('d M Y H:i') }}
                                @elseif($consent->status === 'withdrawn' && $consent->withdrawn_at)
                                    Withdrawn: {{ $consent->withdrawn_at->format('d M Y H:i') }}
                                @else
                                    Agreed: {{ optional($consent->agreed_at)->format('d M Y H:i') ?? '-' }}
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-500 max-w-xs truncate">
                                {{ $consent->admin_notes ?? '-' }}
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <button type="button"
                                            onclick="openEditModal({{ $consent->id }}, '{{ $consent->status }}', '{{ e($consent->policy_version) }}', '{{ e($consent->admin_notes ?? '') }}')"
                                            class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-semibold transition cursor-pointer">
                                        Update
                                    </button>

                                    @if($consent->status !== 'revoked')
                                        <form action="{{ route('admin.consents.revoke', $consent->id) }}" method="POST" onsubmit="return confirm('Revoke informed consent for record #{{ $consent->id }}?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition cursor-pointer">
                                                Revoke
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-8 px-4 text-center text-xs text-slate-400">
                                No informed consent records found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Edit / Update Consent Modal --}}
    <div id="editConsentModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-[#0f2a4a]">Update Consent Record #<span id="modalConsentId"></span></h3>
                <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
            </div>

            <form id="editConsentForm" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Consent Status</label>
                    <select name="status" id="modalStatus" class="w-full rounded-xl border-slate-300 text-sm focus:ring-teal-500 focus:border-teal-500">
                        <option value="active">Active</option>
                        <option value="withdrawn">Withdrawn</option>
                        <option value="revoked">Revoked</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Policy Version</label>
                    <input type="text" name="policy_version" id="modalPolicyVersion" required
                           class="w-full rounded-xl border-slate-300 text-sm focus:ring-teal-500 focus:border-teal-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Admin Notes (Audit Reason)</label>
                    <textarea name="admin_notes" id="modalAdminNotes" rows="3" placeholder="Optional note explaining this update or revocation..."
                              class="w-full rounded-xl border-slate-300 text-sm focus:ring-teal-500 focus:border-teal-500"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, status, policyVersion, adminNotes) {
            document.getElementById('modalConsentId').textContent = id;
            document.getElementById('editConsentForm').action = '/admin/consents/' + id;
            document.getElementById('modalStatus').value = status;
            document.getElementById('modalPolicyVersion').value = policyVersion;
            document.getElementById('modalAdminNotes').value = adminNotes;
            document.getElementById('editConsentModal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('editConsentModal').classList.add('hidden');
        }
    </script>
</x-app-layout>
