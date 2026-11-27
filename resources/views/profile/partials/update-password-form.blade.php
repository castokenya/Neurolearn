<section class="account-card" aria-labelledby="update-password-title">
    <header>
        <span class="account-card-icon" aria-hidden="true"><i class="bi bi-shield-lock-fill"></i></span>
        <div>
            <h3 id="update-password-title">{{ __('Update password') }}</h3>
            <p>{{ __('Use a strong password that you do not use for other accounts.') }}</p>
        </div>
    </header>

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')

        <div class="account-fields">
            <div class="account-field account-field-full">
                <label class="account-label" for="update_password_current_password">{{ __('Current password') }}</label>
                <input class="account-input" id="update_password_current_password" name="current_password"
                    type="password" autocomplete="current-password" required>
                @if ($errors->updatePassword->get('current_password'))
                    <p class="account-error">{{ implode(' ', $errors->updatePassword->get('current_password')) }}</p>
                @endif
            </div>

            <div class="account-field">
                <label class="account-label" for="update_password_password">{{ __('New password') }}</label>
                <input class="account-input" id="update_password_password" name="password"
                    type="password" autocomplete="new-password" required>
                @if ($errors->updatePassword->get('password'))
                    <p class="account-error">{{ implode(' ', $errors->updatePassword->get('password')) }}</p>
                @endif
            </div>

            <div class="account-field">
                <label class="account-label" for="update_password_password_confirmation">{{ __('Confirm new password') }}</label>
                <input class="account-input" id="update_password_password_confirmation" name="password_confirmation"
                    type="password" autocomplete="new-password" required>
                @if ($errors->updatePassword->get('password_confirmation'))
                    <p class="account-error">{{ implode(' ', $errors->updatePassword->get('password_confirmation')) }}</p>
                @endif
            </div>
        </div>

        <div class="account-actions">
            <button type="submit" class="account-button">
                <i class="bi bi-shield-check" aria-hidden="true"></i>{{ __('Update password') }}
            </button>
            @if (session('status') === 'password-updated')
                <span class="account-saved" role="status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>{{ __('Password updated') }}</span>
            @endif
        </div>
    </form>
</section>
