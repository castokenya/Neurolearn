<section class="account-card account-danger-card" aria-labelledby="delete-account-title">
    <header>
        <span class="account-card-icon" aria-hidden="true"><i class="bi bi-person-x-fill"></i></span>
        <div>
            <h3 id="delete-account-title">{{ __('Delete account') }}</h3>
            <p>{{ __('Deleting your account permanently removes access and personal account data. This action cannot be undone.') }}</p>
        </div>
    </header>

    <div x-data="{ confirming: @js($errors->userDeletion->isNotEmpty()) }"
        @keydown.escape.window="confirming = false">
        <button type="button" class="account-button account-button-danger"
            @click="confirming = true" aria-haspopup="dialog">
            <i class="bi bi-trash3-fill" aria-hidden="true"></i>{{ __('Delete account') }}
        </button>

        <div class="account-modal-backdrop" x-show="confirming" x-cloak
            @click.self="confirming = false">
            <section class="account-modal" role="dialog" aria-modal="true"
                aria-labelledby="confirm-account-deletion-title">
                <h3 id="confirm-account-deletion-title">{{ __('Confirm account deletion') }}</h3>
                <p>{{ __('Enter your password to permanently delete your account.') }}</p>

                <form method="post" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('delete')

                    <label class="account-label" for="delete-account-password">{{ __('Current password') }}</label>
                    <input class="account-input" id="delete-account-password" name="password"
                        type="password" autocomplete="current-password" required x-ref="deletePassword"
                        x-init="$watch('confirming', active => active && $nextTick(() => $refs.deletePassword.focus()))">
                    @if ($errors->userDeletion->get('password'))
                        <p class="account-error" role="alert">{{ implode(' ', $errors->userDeletion->get('password')) }}</p>
                    @endif

                    <div class="account-modal-actions">
                        <button type="button" class="account-button account-button-secondary"
                            @click="confirming = false">{{ __('Cancel') }}</button>
                        <button type="submit" class="account-button account-button-danger">
                            <i class="bi bi-trash3-fill" aria-hidden="true"></i>{{ __('Delete my account') }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</section>
