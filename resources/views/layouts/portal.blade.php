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
    <aside class="w-64 bg-white border-r border-slate-200/80 flex flex-col justify-between shrink-0 hidden md:flex">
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
            </div>

            <!-- Role-Specific Navigation Links -->
            <nav class="p-4 space-y-1 text-xs font-medium">
                @php $role = auth()->user()->role ?? 'student'; @endphp

                @if($role === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-grid-1x2-fill"></i> Overview & Admissions
                </a>
                <a href="#students-directory" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50">
                    <i class="bi bi-people-fill"></i> Enrolled Students
                </a>
                <a href="#classes-clubs" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50">
                    <i class="bi bi-collection-fill"></i> Classes & Clubs
                </a>

                @elseif($role === 'teacher')
                <a href="{{ route('teacher.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('teacher.dashboard') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-easel2-fill"></i> My Class & Roster
                </a>
                <a href="#response-pulse" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50">
                    <i class="bi bi-chat-heart-fill"></i> Parent Progress Pulse
                </a>
                <a href="#iep-milestones" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50">
                    <i class="bi bi-check2-circle"></i> IEP Milestones
                </a>

                @elseif($role === 'parent')
                <a href="{{ route('parent.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('parent.dashboard') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="bi bi-heart-pulse-fill"></i> Child Progress Feed
                </a>
                <a href="#sensory-settings" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50">
                    <i class="bi bi-sliders"></i> Accessibility & PIN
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
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 rounded-lg transition" title="Log Out">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Sensory & Status Bar -->
        <header class="h-16 bg-white border-b border-slate-200/80 px-6 flex items-center justify-between">
            <h1 class="text-sm font-bold text-slate-900">{{ $header ?? 'Dashboard' }}</h1>

            <div class="flex items-center gap-3">
                <!-- Calm Mode Sensory Toggle -->
                <button type="button"
                    @click="calmMode = !calmMode; localStorage.setItem('calmMode', calmMode)"
                    class="px-3 py-1.5 rounded-xl border text-xs font-semibold flex items-center gap-1.5 transition"
                    :class="calmMode ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'">
                    <i class="bi" :class="calmMode ? 'bi-brightness-low-fill' : 'bi-brightness-high'"></i>
                    <span x-text="calmMode ? 'Calm Mode: ON' : 'Calm Mode'"></span>
                </button>
            </div>
        </header>

        <!-- Flash Notifications -->
        @if(session('success'))
        <div class="mx-6 mt-4 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2">
            <i class="bi bi-check-circle-fill text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        <!-- Page Slot -->
        <main class="p-6 space-y-6 max-w-7xl w-full mx-auto">
            {{ $slot }}
        </main>
    </div>

</body>

</html>