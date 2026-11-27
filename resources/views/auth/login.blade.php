<x-guest-layout>
    <h1 class="h4 fw-bold mb-1">Welcome back</h1>
    <p class="mb-4" style="color:var(--nl-muted)">Guardians sign in with the email address registered by School Administration. Students and staff use their school account email.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />
    @if ($errors->any())
        <div class="guest-error p-3 mb-4" role="alert" aria-labelledby="login-errors-title">
            <strong id="login-errors-title">Please check your sign-in details.</strong>
            <ul class="mb-0 mt-2 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="guest-label">{{ __('Email address') }}</label>
            <input id="email" class="guest-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </div>

        <div>
            <label for="password" class="guest-label">{{ __('Password') }}</label>
            <input id="password" class="guest-input" type="password" name="password" required autocomplete="current-password">
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <label for="remember_me" class="d-flex align-items-center gap-2 small" style="color:var(--nl-muted)">
                <input id="remember_me" type="checkbox" name="remember" class="form-check-input m-0">
                {{ __('Remember me') }}
            </label>
            @if (Route::has('password.request'))
                <a class="guest-link small" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
            @endif
        </div>

        <button type="submit" class="guest-button w-100">{{ __('Log in') }}</button>
        <div class="pt-3 border-top text-center">
            <p class="small mb-2" style="color:var(--nl-muted)">For younger learners who use picture codes</p>
            <a class="guest-link fw-semibold" href="{{ route('student.picture-login') }}">Student Picture PIN Login</a>
            <p class="small mt-3 mb-0" style="color:var(--nl-muted)">
                New to NeuroLearn?
                <a class="guest-link fw-semibold" href="{{ route('register') }}">Register</a>
            </p>
        </div>
    </form>
</x-guest-layout>
