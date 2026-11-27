<?php

namespace App\Services;

use App\Mail\ParentNotificationMail;
use App\Models\Exam;
use App\Models\FeePayment;
use App\Models\Result;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SchoolNotificationService
{
    public function admission(
        Student $student,
        User $studentUser,
        ?User $guardian,
        string $studentPassword,
        ?string $guardianPassword,
    ): void {
        $studentLines = [
            'Your learner account is ready.',
            'Login email: ' . $studentUser->email,
            'Temporary password: ' . $studentPassword,
            'Admission number: ' . $student->admission_number,
        ];

        $this->send(
            $studentUser,
            'Welcome to NeuroLearn',
            'Your school account is ready.',
            $studentLines,
            'Open the login page',
            route('login'),
            'admission'
        );

        if (!$guardian) {
            return;
        }

        $guardianLines = [
            'Your learner ' . $studentUser->name . ' has been admitted.',
            'Learner login email: ' . $studentUser->email,
            'Learner temporary password: ' . $studentPassword,
            'Admission number: ' . $student->admission_number,
        ];

        if ($guardianPassword !== null) {
            array_unshift($guardianLines, 'Your guardian login email: ' . $guardian->email);
            array_unshift($guardianLines, 'Your temporary password: ' . $guardianPassword);
        } else {
            array_unshift($guardianLines, 'Your existing guardian account and password have not changed.');
        }

        $this->send(
            $guardian,
            'NeuroLearn admission details',
            'Your learner has joined NeuroLearn.',
            $guardianLines,
            'Open the login page',
            route('login'),
            'admission'
        );
    }

    public function guardianAccountCreated(User $guardian, Student $student, string $password): void
    {
        $student->loadMissing('user');
        $this->send(
            $guardian,
            'Your NeuroLearn guardian account is ready',
            'Your guardian account has been linked to ' . $student->user->name . '.',
            [
                'Login email: ' . $guardian->email,
                'Temporary password: ' . $password,
                'Learner admission number: ' . $student->admission_number,
            ],
            'Open the login page',
            route('login'),
            'guardian_account_created'
        );
    }

    public function passwordResetLink(User $user, string $token): void
    {
        $url = route('password.reset', ['token' => $token, 'email' => $user->email]);
        $this->send(
            $user,
            'Reset your NeuroLearn password',
            'A password reset was requested for your account.',
            ['Use the secure link below to choose a new password. If you did not request this, you can ignore this message.'],
            'Reset password',
            $url,
            'password_reset'
        );
    }

    public function passwordUpdated(User $user): void
    {
        $this->send(
            $user,
            'Your NeuroLearn password was updated',
            'The password for your account was changed.',
            ['If you did not make this change, please contact your school administrator.'],
            'Open the login page',
            route('login'),
            'password_updated'
        );
    }

    public function paymentConfirmed(FeePayment $payment, float $amount): void
    {
        $payment->loadMissing(['student.user', 'student.parent']);
        $guardian = $payment->student?->parent;
        if (!$guardian) {
            return;
        }

        $balance = max(0, (float) $payment->amount_due - (float) $payment->amount_paid);
        $this->send(
            $guardian,
            'M-Pesa payment confirmed',
            'We received a fee payment for ' . ($payment->student?->user?->name ?? 'your learner') . '.',
            [
                'Amount paid: KES ' . number_format($amount, 2),
                'M-Pesa receipt: ' . $payment->mpesa_receipt,
                'Remaining balance: KES ' . number_format($balance, 2),
                'Payment status: ' . ($balance <= 0 ? 'Fully Paid' : ((float) $payment->amount_paid > 0 ? 'Partial Payment' : 'Unpaid')),
            ],
            'View fee payments',
            route('parent.fees.index'),
            'payment_confirmation'
        );
    }

    public function examCompleted(Student $student, Exam $exam, Result $result, int $maxScore): void
    {
        $student->loadMissing(['user', 'parent']);
        $guardian = $student->parent;
        if (!$guardian) {
            return;
        }

        $this->send(
            $guardian,
            'A learning check-in is complete',
            $student->user->name . ' completed ' . $exam->title . '.',
            [
                'Score: ' . $result->score . ' out of ' . $maxScore,
                'Encourage your learner to celebrate their effort.',
            ],
            'View learning progress',
            route('parent.iep.index'),
            'exam_completion'
        );
    }

    public function progressReport(Student $student, string $title, string $summary): void
    {
        $student->loadMissing(['user', 'parent']);
        $guardian = $student->parent;
        if (!$guardian) {
            return;
        }

        $this->send(
            $guardian,
            $title,
            'A new school update is available for ' . $student->user->name . '.',
            [$summary],
            'View learner updates',
            route('parent.checkins.index'),
            'progress_report'
        );
    }

    private function send(
        User $recipient,
        string $title,
        string $greeting,
        array $lines,
        string $actionText,
        string $actionUrl,
        string $event,
    ): void {
        try {
            Mail::to($recipient->email)->send(new ParentNotificationMail(
                $title,
                $greeting,
                $lines,
                $actionText,
                $actionUrl,
            ));
        } catch (Throwable $exception) {
            Log::warning('School notification delivery failed.', [
                'event' => $event,
                'user_id' => $recipient->id,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
