<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Counselling Request') - MindLink</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 font-sans antialiased">
    @php
        $draft = session('counselling_draft', []);
    @endphp
    <div class="flex h-screen overflow-hidden">
        <aside class="w-64 bg-slate-900 text-white flex flex-col justify-between hidden md:flex">
            <div>
                <div class="p-6 flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-lg bg-teal-600 flex items-center justify-center font-bold text-lg text-white">M</div>
                    <div>
                        <h1 class="font-bold text-lg tracking-tight">MindLink</h1>
                        <p class="text-xs text-slate-400">Support platform</p>
                    </div>
                </div>

                <nav class="mt-4 px-4 space-y-1">
                    <a href="{{ url('/dashboard') }}" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 rounded-xl transition">
                        <span class="w-6 h-6 mr-3 flex items-center justify-center rounded-full bg-slate-800 text-xs text-teal-400 font-bold">D</span>
                        Dashboard
                    </a>
                    <a href="{{ route('articles.index') }}" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 rounded-xl transition">
                        <span class="w-6 h-6 mr-3 flex items-center justify-center rounded-full bg-slate-800 text-xs text-teal-400 font-bold">L</span>
                        Learn
                    </a>
                    <a href="{{ route('quiz.index') }}" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 rounded-xl transition">
                        <span class="w-6 h-6 mr-3 flex items-center justify-center rounded-full bg-slate-800 text-xs text-teal-400 font-bold">W</span>
                        Wellbeing
                    </a>
                    <a href="{{ route('counselling.request.concern') }}" class="flex items-center px-4 py-3 bg-slate-800 text-white rounded-xl font-medium shadow-sm">
                        <span class="w-6 h-6 mr-3 flex items-center justify-center rounded-full bg-teal-600 text-xs text-white font-bold">C</span>
                        Counselling
                    </a>
                </nav>
            </div>

            <div class="p-4 m-4 bg-slate-800/60 rounded-2xl border border-slate-700/50 flex items-center space-x-3">
                <div class="w-10 h-10 rounded-full bg-orange-500 flex items-center justify-center font-bold text-white">S</div>
                <div>
                    <p class="text-sm font-semibold text-white">{{ auth()->user()->name ?? 'Student' }}</p>
                    <p class="text-xs text-slate-400">Secure account</p>
                </div>
            </div>
        </aside>

        <main class="flex-1 flex flex-col overflow-y-auto">
            <header class="bg-slate-50 border-b border-slate-200 px-8 py-5 flex justify-between items-center">
                <h2 class="text-2xl font-bold text-slate-900">Counselling Request</h2>
                <div class="flex items-center space-x-3">
                    <div class="bg-slate-100 text-slate-600 px-4 py-1.5 rounded-full text-xs font-semibold shadow-sm border border-slate-200">
                        Student portal
                    </div>
                </div>
            </header>

            <div class="p-8 max-w-7xl mx-auto w-full space-y-8">
                @if ($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-800 px-5 py-4 rounded-xl text-sm shadow-sm space-y-1">
                        <p class="font-bold">Please fix the following error(s):</p>
                        <ul class="list-disc pl-5 text-xs space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(session('success'))
                    <div class="bg-teal-50 border border-teal-200 text-teal-800 px-5 py-4 rounded-xl text-sm font-medium shadow-sm flex items-center justify-between">
                        <span>{{ session('success') }}</span>
                        <span class="text-xs bg-teal-200 text-teal-900 px-2 py-0.5 rounded font-bold">Saved to MySQL</span>
                    </div>
                @endif

                <div>
                    <h3 class="text-xl font-bold text-slate-900">Request private support</h3>
                    <p class="text-sm text-slate-500 mt-1">Complete each step before submitting your request.</p>

                    <div class="flex items-center max-w-2xl mt-6 relative">
                        <div class="absolute left-6 right-6 top-1/2 -translate-y-1/2 h-0.5 bg-slate-200 z-0"></div>

                        <div class="flex flex-col items-center relative z-10 flex-1">
                            <div class="{{ $currentStep >= 1 ? 'bg-teal-600 text-white shadow-md' : 'bg-slate-200 text-slate-500' }} w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition">1</div>
                            <span class="text-xs font-medium text-slate-700 mt-2">Concern</span>
                        </div>
                        <div class="flex flex-col items-center relative z-10 flex-1">
                            <div class="{{ $currentStep >= 2 ? 'bg-teal-600 text-white shadow-md' : 'bg-slate-200 text-slate-500' }} w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition">2</div>
                            <span class="text-xs font-medium text-slate-700 mt-2">Consent</span>
                        </div>
                        <div class="flex flex-col items-center relative z-10 flex-1">
                            <div class="{{ $currentStep >= 3 ? 'bg-teal-600 text-white shadow-md' : 'bg-slate-200 text-slate-500' }} w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition">3</div>
                            <span class="text-xs font-medium text-slate-700 mt-2">Schedule</span>
                        </div>
                        <div class="flex flex-col items-center relative z-10 flex-1">
                            <div class="{{ $currentStep >= 4 ? 'bg-slate-900 text-white ring-4 ring-slate-200 shadow-md' : 'bg-slate-200 text-slate-500' }} w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition">4</div>
                            <span class="text-xs font-medium {{ $currentStep >= 4 ? 'text-slate-800 font-semibold' : 'text-slate-400' }} mt-2">Review</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
                        @yield('step-content')
                    </div>

                    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-5 flex flex-col justify-between overflow-hidden">
                        <div class="space-y-4">
                            <h4 class="text-lg font-bold text-slate-900">Your request</h4>
                            <div>
                                <p class="text-xs text-slate-400 font-medium uppercase">Concern</p>
                                <p class="text-sm font-medium text-slate-800 mt-0.5 break-all">{{ $draft['concern'] ?? 'Pending input...' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400 font-medium uppercase">Consent</p>
                                <p class="text-sm font-medium {{ !empty($draft['consent_agreed']) ? 'text-teal-700' : 'text-slate-800' }} mt-0.5">
                                    {{ !empty($draft['consent_agreed']) ? 'Accepted' : 'Pending agreement' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400 font-medium uppercase">Format & Counsellor</p>
                                <p class="text-sm font-medium text-teal-700 mt-0.5">
                                    {{ $draft['appointment_mode'] ?? 'In person' }} with {{ $draft['counsellor_name'] ?? 'None selected' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400 font-medium uppercase">Schedule</p>
                                <p class="text-sm font-medium text-slate-800 mt-0.5">
                                    {{ ($draft['formatted_date'] ?? 'No date') . ', ' . ($draft['appointment_time'] ?? 'No time') }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400 font-medium uppercase">Status</p>
                                <p class="text-sm font-medium text-slate-800 mt-0.5">
                                    {{ $currentStep === 4 ? 'Ready for submission' : 'Draft – not yet submitted' }}
                                </p>
                            </div>
                        </div>
                        <div class="bg-orange-50 border border-orange-200 rounded-xl p-3 text-xs text-orange-800 font-medium">
                            {{ $currentStep < 4 ? 'Review the request before submission.' : 'Ready for final submission.' }}
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    @stack('scripts')
</body>
</html>