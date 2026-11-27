<x-guest-layout>
    <h1 class="h4 fw-bold mb-1">{{ __('Reset your password') }}</h1>
    <p class="mb-4" style="color:var(--nl-muted)">
        {{ __('Enter your account email and we will send you a secure password reset link.') }}
    </p>

    <x-auth-session-status class="mb-4" :status="session('status')" />
    @if ($errors->any())
        <div class="guest-error p-3 mb-4" role="alert">
            <strong>{{ __('We could not send the reset link.') }}</strong>
            <ul class="mb-0 mt-2 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email" class="guest-label">{{ __('Email address') }}</label>
        <input id="email" class="guest-input" type="email" name="email"
            value="{{ old('email') }}" required autofocus autocomplete="username">

        <button type="submit" class="guest-button w-100 mt-4">
            <i class="bi bi-envelope-arrow-up me-1" aria-hidden="true"></i>{{ __('Email reset link') }}
        </button>
        <div class="text-center mt-3">
            <a class="guest-link small" href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
        </div>
    </form>
</x-guest-layout>
