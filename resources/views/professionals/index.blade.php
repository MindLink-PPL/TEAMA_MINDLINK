<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            External Professional Directory
        </h1>
    </x-slot>

    <div class="space-y-6" x-data="{ showAdd: {{ $errors->any() ? 'true' : 'false' }}, editing: null }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">Manage referral partners</h2>
                <p class="text-sm text-slate-500 mt-0.5">Keep external mental health professional contact details accurate and updated.</p>
            </div>
            <button
                type="button"
                dusk="add-professional-btn"
                @click="showAdd = !showAdd; editing = null"
                class="px-4 py-2.5 bg-[#0d9488] hover:bg-[#0f766e] text-white text-xs font-bold rounded-xl shadow-2xs transition cursor-pointer"
            >
                + Add Professional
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

        <!-- Add Professional Form -->
        <div x-show="showAdd" x-cloak class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs">
            <h3 class="text-base font-bold text-[#0f2a4a] mb-4">Add External Professional</h3>
            <form method="POST" action="{{ route('admin.professionals.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Full Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Specialization</label>
                    <input type="text" name="specialization" value="{{ old('specialization') }}" required class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Phone Number</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Clinic / Practice Address</label>
                    <input type="text" name="clinic_address" value="{{ old('clinic_address') }}" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 text-sm">
                </div>
                <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                    <button type="button" @click="showAdd = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="submit" dusk="save-professional-btn" class="px-5 py-2 rounded-xl bg-[#0d9488] hover:bg-[#0f766e] text-white text-xs font-bold cursor-pointer">Save</button>
                </div>
            </form>
        </div>

        <!-- Edit Modal -->
        <div x-show="editing" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="editing = null" class="bg-white rounded-3xl border border-slate-200 max-w-lg w-full p-6 shadow-2xl space-y-4">
                <h3 class="text-lg font-bold text-[#0f2a4a]">Edit Professional Information</h3>
                <form :action="'/admin/professionals/' + editing?.id" method="POST" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name</label>
                        <input type="text" name="name" x-model="editing.name" required class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Specialization</label>
                        <input type="text" name="specialization" x-model="editing.specialization" required class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Email</label>
                            <input type="email" name="email" x-model="editing.email" required class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Phone</label>
                            <input type="text" name="phone" x-model="editing.phone" required class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Clinic Address</label>
                        <input type="text" name="clinic_address" x-model="editing.clinic_address" class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="editing = null" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600">Cancel</button>
                        <button type="submit" dusk="save-changes-btn" class="px-5 py-2 rounded-xl bg-[#0d9488] hover:bg-[#0f766e] text-white text-xs font-bold cursor-pointer">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Directory Table -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8fafc] border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-semibold">
                            <th class="p-4">Name</th>
                            <th class="p-4">Specialization</th>
                            <th class="p-4">Contact</th>
                            <th class="p-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($professionals as $prof)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-4 font-bold text-[#0f2a4a]">{{ $prof->name }}</td>
                                <td class="p-4 text-slate-600">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#e6f5f0] text-[#1c9c8c]">
                                        {{ $prof->specialization }}
                                    </span>
                                </td>
                                <td class="p-4 text-xs text-slate-600 space-y-0.5">
                                    <div>{{ $prof->email }}</div>
                                    <div>{{ $prof->phone }}</div>
                                </td>
                                <td class="p-4 text-right">
                                    <button
                                        type="button"
                                        dusk="edit-professional-{{ $prof->id }}"
                                        @click="editing = {{ Js::from($prof) }}; showAdd = false"
                                        class="px-3.5 py-1.5 rounded-xl bg-[#0f2a4a] text-white text-xs font-semibold hover:bg-slate-800 cursor-pointer"
                                    >
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-8 text-center text-sm text-slate-500">
                                    No external professionals registered yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
