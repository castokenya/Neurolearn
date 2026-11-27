<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'NeuroLearn – My Portal' }}</title>

    {{-- Bootstrap 5 CSS --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        /* ── Low-Sensory Design Tokens ───────────────────────────────── */
        :root {
            --nl-bg:        #f5f6f2;   /* warm sage white */
            --nl-surface:   #ffffff;
            --nl-border:    #e2e5df;
            --nl-text:      #2d3a2e;
            --nl-muted:     #6b7a6c;
            --nl-primary:   #4a7c59;   /* calm forest green */
            --nl-primary-lt:#e8f2eb;
            --nl-accent:    #6b8cae;   /* soft slate-blue */
            --nl-accent-lt: #e8eff7;
            --nl-amber:     #c97d2e;
            --nl-amber-lt:  #fdf2e3;
            --nl-radius:    14px;
            --nl-sidebar-w: 220px;
        }

        /* Zero flash / zero shimmer — calm is the default */
        *, *::before, *::after {
            box-sizing: border-box;
            transition: background-color .15s ease, color .15s ease, opacity .15s ease;
        }
        body {
            background: var(--nl-bg);
            color: var(--nl-text);
            font-family: 'Segoe UI', system-ui, sans-serif;
            font-size: 1rem;
            line-height: 1.65;
            min-height: 100vh;
            display: flex;
        }

        /* ── Sidebar ─────────────────────────────────────────────────── */
        #nl-sidebar {
            width: var(--nl-sidebar-w);
            max-width: 88vw;
            background: var(--nl-surface);
            border-right: 1px solid var(--nl-border);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0;
            height: 100%;
            z-index: 200;
            transform: translateX(-100%);
            transition: transform .22s ease;
        }
        #nl-sidebar.open { transform: translateX(0); }
        @media (min-width: 768px) {
            #nl-sidebar { transform: translateX(0); position: sticky; top: 0; height: 100vh; }
        }

        .nl-sidebar-brand {
            padding: 1.1rem 1.2rem .9rem;
            border-bottom: 1px solid var(--nl-border);
            display: flex; align-items: center; gap: .7rem;
        }
        .nl-brand-icon {
            width: 38px; height: 38px; border-radius: 10px;
            background: var(--nl-primary); color: #fff;
            display: grid; place-items: center; font-size: 1.1rem;
        }
        .nl-brand-text { font-size: .78rem; font-weight: 700; color: var(--nl-text); line-height: 1.2; }
        .nl-brand-sub  { font-size: .68rem; color: var(--nl-primary); font-weight: 600; letter-spacing: .04em; }

        .nl-sidebar-nav { padding: .8rem .6rem; flex: 1; overflow-y: auto; }
        .nl-nav-link {
            display: flex; align-items: center; gap: .65rem;
            padding: .65rem .95rem;
            border-radius: 10px;
            font-size: .82rem; font-weight: 600;
            color: var(--nl-muted);
            text-decoration: none;
            margin-bottom: .15rem;
        }
        .nl-nav-link:hover { background: var(--nl-primary-lt); color: var(--nl-primary); }
        .nl-nav-link.active { background: var(--nl-primary-lt); color: var(--nl-primary); }
        .nl-nav-link i { font-size: 1rem; }

        .nl-sidebar-footer {
            padding: .9rem 1rem;
            border-top: 1px solid var(--nl-border);
            font-size: .78rem;
        }

        /* ── Main Content ─────────────────────────────────────────────── */
        #nl-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            margin-left: 0;
        }
        @media (min-width: 768px) {
            #nl-main { margin-left: 0; }
        }

        /* ── Top Bar ─────────────────────────────────────────────────── */
        #nl-topbar {
            min-height: 58px;
            background: var(--nl-surface);
            border-bottom: 1px solid var(--nl-border);
            display: flex; align-items: center; justify-content: space-between;
            gap: .5rem;
            padding: .5rem clamp(.65rem, 3vw, 1.4rem);
            position: sticky; top: 0; z-index: 100;
        }
        #nl-topbar > .d-flex:first-child { min-width: 0; }
        #nl-topbar > .d-flex:last-child { flex-shrink: 0; }
        .nl-topbar-title {
            min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
            font-size: .92rem; font-weight: 700;
        }

        /* ── XP Badge ────────────────────────────────────────────────── */
        .nl-xp-badge {
            display: inline-flex; align-items: center; gap: .4rem;
            background: var(--nl-amber-lt); color: var(--nl-amber);
            border-radius: 20px; padding: .28rem .8rem;
            font-size: .78rem; font-weight: 700;
        }

        /* ── Cards ───────────────────────────────────────────────────── */
        .nl-card {
            background: var(--nl-surface);
            border: 1px solid var(--nl-border);
            border-radius: var(--nl-radius);
            padding: 1.4rem 1.5rem;
        }
        .nl-card-sm { padding: 1rem 1.1rem; }

        /* ── Energy Battery Buttons ──────────────────────────────────── */
        .energy-btn {
            display: flex; align-items: center; gap: .6rem;
            padding: .9rem 1.2rem; border-radius: 12px;
            border: 2px solid var(--nl-border);
            background: var(--nl-surface);
            font-size: .85rem; font-weight: 600; cursor: pointer;
            width: 100%; text-align: left;
            transition: border-color .15s, background .15s;
        }
        .energy-btn:hover { border-color: var(--nl-primary); background: var(--nl-primary-lt); }
        .energy-btn.selected { border-color: var(--nl-primary); background: var(--nl-primary-lt); color: var(--nl-primary); }

        /* ── Progress bar calm style ─────────────────────────────────── */
        .nl-progress { height: 10px; border-radius: 6px; background: #e9ecef; overflow: hidden; }
        .nl-progress-bar { height: 100%; border-radius: 6px; background: var(--nl-primary); }
        .nl-progress-bar.amber { background: var(--nl-amber); }

        /* ── Read Aloud Button ───────────────────────────────────────── */
        .btn-read-aloud {
            display: inline-flex; align-items: center; gap: .4rem;
            font-size: .75rem; padding: .3rem .75rem;
            border-radius: 20px; border: 1px solid var(--nl-accent);
            background: var(--nl-accent-lt); color: var(--nl-accent);
            font-weight: 600; cursor: pointer;
        }
        .btn-read-aloud:hover { background: var(--nl-accent); color: #fff; }
        .btn-read-aloud.speaking { background: var(--nl-accent); color: #fff; }

        /* ── Quiz / Exam styles ──────────────────────────────────────── */
        .nl-option {
            display: flex; align-items: center; gap: .75rem;
            padding: .9rem 1.1rem; border-radius: 10px;
            border: 2px solid var(--nl-border);
            background: var(--nl-surface);
            cursor: pointer; margin-bottom: .6rem;
            font-size: .88rem;
        }
        .nl-option input[type="radio"] { accent-color: var(--nl-primary); width: 18px; height: 18px; }
        .nl-option:has(input:checked) { border-color: var(--nl-primary); background: var(--nl-primary-lt); }
        .nl-option.correct-reveal { border-color: #198754; background: #d1fae5; }
        .nl-option.wrong-reveal   { border-color: #dc3545; background: #fde8e8; }

        /* ── Pin Grid ────────────────────────────────────────────────── */
        .pin-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: .9rem; }
        .pin-btn {
            aspect-ratio: 1; border-radius: 14px;
            border: 2.5px solid var(--nl-border);
            background: var(--nl-surface);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: .35rem; cursor: pointer; font-size: .72rem; font-weight: 700;
            color: var(--nl-muted);
            transition: transform .12s, border-color .12s;
        }
        .pin-btn:hover { transform: scale(1.06); border-color: var(--nl-primary); }
        .pin-btn.selected-pin { border-color: var(--nl-primary); background: var(--nl-primary-lt); color: var(--nl-primary); transform: scale(1.06); }
        .pin-btn i { font-size: 1.8rem; }

        /* ── AI Drawer ───────────────────────────────────────────────── */
        #ai-drawer {
            position: fixed; right: 0; bottom: 0; top: 58px;
            width: min(340px, 100vw); background: var(--nl-surface);
            border-left: 1px solid var(--nl-border);
            display: flex; flex-direction: column;
            transform: translateX(100%);
            transition: transform .22s ease;
            z-index: 300;
            box-shadow: -4px 0 24px rgba(0,0,0,.07);
        }
        #ai-drawer.open { transform: translateX(0); }

        /* ── Alert colors calm re-mapped ─────────────────────────────── */
        .nl-alert-success {
            background: #e8f2eb; border: 1px solid #a8d5b5;
            color: #2d6a4f; border-radius: 10px; padding: .8rem 1rem;
            font-size: .85rem;
        }
        .nl-alert-info {
            background: var(--nl-accent-lt); border: 1px solid #a8c4e0;
            color: #2d4a6a; border-radius: 10px; padding: .8rem 1rem;
            font-size: .85rem;
        }

        /* ── Suppress Bootstrap default animation ────────────────────── */
        .fade { transition: none !important; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
            }
        }

        /* Overlay for sidebar on mobile */
        #nl-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,.35); z-index: 199;
        }
        #nl-overlay.show { display: block; }
    </style>

    @stack('head')
</head>

<body>
    @php($studentAccount = auth()->user()->student)
    {{-- Sidebar --}}
    <aside id="nl-sidebar">
        <div class="nl-sidebar-brand">
            <div class="nl-brand-icon"><i class="bi bi-puzzle-fill"></i></div>
            <div>
                <div class="nl-brand-text">NeuroLearn</div>
                <div class="nl-brand-sub">My Portal</div>
            </div>
        </div>

        @if($studentAccount)
        <div class="mx-3 mt-3 p-3 rounded-3" style="background:var(--nl-primary-lt)" aria-label="Your learning support">
            <div class="small fw-semibold" style="color:var(--nl-muted)">Your learning path</div>
            <div class="fw-bold" style="color:var(--nl-primary)">{{ $studentAccount->kid_track_label }}</div>
            <div class="small mt-1" style="color:var(--nl-muted)">
                {{ $studentAccount->age ? $studentAccount->age_group : 'Ages 5–14' }}
            </div>
        </div>
        @endif

        <nav class="nl-sidebar-nav">
            <a href="{{ route('student.dashboard') }}"
               class="nl-nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
                <i class="bi bi-house-heart-fill"></i> My Home
            </a>
            <a href="{{ route('student.exams') }}"
               class="nl-nav-link {{ request()->routeIs('student.exams*') || request()->routeIs('student.exam.*') ? 'active' : '' }}">
                <i class="bi bi-pencil-square"></i> My Exams
            </a>
            <a href="{{ route('student.activities') }}"
               class="nl-nav-link {{ request()->routeIs('student.activities*') ? 'active' : '' }}">
                <i class="bi bi-stars"></i> Support Activities
            </a>
            <a href="{{ route('student.clubs') }}"
               class="nl-nav-link {{ request()->routeIs('student.clubs*') || request()->routeIs('student.gazette.*') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i> Clubs & Gazette
            </a>
            <a href="{{ route('student.iep') }}"
               class="nl-nav-link {{ request()->routeIs('student.iep') ? 'active' : '' }}">
                <i class="bi bi-award-fill"></i> My Goals
            </a>
            <a href="{{ route('profile.edit') }}"
               class="nl-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <i class="bi bi-person-gear"></i> Account & Password
            </a>
        </nav>

        <div class="nl-sidebar-footer">
            @auth
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="fw-bold" style="font-size:.8rem">{{ auth()->user()->name }}</div>
                    <div style="font-size:.7rem;color:var(--nl-muted)">Student</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Log out">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
            @endauth
        </div>
    </aside>

    <div id="nl-overlay" onclick="closeSidebar()"></div>

    {{-- Main --}}
    <div id="nl-main">
        <header id="nl-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm d-md-none" onclick="openSidebar()" aria-label="Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <span class="nl-topbar-title">{{ $pageTitle ?? ($title ?? 'My Portal') }}</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if($studentAccount)
                <span class="nl-xp-badge">
                    <i class="bi bi-lightning-fill"></i> {{ number_format($studentAccount->points) }} XP
                </span>
                <span class="badge rounded-pill" style="background:var(--nl-primary-lt);color:var(--nl-primary);font-size:.72rem;padding:.35rem .75rem">
                    🔥 {{ $studentAccount->streak_days }} day{{ $studentAccount->streak_days !== 1 ? 's' : '' }}
                </span>
                @endif
                {{-- AI Helper toggle --}}
                <button class="btn btn-sm btn-read-aloud" onclick="toggleAiDrawer()" id="ai-toggle-btn" title="Open Study Helper">
                    <i class="bi bi-robot"></i>
                    <span class="d-none d-sm-inline">Study Helper</span>
                </button>
            </div>
        </header>

        {{-- Flash Messages --}}
        <div class="px-3 px-md-4">
            @if(session('success'))
            <div class="nl-alert-success d-flex align-items-center gap-2 mt-3">
                <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
            </div>
            @endif
            @if(session('checkin_success'))
            <div class="nl-alert-success d-flex align-items-center gap-2 mt-3">
                <i class="bi bi-battery-full"></i> {{ session('checkin_success') }}
            </div>
            @endif
            @if(session('info'))
            <div class="nl-alert-info d-flex align-items-center gap-2 mt-3">
                <i class="bi bi-info-circle-fill"></i> {{ session('info') }}
            </div>
            @endif
            @if($errors->any())
            <div class="alert alert-danger mt-3" style="border-radius:10px;font-size:.85rem">
                <strong>Please check the following:</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
            @endif
        </div>

        {{-- Page Content --}}
        <main class="p-3 p-md-4 flex-grow-1" style="max-width:1100px;width:100%;margin:0 auto">
            {{ $slot }}
        </main>
    </div>

    {{-- AI Study Helper Drawer --}}
    <div id="ai-drawer" aria-label="Study Helper">
        <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-robot fs-5" style="color:var(--nl-accent)"></i>
                <strong style="font-size:.9rem">Study Helper</strong>
            </div>
            <button class="btn btn-sm btn-light" onclick="toggleAiDrawer()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div id="ai-messages" class="flex-grow-1 p-3 overflow-auto" style="font-size:.85rem">
            <div class="text-center py-4" style="color:var(--nl-muted)">
                <i class="bi bi-chat-dots fs-3 d-block mb-2"></i>
                Ask me anything about your lessons! I will give you short, clear steps.
            </div>
        </div>

        <form id="ai-helper-form" class="p-3 border-top">
            <div class="d-flex gap-2">
                <input type="text" id="ai-prompt-input" class="form-control form-control-sm"
                    placeholder="Ask a question…" maxlength="1000" required
                    style="border-radius:10px;font-size:.85rem">
                <button type="submit" class="btn btn-sm"
                    style="background:var(--nl-primary);color:#fff;border-radius:10px;min-width:40px">
                    <i class="bi bi-send-fill"></i>
                </button>
            </div>
            <div id="ai-loading" class="mt-2 text-center d-none" role="status" aria-live="polite" style="font-size:.78rem;color:var(--nl-muted)">
                <span class="spinner-border spinner-border-sm me-1"></span> Thinking...
            </div>
        </form>
    </div>

    {{-- Bootstrap 5 JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    // ── Sidebar toggle ──────────────────────────────────────────────
    function openSidebar() {
        document.getElementById('nl-sidebar').classList.add('open');
        document.getElementById('nl-overlay').classList.add('show');
    }
    function closeSidebar() {
        document.getElementById('nl-sidebar').classList.remove('open');
        document.getElementById('nl-overlay').classList.remove('show');
    }

    // ── AI Drawer toggle ────────────────────────────────────────────
    function toggleAiDrawer() {
        const drawer = document.getElementById('ai-drawer');
        const isOpen = drawer.classList.toggle('open');
        document.getElementById('ai-toggle-btn').classList.toggle('speaking', isOpen);
        if (isOpen) document.getElementById('ai-prompt-input').focus();
    }

    // ── Send AI prompt ──────────────────────────────────────────────
    document.getElementById('ai-helper-form').addEventListener('submit', sendAiPrompt);

    async function sendAiPrompt(event) {
        event.preventDefault();
        const input   = document.getElementById('ai-prompt-input');
        const prompt  = input.value.trim();
        if (!prompt) return;

        input.value = '';
        appendAiMessage('you', prompt);

        const loading = document.getElementById('ai-loading');
        loading.classList.remove('d-none');

        try {
            const res = await fetch('{{ route('student.ai-helper') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ prompt }),
            });
            const data = await res.json();
            if (!res.ok || typeof data.reply !== 'string' || data.reply.trim() === '') {
                throw new Error('The Study Helper could not answer that request.');
            }
            appendAiMessage('helper', data.reply);
        } catch (error) {
            appendAiMessage('helper', 'The Study Helper could not respond. Please check your connection and try again.');
        } finally {
            loading.classList.add('d-none');
        }
    }

    function appendAiMessage(role, text) {
        const container = document.getElementById('ai-messages');
        const isHelper  = role === 'helper';
        const div       = document.createElement('div');
        div.className   = `mb-3 ${isHelper ? '' : 'text-end'}`;

        const bubble = document.createElement('div');
        bubble.style.cssText = `
            display:inline-block; max-width:88%; padding:.7rem .9rem;
            border-radius:12px; font-size:.82rem; line-height:1.6;
            background:${isHelper ? 'var(--nl-primary-lt)' : 'var(--nl-accent-lt)'};
            color:${isHelper ? 'var(--nl-primary)' : 'var(--nl-accent)'};
            text-align:left; white-space:pre-wrap;
        `;
        bubble.textContent = text;
        div.appendChild(bubble);

        if (isHelper) {
            const btn = document.createElement('button');
            btn.className = 'btn-read-aloud d-block mt-1';
            btn.innerHTML = '<i class="bi bi-volume-up-fill"></i> Read Aloud';
            btn.onclick = () => speakText(text, btn);
            div.appendChild(btn);
        }

        container.appendChild(div);
        container.scrollTop = container.scrollHeight;
    }

    // ── Web Speech API ──────────────────────────────────────────────
    let currentUtterance = null;
    function speakText(text, btn) {
        if (!window.speechSynthesis) return;
        if (currentUtterance) {
            window.speechSynthesis.cancel();
            if (btn) btn.classList.remove('speaking');
            currentUtterance = null;
            return;
        }
        const utter = new SpeechSynthesisUtterance(text);
        utter.rate  = 0.88;
        utter.pitch = 1.05;
        utter.lang  = 'en-US';
        if (btn) btn.classList.add('speaking');
        utter.onend = () => { currentUtterance = null; if (btn) btn.classList.remove('speaking'); };
        currentUtterance = utter;
        window.speechSynthesis.speak(utter);
    }

    // Global read-aloud init for pages that use data-read-aloud
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-read-aloud]').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.dataset.readAloud;
                const el = document.getElementById(targetId);
                if (el) speakText(el.innerText || el.textContent, btn);
            });
        });
    });
    </script>

    @stack('scripts')
</body>
</html>
