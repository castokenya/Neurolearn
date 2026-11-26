<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubStream;
use App\Models\FeePayment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminDashboardController extends Controller
{
    /**
     * 1. Executive Overview Page (/admin/dashboard)
     */
    public function index()
    {
        $stats = [
            'total_students'    => Student::count(),
            'high_challenge_2e' => Student::where('learning_track', 'high_challenge_2e')->count(),
            'visual_pin_users'  => Student::where('accessibility_mode', 'visual_pin')->count(),
            'active_classes'    => SchoolClass::count(),
            'fees_collected'    => FeePayment::sum('amount_paid'),
            'fees_pending'      => FeePayment::selectRaw('COALESCE(SUM(CASE WHEN amount_due > amount_paid THEN amount_due - amount_paid ELSE 0 END), 0) as pending')->value('pending'),
        ];

        $recentPayments = FeePayment::with(['student.user', 'guardian'])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentPayments'));
    }

    /**
     * 2. Separate Admit Learner Page (/admin/students/create)
     */
    public function createStudent()
    {
        $classes = SchoolClass::all();

        // Auto-generate next sequential Student ID (e.g., NLH-2026-001)
        $nextNumber    = (Student::max('id') ?? 0) + 1;
        $nextStudentId = 'NLH-' . date('Y') . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        return view('admin.admit', compact('classes', 'nextStudentId'));
    }

    /**
     * 3. Separate Enrolled Students Directory Page (/admin/students)
     */
    public function students()
    {
        $students = Student::with(['user', 'parent', 'schoolClass'])->latest()->get();
        $classes  = SchoolClass::all();

        return view('admin.students', compact('students', 'classes'));
    }

    /**
     * Save New Learner, Link Guardian, and Generate Initial Fee Invoice
     */
    public function storeStudent(Request $request, SchoolNotificationService $notifications)
    {
        $request->validate([
            'student_name'       => 'required|string|max:255',
            'student_email'      => 'required|email|unique:users,email',
            'admission_number'   => 'required|string|unique:students,admission_number',
            'class_id'           => 'nullable|exists:school_classes,id',
            'learning_track'     => 'required|in:balanced,high_challenge_2e,visual_step_by_step,audio_guided',
            'accessibility_mode' => 'required|in:calm,high_contrast,screen_reader,visual_pin',
            'visual_pin'         => 'nullable|string|max:50',
            'initial_fee_due'    => 'nullable|numeric|min:0',
            'parent_name'        => 'nullable|string|max:255',
            'parent_email'       => 'nullable|email',
            'parent_phone'       => 'nullable|string|max:30',
            'parent_password'    => 'nullable|string|min:8|max:255',
        ]);

        $studentPassword = Str::password(12);
        $admission = DB::transaction(function () use ($request, $studentPassword) {
            $parentId = null;
            $guardianEmail = null;
            $guardianPassword = null;
            $guardianReused = false;

            if ($request->filled('parent_email')) {
                $guardianEmail = strtolower(trim($request->parent_email));
                $existingGuardian = User::where('email', $guardianEmail)->first();

                if ($existingGuardian && $existingGuardian->role !== 'parent') {
                    throw ValidationException::withMessages([
                        'parent_email' => 'This email is already used by a non-guardian account.',
                    ]);
                }

                $guardianReused = $existingGuardian !== null;
                $guardianPassword = $guardianReused
                    ? null
                    : ($request->input('parent_password') ?: Str::password(12));
                $guardianAttributes = [
                    'name' => $request->parent_name ?: 'Parent Guardian',
                    'role' => 'parent',
                    'phone' => $request->parent_phone,
                ];
                if (!$guardianReused) {
                    $guardianAttributes['password'] = Hash::make($guardianPassword);
                }
                $parentUser = User::firstOrCreate(['email' => $guardianEmail], $guardianAttributes);
                $parentId = $parentUser->id;
            }

            $studentUser = User::create([
                'name'     => $request->student_name,
                'email'    => $request->student_email,
                'role'     => 'student',
                'password' => Hash::make($studentPassword),
            ]);

            $student = Student::create([
                'user_id'             => $studentUser->id,
                'parent_id'           => $parentId,
                'class_id'            => $request->class_id,
                'admission_number'    => $request->admission_number,
                'learning_track'      => $request->learning_track,
                'accessibility_mode'  => $request->accessibility_mode,
                'visual_pin'          => $request->visual_pin ?: 'star-rocket-cat',
                'audio_narration'     => $request->boolean('audio_narration'),
                'sensory_preferences' => [
                    'prefers_literal' => true,
                    'calm_default'    => $request->accessibility_mode === 'calm',
                ],
                'points'              => 0,
                'streak_days'         => 1,
            ]);

            // Create initial Term Fee record so Admin & Guardian can track payments
            FeePayment::create([
                'student_id'  => $student->id,
                'guardian_id' => $parentId,
                'term'        => 'Term 1 - ' . date('Y'),
                'amount_due'  => $request->input('initial_fee_due', 25000),
                'amount_paid' => 0,
                'status'      => 'pending',
            ]);

            return [
                'student_id' => $student->id,
                'student_user_id' => $studentUser->id,
                'guardian_id' => $parentId,
                'guardian_password' => $guardianPassword,
            ];
        });

        $student = Student::findOrFail($admission['student_id']);
        $studentUser = User::findOrFail($admission['student_user_id']);
        $guardian = $admission['guardian_id'] ? User::find($admission['guardian_id']) : null;
        $notifications->admission(
            $student,
            $studentUser,
            $guardian,
            $studentPassword,
            $admission['guardian_password'],
        );

        $message = "Learner admitted with ID {$request->admission_number}.";
        if ($admission['guardian_id'] && $admission['guardian_password'] === null) {
            $message .= ' Existing guardian account reused; its password was not changed.';
        }

        return redirect()->route('admin.students.index')->with('success', $message);
    }

    public function linkGuardian(Request $request, Student $student, SchoolNotificationService $notifications)
    {
        $validated = $request->validate([
            'parent_email' => 'required|email|max:255',
            'parent_name' => 'nullable|string|max:255',
            'parent_phone' => 'nullable|string|max:30',
            'parent_password' => 'nullable|string|min:8|max:255',
        ]);

        $validated += [
            'parent_name' => null,
            'parent_phone' => null,
            'parent_password' => null,
        ];

        $guardianDetails = DB::transaction(function () use ($validated, $student) {
            $email = strtolower(trim($validated['parent_email']));
            $guardian = User::where('email', $email)->lockForUpdate()->first();
            $created = false;

            if ($guardian && $guardian->role !== 'parent') {
                throw ValidationException::withMessages([
                    'parent_email' => 'This email is already used by a non-guardian account.',
                ]);
            }

            $passwordToShare = null;
            if (!$guardian) {
                $created = true;
                $passwordToShare = $validated['parent_password'] ?? Str::password(12);
                $guardian = User::create([
                    'name' => $validated['parent_name'] ?: 'Parent Guardian',
                    'email' => $email,
                    'phone' => $validated['parent_phone'] ?? null,
                    'role' => 'parent',
                    'password' => Hash::make($passwordToShare),
                ]);
            } else {
                $updates = [];
                if (!empty($validated['parent_name'])) {
                    $updates['name'] = $validated['parent_name'];
                }
                if (!empty($validated['parent_phone'])) {
                    $updates['phone'] = $validated['parent_phone'];
                }
                if (!empty($validated['parent_password'])) {
                    $updates['password'] = Hash::make($validated['parent_password']);
                    $passwordToShare = $validated['parent_password'];
                }
                if ($updates) {
                    $guardian->update($updates);
                }
            }

            $student->parent()->associate($guardian);
            $student->save();
            FeePayment::where('student_id', $student->id)->update(['guardian_id' => $guardian->id]);

            return [
                'id' => $guardian->id,
                'email' => $guardian->email,
                'password' => $passwordToShare,
                'created' => $created,
            ];
        });

        $guardian = User::findOrFail($guardianDetails['id']);
        if ($guardianDetails['created'] && $guardianDetails['password']) {
            $notifications->guardianAccountCreated($guardian, $student, $guardianDetails['password']);
        } elseif ($guardianDetails['password']) {
            $notifications->passwordUpdated($guardian);
        }

        $message = "Guardian account {$guardianDetails['email']} linked to {$student->admission_number}.";
        $message .= $guardianDetails['password']
            ? ' The guardian password was updated; they can sign in with the new password.'
            : ' Existing guardian password was not changed.';

        return back()->with('success', $message);
    }

    /**
     * 4. Separate Staff & Support Classes Page (/admin/classes)
     */
    public function classes()
    {
        $classes  = SchoolClass::with('teacher')->withCount('students')->get();
        $teachers = User::where('role', 'teacher')->latest()->get();

        return view('admin.classes', compact('classes', 'teachers'));
    }

    public function storeTeacher(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'phone'    => 'nullable|string|max:30',
            'password' => 'nullable|string|min:8',
        ]);

        $plainPassword = $request->filled('password')
            ? $request->password
            : Str::password(10);

        User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'phone'    => $request->phone,
            'role'     => 'teacher',
            'password' => Hash::make($plainPassword),
        ]);

        return back()->with('success', "Teacher account created for {$request->email}. Temporary Password: {$plainPassword}");
    }

    // In AdminDashboardController.php -> storeClass()
    public function storeClass(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:120|unique:school_classes,name',
            'teacher_id' => 'nullable|exists:users,id',
        ]);

        SchoolClass::create([
            'name'         => $request->name,
            'support_tier' => $request->support_tier ?? 'Standard Grade',
            'teacher_id'   => $request->teacher_id,
        ]);

        return back()->with('success', "Grade '{$request->name}' created successfully.");
    }
    /**
     * 5. Separate Clubs & Broadcasts Page (/admin/clubs)
     */
    public function clubs()
    {
        $clubs       = Club::withCount('students')->latest()->get();
        $liveStreams = ClubStream::with('club')->where('is_live', true)->latest()->get();

        return view('admin.clubs', compact('clubs', 'liveStreams'));
    }

    public function storeClub(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:120',
            'category'         => 'required|string|max:60',
            'description'      => 'required|string|max:500',
            'meeting_schedule' => 'nullable|string|max:120',
        ]);

        Club::create([
            'name'             => $request->name,
            'category'         => $request->category,
            'description'      => $request->description,
            'meeting_schedule' => $request->meeting_schedule ?: 'Wednesdays • 2:00 PM',
            'xp_bonus'         => 25,
        ]);

        return back()->with('success', 'Club launched.');
    }

    public function storeStream(Request $request)
    {
        $request->validate([
            'club_id'    => 'required|exists:clubs,id',
            'title'      => 'required|string|max:200',
            'stream_url' => 'required|url',
        ]);

        ClubStream::where('is_live', true)->update(['is_live' => false]);

        ClubStream::create([
            'club_id'    => $request->club_id,
            'started_by' => Auth::id(),
            'title'      => $request->title,
            'stream_url' => $request->stream_url,
            'is_live'    => true,
        ]);

        return back()->with('success', 'Live campus broadcast started!');
    }

    public function endStream(ClubStream $stream)
    {
        $stream->update(['is_live' => false]);

        return back()->with('success', 'Live broadcast ended.');
    }

    /**
     * 6. Separate Fees & Guardian Payments Page (/admin/fees)
     */
    public function fees()
    {
        $students = Student::with(['user', 'parent', 'schoolClass'])->get();
        $payments = FeePayment::with(['student.user', 'guardian'])->latest()->get();

        $totalDue       = $payments->sum('amount_due');
        $totalCollected = $payments->sum('amount_paid');
        $totalPending   = $payments->sum(
            fn (FeePayment $payment) => max(0, (float) $payment->amount_due - (float) $payment->amount_paid)
        );

        // Invoices/guardians where amount_paid < amount_due (or status is pending/partial)
        $unpaidAccounts = $payments->filter(function ($payment) {
            return (float) $payment->amount_paid < (float) $payment->amount_due;
        });

        $paidAccountsCount = $payments->filter(function ($payment) {
            return (float) $payment->amount_paid >= (float) $payment->amount_due && (float) $payment->amount_due > 0;
        })->count();

        $feeStats = [
            'collected'      => $totalCollected,
            'pending'        => $totalPending,
            'unpaid_parents' => $unpaidAccounts->count(),
            'cleared_count'  => $paidAccountsCount,
        ];

        return view('admin.fees', compact('students', 'payments', 'unpaidAccounts', 'feeStats'));
    }

    public function storeFeePayment(Request $request)
    {
        $request->validate([
            'student_id'      => 'required|exists:students,id',
            'term'            => 'required|string|max:50',
            'amount_paid'     => 'required|numeric|min:1',
            'payment_method'  => 'required|in:mpesa,bank_transfer,card,cash,bursary',
            'transaction_ref' => 'nullable|string|max:80',
        ]);

        $student = Student::findOrFail($request->student_id);

        $invoice = FeePayment::firstOrCreate(
            ['student_id' => $student->id, 'term' => $request->term],
            ['guardian_id' => $student->parent_id, 'amount_due' => 25000, 'amount_paid' => 0]
        );

        $newPaidTotal = $invoice->amount_paid + $request->amount_paid;
        $status       = $newPaidTotal >= $invoice->amount_due ? 'paid' : 'partial';

        $invoice->update([
            'guardian_id'     => $student->parent_id,
            'amount_paid'     => $newPaidTotal,
            'payment_method'  => $request->payment_method,
            'transaction_ref' => $request->filled('transaction_ref') ? strtoupper($request->transaction_ref) : null,
            'status'          => $status,
            'paid_at'         => $status === 'paid' ? now() : $invoice->paid_at,
        ]);

        return back()->with('success', 'Payment of KES ' . number_format($request->amount_paid) . " recorded for {$student->user->name}.");
    }
}
