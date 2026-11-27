@php
    $accountLayout = auth()->user()->role === 'student' ? 'student-layout' : 'portal-layout';
@endphp

<x-dynamic-component
    :component="$accountLayout"
    title="Account & Security — NeuroLearn"
    header="Account & Security"
    page-title="Account & Password"
>
    <style>
        .account-settings {
            --account-ink: #26352b;
            --account-muted: #657369;
            --account-border: #dfe7df;
            --account-green: #4a7c59;
            --account-blue: #6b8cae;
            display: grid;
            gap: 1.25rem;
            max-width: 56rem;
            margin: 0 auto;
            color: var(--account-ink);
        }
        .account-intro,
        .account-card {
            border: 1px solid var(--account-border);
            border-radius: 1.1rem;
            background: #fff;
            box-shadow: 0 8px 24px rgb(38 53 43 / 5%);
        }
        .account-intro {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: clamp(1.1rem, 3vw, 1.6rem);
        }
        .account-icon {
            display: grid;
            width: 3rem;
            height: 3rem;
            flex: 0 0 3rem;
            place-items: center;
            border-radius: .9rem;
            background: #e8f2eb;
            color: var(--account-green);
            font-size: 1.35rem;
        }
        .account-intro h2,
        .account-card h3 {
            margin: 0;
            color: var(--account-ink);
            font-weight: 700;
        }
        .account-intro h2 { font-size: 1.15rem; }
        .account-intro p,
        .account-card header p {
            margin: .25rem 0 0;
            color: var(--account-muted);
            font-size: .9rem;
        }
        .account-card { padding: clamp(1.1rem, 3vw, 1.5rem); }
        .account-card header {
            display: flex;
            align-items: flex-start;
            gap: .8rem;
            margin-bottom: 1.2rem;
        }
        .account-card h3 { font-size: 1rem; }
        .account-card-icon {
            display: grid;
            width: 2.4rem;
            height: 2.4rem;
            flex: 0 0 2.4rem;
            place-items: center;
            border-radius: .75rem;
            background: #f0f4f1;
            color: #4a7c59;
        }
        .account-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }
        .account-field { min-width: 0; }
        .account-field-full { grid-column: 1 / -1; }
        .account-label {
            display: block;
            margin-bottom: .4rem;
            color: var(--account-ink);
            font-size: .88rem;
            font-weight: 600;
        }
        .account-input {
            display: block;
            width: 100%;
            min-height: 2.85rem;
            padding: .65rem .8rem;
            border: 1px solid #cbd6cc;
            border-radius: .7rem;
            background: #fff;
            color: var(--account-ink);
            font: inherit;
            font-size: .95rem;
        }
        .account-input:focus {
            border-color: var(--account-blue);
            outline: 3px solid rgb(107 140 174 / 18%);
        }
        .account-error { margin: .35rem 0 0; color: #a33434; font-size: .82rem; }
        .account-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: .75rem;
            margin-top: 1.2rem;
        }
        .account-button {
            display: inline-flex;
            min-height: 2.75rem;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            padding: .65rem 1rem;
            border: 0;
            border-radius: .7rem;
            background: var(--account-green);
            color: #fff;
            font: inherit;
            font-size: .9rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }
        .account-button:hover { background: #3e694b; color: #fff; }
        .account-button-danger { background: #a33434; }
        .account-button-danger:hover { background: #842929; }
        .account-saved {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            color: #287044;
            font-size: .88rem;
            font-weight: 600;
        }
        .account-danger-card { border-color: #f0d7d4; }
        .account-danger-card .account-card-icon { background: #fff1ef; color: #a33434; }
        .account-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1200;
            display: grid;
            place-items: center;
            overflow-y: auto;
            padding: 1rem;
            background: rgb(15 23 42 / 55%);
        }
        .account-modal {
            width: min(100%, 30rem);
            padding: 1.4rem;
            border: 1px solid var(--account-border);
            border-radius: 1rem;
            background: #fff;
            box-shadow: 0 24px 70px rgb(15 23 42 / 22%);
        }
        .account-modal h3 { margin: 0; font-size: 1.05rem; }
        .account-modal p { margin: .5rem 0 1rem; color: var(--account-muted); font-size: .9rem; }
        .account-modal-actions { display: flex; justify-content: flex-end; gap: .65rem; margin-top: 1rem; }
        .account-button-secondary {
            border: 1px solid var(--account-border);
            background: #fff;
            color: var(--account-ink);
        }
        .account-button-secondary:hover { background: #f4f7f4; color: var(--account-ink); }
        @media (max-width: 40rem) {
            .account-fields { grid-template-columns: minmax(0, 1fr); }
            .account-field-full { grid-column: auto; }
            .account-intro { align-items: flex-start; }
            .account-modal-actions { flex-direction: column-reverse; }
            .account-modal-actions .account-button { width: 100%; }
        }
        @media (prefers-reduced-motion: reduce) {
            .account-settings *, .account-settings *::before, .account-settings *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>

    <div class="account-settings">
        <section class="account-intro" aria-labelledby="account-settings-title">
            <span class="account-icon" aria-hidden="true"><i class="bi bi-person-gear"></i></span>
            <div>
                <h2 id="account-settings-title">Your account</h2>
                <p>Manage your sign-in details and keep your account secure.</p>
            </div>
        </section>

        @include('profile.partials.update-profile-information-form')
        @include('profile.partials.update-password-form')
        @if(auth()->user()->role !== 'student')
            @include('profile.partials.delete-user-form')
        @endif
    </div>
</x-dynamic-component>
