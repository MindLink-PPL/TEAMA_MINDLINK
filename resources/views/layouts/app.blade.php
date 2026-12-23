<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'MindLink') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased h-full bg-[#f4f7fa] text-slate-800">
        <div class="min-h-screen flex">
            <!-- MindLink Sidebar -->
            @include('layouts.navigation')

            <!-- Main Content Area -->
            <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
                <!-- Top Bar -->

<!-- Top Bar -->
<header class="bg-white border-b border-slate-200/80 sticky top-0 z-30 px-6 py-4 flex items-center justify-between gap-4">

    <!-- Left: Page Title -->
    <div class="flex items-center gap-4 min-w-0">
        <button
            type="button"
            onclick="window.dispatchEvent(new CustomEvent('toggle-sidebar'))"
            class="lg:hidden p-2 rounded-xl text-slate-500 hover:text-slate-700 hover:bg-slate-100 transition"
            aria-label="Toggle Navigation"
        >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <div>
            @isset($header)
                {{ $header }}
            @else
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                    {{ Auth::user()?->isAdmin() ? 'Administrative Dashboard' : (Auth::user()?->isCounsellor() ? 'Counsellor Workspace' : 'Student Dashboard') }}
                </h1>
            @endisset
        </div>
    </div>

    <!-- Right: Controls and Portal Label -->
    <div class="flex items-center gap-3 shrink-0">

        <x-text-size-control />
        <x-tts-control />
        <x-theme-toggle />

        @php
            $notifications = Auth::user()->notifications()->latest()->take(5)->get();
            $unreadCount = Auth::user()->unreadNotifications()->count();
        @endphp

        <!-- Notification Dropdown -->
        <details class="relative">
            <summary class="relative flex items-center justify-center w-10 h-10 rounded-xl text-slate-600 hover:bg-slate-100 cursor-pointer list-none">
                <!-- Keep your existing notification SVG and unread badge here -->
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

            <!-- Keep your existing notification dropdown panel here -->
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

        <!-- Portal Label -->
        <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-semibold border border-slate-200 bg-white text-slate-600 shadow-2xs">
            {{ Auth::user()?->portal_name ?? 'Student portal' }}
        </span>

    </div>
</header>

                    </div>

                    <!-- Right Portal Pill (Matching Figma: "Admin portal", "Counsellor portal", "Student portal") -->
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-semibold border border-slate-200 bg-white text-slate-600 shadow-2xs">
                            {{ Auth::user()?->portal_name ?? 'Student portal' }}
                        </span>
                    </div>
                </header>

                <!-- Page Content -->
                <main class="flex-1 w-full min-w-0 p-6 sm:p-8">
                    <!-- Global Flash Messages -->
                    @if (session('success'))
                        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center justify-between shadow-2xs">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                                <span class="text-sm font-medium">{{ session('success') }}</span>
                            </div>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-center justify-between shadow-2xs">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                </svg>
                                <span class="text-sm font-medium">{{ session('error') }}</span>
                            </div>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
