<x-guest-layout>
    <h1 class="h4 fw-bold mb-1">{{ __('Choose a new password') }}</h1>
    <p class="mb-4" style="color:var(--nl-muted)">{{ __('Set a new password for your NeuroLearn account.') }}</p>

    @if ($errors->any())
        <div class="guest-error p-3 mb-4" role="alert">
            <strong>{{ __('Please review the information below.') }}</strong>
            <ul class="mb-0 mt-2 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <label for="email" class="guest-label">{{ __('Email address') }}</label>
        <input id="email" class="guest-input" type="email" name="email"
            value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">

        <label for="password" class="guest-label">{{ __('New password') }}</label>
        <input id="password" class="guest-input" type="password" name="password"
            required autocomplete="new-password">

        <label for="password_confirmation" class="guest-label">{{ __('Confirm new password') }}</label>
        <input id="password_confirmation" class="guest-input" type="password" name="password_confirmation"
            required autocomplete="new-password">

        <button type="submit" class="guest-button w-100 mt-4">
            <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>{{ __('Reset password') }}
        </button>
    </form>
</x-guest-layout>
