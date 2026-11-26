<?php

namespace Tests\Feature;

use App\Mail\ParentNotificationMail;
use App\Models\User;
use App\Services\SchoolNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SchoolNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_notification_mail_renders_its_message_and_action_link(): void
    {
        $html = (new ParentNotificationMail(
            'Payment confirmed',
            'We received a payment.',
            ['Receipt: ABC123'],
            'View fees',
            'https://example.test/parent/fees',
        ))->render();

        $this->assertStringContainsString('Payment confirmed', $html);
        $this->assertStringContainsString('Receipt: ABC123', $html);
        $this->assertStringContainsString('https://example.test/parent/fees', $html);
    }

    public function test_mail_delivery_errors_are_logged_and_do_not_escape_the_service(): void
    {
        $user = User::factory()->create(['role' => 'parent']);
        Mail::shouldReceive('to')
            ->once()
            ->with($user->email)
            ->andThrow(new RuntimeException('SMTP unavailable'));
        Log::shouldReceive('warning')
            ->once()
            ->with('School notification delivery failed.', Mockery::on(
                fn (array $context): bool => $context['event'] === 'password_updated'
                    && $context['user_id'] === $user->id
                    && $context['exception'] === RuntimeException::class
            ));

        app(SchoolNotificationService::class)->passwordUpdated($user);
    }
}
