<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'NeuroLearn') }}</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            :root {
                color-scheme: light;
                --nl-ink: #26352b;
                --nl-muted: #5d6b61;
                --nl-sage: #4a7c59;
                --nl-blue: #6b8cae;
                --nl-tint: #e8f2eb;
            }
            body { min-height: 100vh; background: #f5f6f2; color: var(--nl-ink); }
            .guest-shell { min-height: 100vh; display: grid; place-items: center; padding: 2rem 1rem; }
            .guest-card { width: min(100%, 30rem); padding: clamp(1.5rem, 5vw, 2.5rem); background: #fff; border: 1px solid #dfe7df; border-radius: 1.25rem; box-shadow: 0 12px 32px rgba(38, 53, 43, .06); }
            .brand-mark { width: 3rem; height: 3rem; display: inline-grid; place-items: center; border-radius: 1rem; background: var(--nl-tint); color: var(--nl-sage); font-size: 1.5rem; }
            .guest-label { display: block; margin: 1rem 0 .4rem; color: var(--nl-ink); font-size: .95rem; font-weight: 600; }
            .guest-input { width: 100%; min-height: 3rem; padding: .7rem .85rem; border: 1px solid #cbd6cc; border-radius: .7rem; background: #fff; color: var(--nl-ink); }
            .guest-input:focus { border-color: var(--nl-blue); outline: 3px solid rgba(107, 140, 174, .2); }
            .guest-button { min-height: 3rem; padding: .7rem 1.1rem; border: 0; border-radius: .7rem; background: var(--nl-sage); color: #fff; font-weight: 700; }
            .guest-button:hover { background: #3e694b; }
            .guest-link { color: #365f77; text-underline-offset: .2em; }
            .guest-link:focus-visible, .guest-button:focus-visible { outline: 3px solid var(--nl-blue); outline-offset: 3px; }
            .guest-error { border: 1px solid #b54747; border-radius: .7rem; background: #fff5f4; color: #7d2727; }
            @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; } }
        </style>
    </head>
    <body class="font-sans antialiased">
        <main class="guest-shell">
            <section class="guest-card" aria-label="NeuroLearn account access">
                <a href="{{ url('/') }}" class="d-flex align-items-center gap-3 text-decoration-none mb-4" aria-label="NeuroLearn home">
                    <span class="brand-mark" aria-hidden="true"><i class="bi bi-puzzle-fill"></i></span>
                    <span>
                        <strong class="d-block fs-4" style="color:var(--nl-sage)">NeuroLearn</strong>
                        <span class="small" style="color:var(--nl-muted)">A calm place to learn</span>
                    </span>
                </a>
                {{ $slot }}
            </section>
        </main>
    </body>
</html>
