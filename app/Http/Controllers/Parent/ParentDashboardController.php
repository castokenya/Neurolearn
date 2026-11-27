<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\FeePayment;
use App\Models\IepMilestone;
use App\Models\Result;
use App\Models\Student;
use App\Models\StudentProgressLog;
use App\Services\NeuroAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ParentDashboardController extends Controller
{
    private function linkedStudents()
    {
        return Student::with(['user', 'schoolClass.teacher'])
            ->where('parent_id', Auth::id())
            ->get();
    }

    /**
     * 1. Parent Overview (/parent/dashboard)
     */
    public function index()
    {
        $children   = $this->linkedStudents();
        $studentIds = $children->pluck('id');

        $todayAttendances = Attendance::whereIn('student_id', $studentIds)
            ->whereDate('date', today())
            ->get()
            ->keyBy('student_id');

        $recentPulses = StudentProgressLog::with(['student.user', 'teacher'])
            ->whereIn('student_id', $studentIds)
            ->latest()
            ->take(5)
            ->get();

        $activeIepCount = IepMilestone::whereIn('student_id', $studentIds)
            ->where('status', 'in_progress')
            ->count();

        $invoices    = FeePayment::whereIn('student_id', $studentIds)->get();
        $feeBalance  = max(0, $invoices->sum('amount_due') - $invoices->sum('amount_paid'));
        $feeSummaryByStudent = $invoices->groupBy('student_id')->map(function ($payments) {
            $amountDue = $payments->sum('amount_due');
            $amountPaid = $payments->sum('amount_paid');
            $balance = max(0, $amountDue - $amountPaid);

            return [
                'balance' => $balance,
                'status' => $amountDue > 0 && $balance <= 0
                    ? 'Fully Paid'
                    : ($amountPaid > 0 ? 'Partial Payment' : 'Unpaid'),
            ];
        });
        $pendingPayments = FeePayment::whereIn('student_id', $studentIds)
            ->whereNotNull('checkout_request_id')
            ->where(function ($query) {
                $query->where('mpesa_status', 'pending')
                    ->orWhere(function ($legacyQuery) {
                        $legacyQuery->whereNull('mpesa_status')
                            ->whereNull('mpesa_receipt');
                    });
            })
            ->get(['id']);
        $unreadCount = StudentProgressLog::whereIn('student_id', $studentIds)
            ->whereNotNull('teacher_note')
            ->whereNull('parent_reply')
            ->count();

        return view('parent.dashboard', compact(
            'children',
            'todayAttendances',
            'recentPulses',
            'activeIepCount',
            'feeBalance',
            'feeSummaryByStudent',
            'pendingPayments',
            'unreadCount'
        ));
    }

    /**
     * 2. Two-Way Daily Check-Ins & Home Notes (/parent/check-ins)
     */
    public function checkIns(NeuroAiService $neuroAi)
    {
        $children   = $this->linkedStudents();
        $studentIds = $children->pluck('id');
        $insights = $children->mapWithKeys(fn (Student $child) => [
            $child->id => $neuroAi->generateParentProgressInsights($child),
        ]);

        $logs = StudentProgressLog::with(['student.user', 'teacher'])
            ->whereIn('student_id', $studentIds)
            ->latest()
            ->get();

        return view('parent.check-ins', compact('children', 'logs', 'insights'));
    }

    /**
     * Reply to a Teacher's Daily Pulse
     */
    public function replyCheckIn(Request $request, int $logId)
    {
        $studentIds = Student::where('parent_id', Auth::id())->select('id');
        $log = StudentProgressLog::whereIn('student_id', $studentIds)->findOrFail($logId);

        $request->validate([
            'parent_reply' => 'required|string|max:1000',
        ]);

        $log->update([
            'parent_id'         => Auth::id(),
            'parent_reply'      => $request->parent_reply,
            'parent_replied_at' => now(),
        ]);

        return back()->with('success', 'Your reply has been sent to the class teacher.');
    }

    /**
     * Send a New Morning / Home Context Note to the Teacher
     */
    public function storeParentNote(Request $request)
    {
        $validated = $request->validate([
            'student_id'  => 'required|integer',
            'mood_status' => 'required|string|max:80',
            'parent_note' => 'required|string|max:1000',
        ]);

        $student = Student::with(['user', 'schoolClass'])
            ->where('parent_id', Auth::id())
            ->findOrFail($validated['student_id']);

        if (!$student->schoolClass?->teacher_id) {
            return back()
                ->withErrors(['student_id' => 'A class teacher must be assigned before sharing a home context note.'])
                ->withInput();
        }

        StudentProgressLog::create([
            'student_id'        => $student->id,
            'teacher_id'        => $student->schoolClass->teacher_id,
            'parent_id'         => Auth::id(),
            'mood_status'       => $request->mood_status,
            'learning_response' => 'Home Morning Check-In',
            'teacher_note'      => '',
            'parent_reply'      => $request->parent_note,
            'parent_replied_at' => now(),
        ]);

        return back()->with('success', "Morning context note shared with {$student->user->name}'s teacher.");
    }

    /**
     * 3. IEP Milestones, Attendance & Exam Progress (/parent/iep)
     */
    public function iep(NeuroAiService $neuroAi)
    {
        $children   = $this->linkedStudents();
        $studentIds = $children->pluck('id');
        $insights = $children->mapWithKeys(fn (Student $child) => [
            $child->id => $neuroAi->generateParentProgressInsights($child),
        ]);

        $milestones = IepMilestone::with('student.user')
            ->whereIn('student_id', $studentIds)
            ->latest()
            ->get();

        $recentAttendances = Attendance::with('student.user')
            ->whereIn('student_id', $studentIds)
            ->latest('date')
            ->take(14)
            ->get();

        $results = Result::with(['student.user', 'exam'])
            ->whereIn('student_id', $studentIds)
            ->latest()
            ->get();

        return view('parent.iep', compact('children', 'milestones', 'recentAttendances', 'results', 'insights'));
    }

    /**
     * 4. Fees & Invoices (/parent/fees)
     */
    public function fees()
    {
        $children   = $this->linkedStudents();
        $studentIds = $children->pluck('id');

        $invoices = FeePayment::with('student.user')
            ->whereIn('student_id', $studentIds)
            ->latest()
            ->get();

        $totalDue       = $invoices->sum('amount_due');
        $totalPaid      = $invoices->sum('amount_paid');
        $totalRemaining = $invoices->sum(
            fn (FeePayment $invoice) => max(0, (float) $invoice->amount_due - (float) $invoice->amount_paid)
        );

        return view('parent.fees', compact('children', 'invoices', 'totalDue', 'totalPaid', 'totalRemaining'));
    }
}
