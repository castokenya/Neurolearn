<x-guest-layout>
    <h1 class="h4 fw-bold mb-1">Create your account</h1>
    <p class="mb-4" style="color:var(--nl-muted)">Create a guardian account. School Administration will connect it to your learner.</p>
    @if ($errors->any())
        <div class="guest-error p-3 mb-4" role="alert" aria-labelledby="register-errors-title">
            <strong id="register-errors-title">Please review the information below.</strong>
            <ul class="mb-0 mt-2 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div>
            <label for="name" class="guest-label">{{ __('Name') }}</label>
            <input id="name" class="guest-input" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
        </div>

        <div>
            <label for="email" class="guest-label">{{ __('Email address') }}</label>
            <input id="email" class="guest-input" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
        </div>

        <div>
            <label for="password" class="guest-label">{{ __('Password') }}</label>
            <input id="password" class="guest-input" type="password" name="password" required autocomplete="new-password">
        </div>

        <div>
            <label for="password_confirmation" class="guest-label">{{ __('Confirm password') }}</label>
            <input id="password_confirmation" class="guest-input" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>

        <button type="submit" class="guest-button w-100 mt-4">{{ __('Register') }}</button>
        <div class="pt-3 mt-3 border-top text-center">
            <a class="guest-link small" href="{{ route('login') }}">{{ __('Already registered? Sign in') }}</a>
            <span class="mx-2" aria-hidden="true">·</span>
            <a class="guest-link small" href="{{ route('student.picture-login') }}">Picture Login</a>
        </div>
    </form>
</x-guest-layout>
