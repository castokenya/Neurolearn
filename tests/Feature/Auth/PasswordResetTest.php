<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Mail\ParentNotificationMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo($user->email)
            && $mail->title === 'Reset your NeuroLearn password'
            && str_contains($mail->actionUrl, '/reset-password/'));
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Mail::assertSent(ParentNotificationMail::class, function ($mail) use ($user) {
            if (!$mail->hasTo($user->email) || $mail->title !== 'Reset your NeuroLearn password') {
                return false;
            }

            $this->get($mail->actionUrl)->assertOk();

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        $resetMail = Mail::sent(ParentNotificationMail::class)
            ->first(fn ($mail) => $mail->title === 'Reset your NeuroLearn password');
        $this->assertNotNull($resetMail);
        $token = basename(parse_url($resetMail->actionUrl, PHP_URL_PATH));

        $this->post('/reset-password', [
                'token' => $token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        Mail::assertSent(ParentNotificationMail::class, 2);
    }
}
