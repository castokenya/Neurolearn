<x-guest-layout>
    <h1 class="h4 fw-bold mb-1">{{ __('Confirm your password') }}</h1>
    <p class="mb-4" style="color:var(--nl-muted)">
        {{ __('This is a secure area. Please confirm your password before continuing.') }}
    </p>

    @if ($errors->any())
        <div class="guest-error p-3 mb-4" role="alert">
            @foreach ($errors->all() as $error)
                <p class="mb-0">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <label for="password" class="guest-label">{{ __('Password') }}</label>
        <input id="password" class="guest-input" type="password" name="password"
            required autofocus autocomplete="current-password">
        <button type="submit" class="guest-button w-100 mt-4">
            <i class="bi bi-unlock me-1" aria-hidden="true"></i>{{ __('Confirm and continue') }}
        </button>
    </form>
</x-guest-layout>
