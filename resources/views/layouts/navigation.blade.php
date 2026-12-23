@php
    $user = Auth::user();
    $roleSlug = $user?->role?->slug ?? 'user';
    $isAdmin = $user?->isAdmin() ?? false;
    $isCounsellor = $user?->isCounsellor() ?? false;
@endphp

<!-- Desktop & Mobile Sidebar Container -->
<aside
    x-data="{ mobileOpen: false }"
    @toggle-sidebar.window="mobileOpen = !mobileOpen"
    class="relative"
>
    <!-- Mobile Backdrop -->
    <div
        x-show="mobileOpen"
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="mobileOpen = false"
        class="fixed inset-0 bg-slate-900/60 z-40 lg:hidden"
        style="display: none;"
    ></div>

    <!-- Sidebar Bar -->
    <div
        :class="mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed top-0 bottom-0 left-0 w-64 bg-[#0f2a4a] text-slate-200 z-50 flex flex-col justify-between transition-transform duration-300 ease-in-out border-r border-[#163a63]"
    >
        <!-- Top Section: Brand & Navigation -->
        <div class="flex-1 flex flex-col min-h-0">
            <!-- Brand Header -->
            <div class="p-6 pb-5 flex items-center justify-between border-b border-[#1b3d66]">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-[#0d9488] flex items-center justify-center text-white font-bold text-lg shadow-inner">
                        M
                    </div>
                    <div>
                        <div class="text-white font-bold text-lg tracking-tight leading-tight">MindLink</div>
                        <div class="text-[11px] text-slate-400 font-medium">Support platform</div>
                    </div>
                </a>
                <button @click="mobileOpen = false" class="lg:hidden text-slate-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-4 py-5 space-y-1.5 overflow-y-auto">
                @if ($isAdmin)
                    <!-- Admin Navigation (Matching PG-06) -->
                    <a
                        href="{{ route('dashboard') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('dashboard') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            O
                        </div>
                        <span>Overview</span>
                    </a>

                    <a
                        href="{{ route('admin.users.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('admin.users.*') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            U
                        </div>
                        <span>Users & Roles</span>
                    </a>

                    <a
                        href="{{ route('admin.articles.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.articles.*') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('admin.articles.*') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            C
                        </div>
                        <span>Content</span>
                    </a>

                    <a
                        href="{{ route('admin.quiz.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.quiz.*') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('admin.quiz.*') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            Q
                        </div>
                        <span>Wellbeing Quizzes</span>
                    </a>

                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('admin.dashboard') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            S
                        </div>
                        <span>Schedules & Verification</span>
                    </a>

                    <a
                        href="{{ route('admin.consents.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.consents.*') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('admin.consents.*') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            R
                        </div>
                        <span>Reports & Consents</span>
                    </a>

                    <a
                        href="{{ route('admin.forum.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.forum.*') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('admin.forum.*') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            F
                        </div>
                        <span>Forum Moderation</span>
                    </a>

                    <a
                        href="{{ route('admin.activity.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.activity.*') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('admin.activity.*') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            A
                        </div>
                        <span>Activity Summary</span>
                    </a>

                    <a
                        href="{{ route('admin.reports.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.reports.*') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('admin.reports.*') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            P
                        </div>
                        <span>Export Reports</span>
                    </a>

                    <a
                        href="{{ route('admin.audit-logs.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.audit-logs.*') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('admin.audit-logs.*') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            L
                        </div>
                        <span>Audit Logs</span>
                    </a>

                    <a
                        href="{{ route('professionals.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('professionals.*') ? 'bg-[#1b3d66] text-white shadow-sm' : 'text-slate-300 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ request()->routeIs('professionals.*') ? 'bg-[#14b8a6] text-white' : 'bg-[#1c4068] text-teal-300' }}">
                            E
                        </div>
                        <span>External Professionals</span>
                    </a>

                @elseif ($isCounsellor)
                    <!-- Counsellor Navigation (Matching PG-05) -->
                    <a
                        href="{{ route('dashboard') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard', 'counsellor.workspace*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            W
                        </div>
                        <span>Workspace</span>
                    </a>

                    <a
                        href="{{ route('counsellor.requests') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('counsellor.requests*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            R
                        </div>
                        <span>Requests</span>
                    </a>

                    <a
                        href="{{ route('counsellor.schedule') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('counsellor.schedule*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            S
                        </div>
                        <span>Schedule</span>
                    </a>

                    <a
                        href="{{ route('counsellor.records') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('counsellor.records*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            N
                        </div>
                        <span>Records</span>
                    </a>

                    <a
                        href="{{ route('counsellor.follow-ups.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('counsellor.follow-ups.*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            F
                        </div>
                        <span>Follow-ups</span>
                    </a>

                    <a
                        href="{{ route('counsellor.referrals.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('counsellor.referrals.*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            RF
                        </div>
                        <span>Referrals</span>
                    </a>

                @else
                    <!-- Student Navigation (Unified Portal: PG-01 / PG-02 / PG-03 / PG-04) -->
                    <a
                        href="{{ route('dashboard') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            D
                        </div>
                        <span>Dashboard</span>
                    </a>

                    <a
                        href="{{ route('articles.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('articles.*', 'student.literacy*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            L
                        </div>
                        <span>Learn</span>
                    </a>

                    <a
                        href="{{ route('quiz.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('quiz.*', 'student.wellbeing*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            W
                        </div>
                        <span>Wellbeing</span>
                    </a>

                    <a
                        href="{{ route('counselling.request') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('counselling.*', 'student.counselling*', 'student.schedule', 'student.appointments') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            C
                        </div>
                        <span>Counselling</span>
                    </a>

                    <a
                        href="{{ route('student.feedback.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('student.feedback.*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            FB
                        </div>
                        <span>Feedback</span>
                    </a>

                    <a
                        href="{{ route('forum.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('forum.*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            F
                        </div>
                        <span>Forum</span>
                    </a>

                    <a
                        href="{{ route('student.referrals.index') }}"
                        class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('student.referrals.*') ? 'bg-[#214b6e] text-white shadow-sm' : 'text-slate-200 hover:bg-[#153457] hover:text-white' }}"
                    >
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-[#1c9c8c] text-white">
                            RF
                        </div>
                        <span>Referrals</span>
                    </a>
                @endif
            </nav>
        </div>

        <!-- Bottom User Profile Card -->
        <div class="p-4 border-t border-[#1b3d66]" x-data="{ userMenu: false }">
            @if ($user)
                <div class="relative">
                    <button
                        @click="userMenu = !userMenu"
                        class="w-full p-2.5 rounded-xl bg-[#143355] hover:bg-[#1b3d66] border border-[#1f4773] transition flex items-center justify-between text-left group"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-full bg-[#f58a42] text-white font-bold text-sm flex items-center justify-center shrink-0 shadow-sm">
                                {{ $isAdmin ? 'A' : ($isCounsellor ? 'C' : 'S') }}
                            </div>
                            <div class="min-w-0">
                                <div class="text-white text-xs font-bold truncate">
                                    {{ $user->role?->name ?? 'User' }}
                                </div>
                                <div class="text-[11px] text-slate-400 truncate">Secure account</div>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-slate-400 group-hover:text-white transition shrink-0 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <!-- Dropdown Popup -->
                    <div
                        x-show="userMenu"
                        @click.away="userMenu = false"
                        x-transition
                        class="absolute bottom-full left-0 w-full mb-2 bg-white rounded-xl shadow-xl border border-slate-100 py-1.5 z-50 text-slate-700 text-xs"
                        style="display: none;"
                    >
                        <div class="px-3 py-2 border-b border-slate-100">
                            <div class="font-bold text-slate-900 truncate">{{ $user->name }}</div>
                            <div class="text-slate-500 truncate text-[11px]">{{ $user->email }}</div>
                        </div>

                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-3 py-2 hover:bg-slate-50 transition">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span>Profile Settings</span>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 text-rose-600 hover:bg-rose-50 transition text-left">
                                <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Log Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <a
                    href="{{ route('login') }}"
                    class="w-full p-2.5 rounded-xl bg-[#143355] hover:bg-[#1b3d66] border border-[#1f4773] transition flex items-center gap-3 text-left"
                >
                    <div class="w-9 h-9 rounded-full bg-[#f58a42] text-white font-bold text-sm flex items-center justify-center shrink-0 shadow-sm">
                        S
                    </div>
                    <div class="min-w-0">
                        <div class="text-white text-xs font-bold truncate">Student Portal</div>
                        <div class="text-[11px] text-slate-400 truncate">Sign in for full access</div>
                    </div>
                </a>
            @endif
        </div>
    </div>
</aside>