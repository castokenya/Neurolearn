<section class="account-card" aria-labelledby="profile-information-title">
    <header>
        <span class="account-card-icon" aria-hidden="true"><i class="bi bi-person-lines-fill"></i></span>
        <div>
            <h3 id="profile-information-title">{{ __('Profile information') }}</h3>
            <p>{{ __("Update your account's name and email address.") }}</p>
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('patch')

        <div class="account-fields">
            <div class="account-field">
                <label class="account-label" for="name">{{ __('Name') }}</label>
                <input class="account-input" id="name" name="name" type="text"
                    value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
                @error('name') <p class="account-error">{{ $message }}</p> @enderror
            </div>

            <div class="account-field">
                <label class="account-label" for="email">{{ __('Email address') }}</label>
                <input class="account-input" id="email" name="email" type="email"
                    value="{{ old('email', $user->email) }}" required autocomplete="username">
                @error('email') <p class="account-error">{{ $message }}</p> @enderror
            </div>
        </div>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="account-error" role="status">
                {{ __('Your email address is unverified.') }}
                <button form="send-verification" type="submit" class="guest-link">
                    {{ __('Send a new verification link') }}
                </button>
                @if (session('status') === 'verification-link-sent')
                    <p class="account-saved">{{ __('A new verification link has been sent to your email address.') }}</p>
                @endif
            </div>
        @endif

        <div class="account-actions">
            <button type="submit" class="account-button">
                <i class="bi bi-check2-circle" aria-hidden="true"></i>{{ __('Save profile') }}
            </button>
            @if (session('status') === 'profile-updated')
                <span class="account-saved" role="status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>{{ __('Changes saved') }}</span>
            @endif
        </div>
    </form>
</section>
