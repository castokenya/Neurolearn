<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'NeuroLearn Hub' }}</title>

    <!-- Tailwind CSS & Alpine.js via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        [x-cloak] {
            display: none !important;
        }

        /* Calm Mode reduces visual contrast and disables animations */
        body.calm-mode {
            background-color: #f4f5f2 !important;
            color: #334155 !important;
        }

        body.calm-mode * {
            transition: none !important;
            animation: none !important;
        }
    </style>
</head>

<body x-data="{ calmMode: localStorage.getItem('calmMode') === 'true', sidebarOpen: false }"
    :class="calmMode ? 'calm-mode' : 'bg-slate-50 text-slate-800'"
    class="font-sans antialiased min-h-screen flex">

    <!-- Sidebar Navigation (Adapts automatically to the 4 roles) -->
    <aside class="w-64 max-w-[85vw] max-h-screen overflow-y-auto bg-white border-r border-slate-200/80 flex-col justify-between shrink-0 md:sticky md:top-0 md:h-screen"
        :class="sidebarOpen ? 'fixed inset-y-0 left-0 z-50 flex shadow-2xl' : 'hidden md:flex'">
        <div>
            <!-- Brand Header -->
            <div class="h-16 px-6 flex items-center gap-3 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center font-bold text-sm">
                    <i class="bi bi-puzzle-fill"></i>
                </div>
                <div>
                    <span class="font-bold text-sm text-slate-900 tracking-tight block">NeuroLearn</span>
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-indigo-600">
                        {{ ucfirst(auth()->user()->role ?? 'Portal') }} Workspace
                    </span>
                </div>
                <button type="button" @click="sidebarOpen = false" aria-label="Close navigation"
                    class="ml-auto rounded-lg p-2 text-slate-500 hover:bg-slate-100 md:hidden">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <!-- Role-Specific Navigation Links -->
            <nav id="portal-navigation" class="p-4 space-y-1 text-xs font-medium">
                @php $role = auth()->user()->role ?? 'student'; @endphp
                @if($role === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-grid-1x2-fill"></i> Overview
                </a>
                <a href="{{ route('admin.students.create') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.students.create') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-person-plus-fill"></i> Admit Learner
                </a>
                <a href="{{ route('admin.students.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.students.index') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-people-fill"></i> Enrolled Students
                </a>
                <a href="{{ route('admin.classes.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.classes.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-collection-fill"></i> Teachers & Classes
                </a>
                <a href="{{ route('admin.clubs.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.clubs.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-trophy-fill"></i> Clubs & Broadcasts
                </a>
                <a href="{{ route('admin.fees.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.fees.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-wallet2"></i> Fees & Payments
                </a>
                <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.reports.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-file-earmark-bar-graph"></i> Reports & Exports
                </a>
                @elseif($role === 'teacher')
                <a href="{{ route('teacher.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('teacher.dashboard') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-grid-1x2-fill"></i> Overview
                </a>
                <a href="{{ route('teacher.classes.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('teacher.classes.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-people-fill"></i> Classes & Learners
                </a>
                <a href="{{ route('teacher.clubs.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('teacher.clubs.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-trophy-fill"></i> Clubs & Broadcasts
                </a>
                <a href="{{ route('teacher.checkins.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('teacher.checkins.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-heart-pulse-fill"></i> Check-Ins & Pulses
                </a>
                <a href="{{ route('teacher.iep.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('teacher.iep.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-award-fill"></i> IEP Milestones
                </a>
                <a href="{{ route('teacher.attendance.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('teacher.attendance.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-calendar-check"></i> Class Roll-Call
                </a>
                <a href="{{ route('teacher.exams.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('teacher.exams.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-file-earmark-text"></i> Exams
                </a>
                <a href="{{ route('teacher.activities.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('teacher.activities.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-list-check"></i> Activities
                </a>
                <a href="{{ route('teacher.reports.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('teacher.reports.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-graph-up"></i> Learner Reports
                </a>
                @elseif($role === 'parent')
                <a href="{{ route('parent.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('parent.dashboard') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-grid-1x2-fill"></i> Overview
                </a>
                <a href="{{ route('parent.checkins.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('parent.checkins.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-chat-heart-fill"></i> Check-Ins & Notes
                </a>
                <a href="{{ route('parent.iep.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('parent.iep.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-graph-up-arrow"></i> IEP & Progress
                </a>
                <a href="{{ route('parent.fees.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('parent.fees.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-wallet2"></i> Fees & Invoices
                </a>
                @else
                <a href="{{ route('student.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('student.dashboard') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-house-door-fill"></i> My Learning Hub
                </a>
                <a href="#ai-buddy" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50">
                    <i class="bi bi-stars"></i> AI Study Buddy
                </a>
                <a href="#brain-games" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50">
                    <i class="bi bi-joystick"></i> Brain & Logic Games
                </a>
                <a href="#clubs-hub" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50">
                    <i class="bi bi-people-fill"></i> Interest Clubs
                </a>
                @endif
            </nav>
        </div>

        <!-- User Footer & Logout -->
        <div class="p-4 border-t border-slate-100">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->email }}</p>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <a href="{{ route('profile.edit') }}"
                        class="rounded-lg p-2 text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-700"
                        aria-label="Account and password settings" title="Account & Password">
                        <i class="bi bi-person-gear" aria-hidden="true"></i>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                            aria-label="Log out" title="Log Out">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <div x-cloak x-show="sidebarOpen" @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/40 md:hidden" aria-hidden="true"></div>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Sensory & Status Bar -->
        <header class="min-h-16 bg-white border-b border-slate-200/80 px-4 py-3 sm:px-6 flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" @click="sidebarOpen = true" aria-label="Open navigation"
                    aria-controls="portal-navigation" :aria-expanded="sidebarOpen.toString()"
                    class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 md:hidden">
                    <i class="bi bi-list text-lg" aria-hidden="true"></i>
                </button>
                <h1 class="min-w-0 truncate text-sm font-bold text-slate-900">{{ $header ?? 'Dashboard' }}</h1>
            </div>

            <div class="shrink-0 flex items-center gap-3">
                <!-- Calm Mode Sensory Toggle -->
                <button type="button"
                    @click="calmMode = !calmMode; localStorage.setItem('calmMode', calmMode)"
                    aria-label="Toggle calm mode" :aria-pressed="calmMode.toString()"
                    class="px-2.5 sm:px-3 py-1.5 rounded-xl border text-xs font-semibold flex items-center gap-1.5 transition"
                    :class="calmMode ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'">
                    <i class="bi" :class="calmMode ? 'bi-brightness-low-fill' : 'bi-brightness-high'" aria-hidden="true"></i>
                    <span class="hidden sm:inline" x-text="calmMode ? 'Calm Mode: ON' : 'Calm Mode'"></span>
                </button>
                <x-ai-helper-drawer />
            </div>
        </header>

        <!-- Flash Notifications -->
        @if(auth()->user()->role === 'admin' && $errors->any())
        <div role="alert" class="mx-4 sm:mx-6 mt-4 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
            <p class="font-semibold">Please review the following:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif
        @if(auth()->user()->role === 'admin' && session('error'))
        <div role="alert" class="mx-4 sm:mx-6 mt-4 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
            {{ session('error') }}
        </div>
        @endif
        @if(session('success'))
        <div class="mx-4 sm:mx-6 mt-4 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2">
            <i class="bi bi-check-circle-fill text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        <!-- Page Slot -->
        <main class="p-4 sm:p-6 space-y-6 max-w-7xl w-full mx-auto">
            {{ $slot }}
        </main>
    </div>

</body>

</html>