@auth
    @php
        $notifications = Auth::user()->notifications()->latest()->take(5)->get();
        $unreadCount = Auth::user()->unreadNotifications()->count();
    @endphp

    <!-- Notification Dropdown -->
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

                        <div class="mt-3 flex items-center justify-between">
                            <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                                View dashboard
                            </a>

                            @if ($notification->unread())
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-medium text-slate-500 hover:text-blue-600">
                                        Mark as read
                                    </button>
                                </form>
                            @endif
                        </div>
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
@endauth
