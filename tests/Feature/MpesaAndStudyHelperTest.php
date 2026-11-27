<?php

namespace Tests\Feature;

use App\Models\FeePayment;
use App\Models\MpesaTransaction;
use App\Models\Student;
use App\Models\User;
use App\Mail\ParentNotificationMail;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Services\MpesaService;
use Tests\TestCase;

class MpesaAndStudyHelperTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_can_start_an_stk_push_for_a_linked_child_fee(): void
    {
        config([
            'services.mpesa.consumer_key' => 'consumer-key',
            'services.mpesa.consumer_secret' => 'consumer-secret',
            'services.mpesa.shortcode' => '174379',
            'services.mpesa.passkey' => 'passkey',
            'services.mpesa.callback_url' => 'https://example.test/api/mpesa/callback',
            'services.mpesa.env' => 'sandbox',
        ]);
        Cache::flush();
        Http::fake([
            'sandbox.safaricom.co.ke/oauth/*' => Http::response(['access_token' => 'test-token']),
            'sandbox.safaricom.co.ke/mpesa/stkpush/*' => Http::response([
                'ResponseCode' => '0',
                'CheckoutRequestID' => 'checkout-123',
                'ResponseDescription' => 'Success. Request accepted for processing',
            ]),
        ]);

        $parent = User::factory()->create(['role' => 'parent', 'phone' => '0712345678']);
        $student = $this->createStudent($parent->id);
        $fee = FeePayment::create([
            'student_id' => $student->id,
            'guardian_id' => $parent->id,
            'amount_due' => 1000,
            'amount_paid' => 200,
            'status' => 'partial',
        ]);

        $this->actingAs($parent)
            ->post(route('parent.fees.mpesa.stk'), [
                'fee_payment_id' => $fee->id,
                'phone' => '0712345678',
                'amount' => 800,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('fee_payments', [
            'id' => $fee->id,
            'checkout_request_id' => 'checkout-123',
            'mpesa_pending_amount' => '800.00',
        ]);
    }

    public function test_stk_push_uses_nairobi_timestamp_in_password(): void
    {
        config([
            'services.mpesa.consumer_key' => 'consumer-key',
            'services.mpesa.consumer_secret' => 'consumer-secret',
            'services.mpesa.shortcode' => '174379',
            'services.mpesa.passkey' => 'passkey',
            'services.mpesa.callback_url' => 'https://example.test/api/mpesa/callback',
            'services.mpesa.env' => 'sandbox',
        ]);
        Cache::flush();
        Http::fake([
            'sandbox.safaricom.co.ke/oauth/*' => Http::response(['access_token' => 'test-token']),
            'sandbox.safaricom.co.ke/mpesa/stkpush/*' => Http::response([
                'ResponseCode' => '0',
                'CheckoutRequestID' => 'checkout-timezone',
            ]),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:41:27', 'UTC'));

        try {
            app(MpesaService::class)->stkPush('0712345678', 100, '123');

            Http::assertSent(function ($request): bool {
                $timestamp = '20261126114127';

                return str_ends_with($request->url(), '/mpesa/stkpush/v1/processrequest')
                    && $request['Timestamp'] === $timestamp
                    && $request['Password'] === base64_encode('174379passkey' . $timestamp)
                    && $request['PhoneNumber'] === '254712345678';
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_mpesa_callback_records_payment_once_and_parent_can_refresh_status(): void
    {
        Mail::fake();
        config([
            'services.mpesa.consumer_key' => 'consumer-key',
            'services.mpesa.consumer_secret' => 'consumer-secret',
            'services.mpesa.shortcode' => '174379',
            'services.mpesa.passkey' => 'passkey',
            'services.mpesa.callback_url' => 'https://example.test/api/mpesa/callback',
            'services.mpesa.env' => 'sandbox',
        ]);
        Cache::flush();
        Http::fake([
            'sandbox.safaricom.co.ke/oauth/*' => Http::response(['access_token' => 'test-token']),
            'sandbox.safaricom.co.ke/mpesa/stkpush/*' => Http::response([
                'ResponseCode' => '0',
                'CheckoutRequestID' => 'checkout-789',
            ]),
        ]);

        $parent = User::factory()->create(['role' => 'parent']);
        $student = $this->createStudent($parent->id);
        $fee = FeePayment::create([
            'student_id' => $student->id,
            'guardian_id' => $parent->id,
            'amount_due' => 2000,
            'amount_paid' => 100,
            'status' => 'partial',
            'checkout_request_id' => 'checkout-456',
            'mpesa_pending_amount' => 900,
        ]);

        $callback = [
            'Body' => [
                'stkCallback' => [
                    'ResultCode' => 0,
                    'CheckoutRequestID' => 'checkout-456',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => 900],
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'QK123ABC'],
                        ],
                    ],
                ],
            ],
        ];

        $this->postJson(route('mpesa.callback'), $callback)->assertOk();
        $this->postJson(route('mpesa.callback'), $callback)->assertOk();
        Mail::assertSent(ParentNotificationMail::class, 1);
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo($parent->email)
            && in_array('Amount paid: KES 900.00', $mail->lines, true)
            && in_array('M-Pesa receipt: QK123ABC', $mail->lines, true)
            && in_array('Remaining balance: KES 1,000.00', $mail->lines, true)
            && in_array('Payment status: Partial Payment', $mail->lines, true));

        $this->assertDatabaseHas('fee_payments', [
            'id' => $fee->id,
            'amount_paid' => '1000.00',
            'status' => 'partial',
            'mpesa_receipt' => 'QK123ABC',
            'transaction_ref' => 'QK123ABC',
        ]);

        $this->actingAs($parent)
            ->post(route('parent.fees.mpesa.stk'), [
                'fee_payment_id' => $fee->id,
                'phone' => '0712345678',
                'amount' => 1000,
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('fee_payments', [
            'id' => $fee->id,
            'checkout_request_id' => 'checkout-789',
            'mpesa_receipt' => null,
            'mpesa_pending_amount' => '1000.00',
        ]);

        $secondCallback = $callback;
        $secondCallback['Body']['stkCallback']['CheckoutRequestID'] = 'checkout-789';
        $secondCallback['Body']['stkCallback']['CallbackMetadata']['Item'][0]['Value'] = 1000;
        $secondCallback['Body']['stkCallback']['CallbackMetadata']['Item'][1]['Value'] = 'QK789XYZ';
        $this->postJson(route('mpesa.callback'), $secondCallback)->assertOk();
        Mail::assertSent(ParentNotificationMail::class, 2);
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo($parent->email)
            && in_array('Payment status: Fully Paid', $mail->lines, true));

        $this->assertDatabaseHas('fee_payments', [
            'id' => $fee->id,
            'amount_paid' => '2000.00',
            'status' => 'paid',
            'mpesa_receipt' => 'QK789XYZ',
        ]);

        $this->actingAs($parent)
            ->getJson(route('parent.fees.mpesa.status', $fee))
            ->assertOk()
            ->assertJson([
                'mpesa_status' => 'completed',
                'status' => 'Paid',
                'status_label' => 'Fully Paid',
                'amount_paid' => 2000,
                'balance' => 0,
                'method_ref' => 'QK789XYZ',
                'mpesa_receipt' => 'QK789XYZ',
                'complete' => true,
            ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.fees.index'))
            ->assertOk()
            ->assertSee('Fully Paid')
            ->assertSee('QK789XYZ')
            ->assertSee('KES 2,000');
    }

    public function test_parent_fee_page_offers_stk_payment_and_shows_remaining_balance(): void
    {
        $parent = User::factory()->create(['role' => 'parent', 'phone' => '0712345678']);
        $student = $this->createStudent($parent->id);
        FeePayment::create([
            'student_id' => $student->id,
            'guardian_id' => $parent->id,
            'amount_due' => 1000,
            'amount_paid' => 250,
            'status' => 'partial',
        ]);

        $this->actingAs($parent)
            ->get(route('parent.fees.index'))
            ->assertOk()
            ->assertSee('KES 750')
            ->assertSee('Pay with M-Pesa')
            ->assertSee('data-fee-summary="total_billed"', false)
            ->assertSee('data-fee-summary="outstanding_balance"', false)
            ->assertSee(route('parent.fees.mpesa.stk'));
    }

    public function test_mpesa_partial_payments_accumulate_and_duplicate_callbacks_are_idempotent(): void
    {
        Mail::fake();
        $parent = User::factory()->create(['role' => 'parent']);
        $student = $this->createStudent($parent->id);
        $fee = FeePayment::create([
            'student_id' => $student->id,
            'guardian_id' => $parent->id,
            'amount_due' => 25000,
            'amount_paid' => 0,
            'status' => 'pending',
        ]);

        foreach ([
            ['checkout' => 'partial-10k', 'amount' => 10000, 'receipt' => 'PARTIAL10K'],
            ['checkout' => 'partial-15k', 'amount' => 15000, 'receipt' => 'PARTIAL15K'],
        ] as $index => $payment) {
            $fee->update([
                'checkout_request_id' => $payment['checkout'],
                'mpesa_pending_amount' => $payment['amount'],
                'mpesa_status' => 'pending',
                'mpesa_receipt' => null,
            ]);
            MpesaTransaction::create([
                'fee_payment_id' => $fee->id,
                'checkout_request_id' => $payment['checkout'],
                'amount' => $payment['amount'],
                'status' => 'pending',
            ]);

            $callback = $this->successfulMpesaCallback(
                $payment['checkout'],
                $payment['amount'],
                $payment['receipt']
            );
            $this->postJson(route('mpesa.callback'), $callback)->assertOk();
            $this->postJson(route('mpesa.callback'), $callback)->assertOk();

            $expectedPaid = $index === 0 ? 10000 : 25000;
            $this->assertDatabaseHas('fee_payments', [
                'id' => $fee->id,
                'amount_paid' => number_format($expectedPaid, 2, '.', ''),
                'status' => $index === 0 ? 'partial' : 'paid',
            ]);
            $this->assertSame(
                $index === 0 ? 15000.0 : 0.0,
                (float) $fee->fresh()->amount_due - (float) $fee->fresh()->amount_paid
            );
        }

        Mail::assertSent(ParentNotificationMail::class, 2);
    }

    public function test_parent_status_poll_uses_daraja_query_and_applies_payment_once(): void
    {
        Mail::fake();
        config([
            'services.mpesa.consumer_key' => 'consumer-key',
            'services.mpesa.consumer_secret' => 'consumer-secret',
            'services.mpesa.shortcode' => '174379',
            'services.mpesa.passkey' => 'passkey',
            'services.mpesa.env' => 'sandbox',
        ]);
        Cache::flush();
        Http::fake([
            'sandbox.safaricom.co.ke/oauth/*' => Http::response(['access_token' => 'test-token']),
            'sandbox.safaricom.co.ke/mpesa/stkpushquery/*' => Http::response([
                'ResponseCode' => '0',
                'ResultCode' => '0',
                'ResultDesc' => 'The service request is processed successfully.',
                'Amount' => 10000,
            ]),
        ]);

        $parent = User::factory()->create(['role' => 'parent']);
        $student = $this->createStudent($parent->id);
        $fee = FeePayment::create([
            'student_id' => $student->id,
            'guardian_id' => $parent->id,
            'amount_due' => 25000,
            'amount_paid' => 0,
            'status' => 'pending',
            'checkout_request_id' => 'query-partial-10k',
            'mpesa_pending_amount' => 10000,
            'mpesa_status' => 'pending',
        ]);
        MpesaTransaction::create([
            'fee_payment_id' => $fee->id,
            'checkout_request_id' => 'query-partial-10k',
            'amount' => 10000,
            'status' => 'pending',
        ]);

        $this->actingAs($parent)
            ->getJson(route('parent.fees.mpesa.status', $fee))
            ->assertOk()
            ->assertJson([
                'mpesa_status' => 'completed',
                'fee_id' => $fee->id,
                'amount_due' => 25000,
                'amount_paid' => 10000,
                'balance' => 15000,
                'status' => 'Partial',
                'total_billed' => 25000,
                'total_paid' => 10000,
                'outstanding_balance' => 15000,
                'message' => 'KES 10,000 received! Balance remaining: KES 15,000.',
            ]);

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/mpesa/stkpushquery/v1/query')
            && $request['BusinessShortCode'] === '174379'
            && $request['CheckoutRequestID'] === 'query-partial-10k'
            && $request['Password'] !== '');
        Mail::assertSent(ParentNotificationMail::class, 1);

        $this->getJson(route('parent.fees.mpesa.status', $fee))
            ->assertOk()
            ->assertJson([
                'mpesa_status' => 'completed',
                'amount_paid' => 10000,
                'balance' => 15000,
            ]);

        $this->postJson(route('mpesa.callback'), $this->successfulMpesaCallback(
            'query-partial-10k',
            10000,
            'QUERY10KRCPT'
        ))->assertOk();
        $this->postJson(route('mpesa.callback'), $this->successfulMpesaCallback(
            'query-partial-10k',
            10000,
            'QUERY10KRCPT'
        ))->assertOk();

        $this->assertDatabaseHas('fee_payments', [
            'id' => $fee->id,
            'amount_paid' => '10000.00',
            'status' => 'partial',
            'mpesa_receipt' => 'QUERY10KRCPT',
        ]);
        Mail::assertSent(ParentNotificationMail::class, 1);
    }

    public function test_status_poll_marks_cancelled_stk_payment_failed(): void
    {
        config([
            'services.mpesa.consumer_key' => 'consumer-key',
            'services.mpesa.consumer_secret' => 'consumer-secret',
            'services.mpesa.shortcode' => '174379',
            'services.mpesa.passkey' => 'passkey',
            'services.mpesa.env' => 'sandbox',
        ]);
        Cache::flush();
        Http::fake([
            'sandbox.safaricom.co.ke/oauth/*' => Http::response(['access_token' => 'test-token']),
            'sandbox.safaricom.co.ke/mpesa/stkpushquery/*' => Http::response([
                'ResponseCode' => '0',
                'ResultCode' => '1032',
                'ResultDesc' => 'Request cancelled by user',
            ]),
        ]);

        $parent = User::factory()->create(['role' => 'parent']);
        $student = $this->createStudent($parent->id);
        $fee = FeePayment::create([
            'student_id' => $student->id,
            'guardian_id' => $parent->id,
            'amount_due' => 25000,
            'amount_paid' => 0,
            'status' => 'pending',
            'checkout_request_id' => 'cancelled-checkout',
            'mpesa_pending_amount' => 10000,
            'mpesa_status' => 'pending',
        ]);
        MpesaTransaction::create([
            'fee_payment_id' => $fee->id,
            'checkout_request_id' => 'cancelled-checkout',
            'amount' => 10000,
            'status' => 'pending',
        ]);

        $this->actingAs($parent)
            ->getJson(route('parent.fees.mpesa.status', $fee))
            ->assertOk()
            ->assertJson([
                'mpesa_status' => 'failed',
                'message' => 'The M-Pesa payment was cancelled on your phone.',
            ]);

        $this->assertDatabaseHas('fee_payments', [
            'id' => $fee->id,
            'mpesa_status' => 'failed',
            'mpesa_message' => 'The M-Pesa payment was cancelled on your phone.',
            'mpesa_pending_amount' => null,
        ]);
    }

    public function test_parent_cannot_initiate_or_check_payment_for_an_unlinked_student(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);
        $otherParent = User::factory()->create(['role' => 'parent']);
        $student = $this->createStudent($otherParent->id);
        $fee = FeePayment::create([
            'student_id' => $student->id,
            'amount_due' => 1000,
            'amount_paid' => 0,
            'status' => 'pending',
        ]);

        $this->actingAs($parent)
            ->post(route('parent.fees.mpesa.stk'), [
                'fee_payment_id' => $fee->id,
                'phone' => '0712345678',
                'amount' => 1000,
            ])
            ->assertNotFound();

        $this->get(route('parent.fees.mpesa.status', $fee))->assertNotFound();
    }

    public function test_student_study_helper_returns_age_and_track_adapted_reply(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [
                        ['text' => "1. Read the question.\n2. Find the key facts."],
                        ['text' => '3. Write one clear answer.'],
                    ]],
                ]],
            ]),
        ]);
        $student = $this->createStudent(
            learningTrack: 'high_challenge_2e',
            dateOfBirth: now()->subYears(12)->toDateString()
        );

        $this->actingAs($student->user)
            ->postJson(route('ai-helper'), [
                'prompt' => 'How do I solve this?',
                'history' => [
                    ['role' => 'user', 'content' => 'What is a fraction?'],
                    ['role' => 'assistant', 'content' => 'A fraction names part of a whole.'],
                ],
            ])
            ->assertOk()
            ->assertExactJson([
                'reply' => "1. Read the question.\n2. Find the key facts.\n3. Write one clear answer.",
            ]);

        Http::assertSent(function ($request): bool {
            $instruction = data_get($request->data(), 'systemInstruction.parts.0.text', '');
            $contents = $request->data()['contents'] ?? [];

            return str_contains($instruction, 'Extra Challenge Mode')
                && str_contains($instruction, 'ages 10–14')
                && !str_contains($instruction, '2e')
                && str_contains($request->url(), '/models/gemini-3.8-flash:generateContent')
                && $request->hasHeader('x-goog-api-key', 'test-key')
                && $contents === [
                    ['role' => 'user', 'parts' => [['text' => 'What is a fraction?']]],
                    ['role' => 'model', 'parts' => [['text' => 'A fraction names part of a whole.']]],
                    ['role' => 'user', 'parts' => [['text' => 'How do I solve this?']]],
                ];
        });
    }

    public function test_student_study_helper_returns_a_calm_logged_fallback_without_gemini_key(): void
    {
        config(['services.gemini.key' => null]);
        Log::spy();
        $student = $this->createStudent();

        $this->actingAs($student->user)
            ->postJson(route('ai-helper'), ['prompt' => 'Help me study'])
            ->assertStatus(503)
            ->assertJsonStructure(['reply'])
            ->assertJsonPath('reply', 'The Study Helper is temporarily unavailable. Please try again in a little while.');

        Log::shouldHaveReceived('error')->once();
        Http::assertNothingSent();
    }

    public function test_student_study_helper_reports_an_empty_ai_response_as_unavailable(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => []]]],
            ]),
        ]);
        Log::spy();
        $student = $this->createStudent();

        $this->actingAs($student->user)
            ->postJson(route('ai-helper'), ['prompt' => 'Help me study'])
            ->assertStatus(503)
            ->assertJsonPath('reply', 'The Study Helper is temporarily unavailable. Please try again in a little while.');

        Log::shouldHaveReceived('error')->once();
    }

    public function test_student_study_helper_reports_gemini_errors_as_unavailable(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Provider unavailable'],
            ], 503),
        ]);
        Log::spy();
        $student = $this->createStudent();

        $this->actingAs($student->user)
            ->postJson(route('ai-helper'), ['prompt' => 'Help me study'])
            ->assertStatus(503)
            ->assertJsonPath('reply', 'The Study Helper is temporarily unavailable. Please try again in a little while.');

        Log::shouldHaveReceived('error')->once();
    }

    public function test_ai_helper_is_available_to_every_authenticated_portal_role(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => "1. Read the question.\n2. Choose one clear next step.\n3. Try that step."]]],
                ]],
            ]),
        ]);

        foreach (['admin', 'teacher', 'parent'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->postJson(route('ai-helper'), ['prompt' => 'How can I support learning?'])
                ->assertOk()
                ->assertJsonStructure(['reply']);
        }

        Http::assertSentCount(3);
    }

    private function createStudent(
        ?int $parentId = null,
        string $learningTrack = 'balanced',
        ?string $dateOfBirth = null
    ): Student {
        $user = User::factory()->create(['role' => 'student']);

        return Student::create([
            'user_id' => $user->id,
            'parent_id' => $parentId,
            'admission_number' => 'TEST-' . $user->id,
            'learning_track' => $learningTrack,
            'date_of_birth' => $dateOfBirth,
        ])->load('user');
    }

    private function successfulMpesaCallback(string $checkoutId, int $amount, string $receipt): array
    {
        return [
            'Body' => [
                'stkCallback' => [
                    'ResultCode' => 0,
                    'CheckoutRequestID' => $checkoutId,
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => $amount],
                            ['Name' => 'MpesaReceiptNumber', 'Value' => $receipt],
                        ],
                    ],
                ],
            ],
        ];
    }
}
