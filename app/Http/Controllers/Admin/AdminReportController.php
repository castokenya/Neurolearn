<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeePayment;
use App\Models\Student;

class AdminReportController extends Controller
{
    public function index()
    {
        return view('admin.reports');
    }

    public function feeBalances()
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Learner', 'Admission number', 'Term', 'Guardian', 'Guardian email', 'Guardian phone', 'Amount due', 'Amount paid', 'Balance', 'Payment status']);
            FeePayment::with(['student.user', 'guardian'])
                ->whereRaw('amount_due > amount_paid')
                ->orderBy('student_id')
                ->chunk(500, function ($payments) use ($output) {
                    foreach ($payments as $payment) {
                        fputcsv($output, [
                            $payment->student->user->name,
                            $payment->student->admission_number,
                            $payment->term,
                            $payment->guardian->name ?? 'Unlinked',
                            $payment->guardian->email ?? '',
                            $payment->guardian->phone ?? '',
                            $payment->amount_due,
                            $payment->amount_paid,
                            max(0, $payment->amount_due - $payment->amount_paid),
                            $payment->status,
                        ]);
                    }
                });
            fclose($output);
        }, 'fee-balances-unpaid-guardians.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function attendanceSummary()
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Learner', 'Admission number', 'Class', 'Present days', 'Sensory rest days', 'Absent days', '100% battery', '60% battery', 'Low battery']);
            $students = Student::with(['user', 'schoolClass'])
                ->withCount([
                    'attendances as present_days' => fn ($query) => $query->where('status', 'present'),
                    'attendances as sensory_rest_days' => fn ($query) => $query->where('status', 'sensory_rest'),
                    'attendances as absent_days' => fn ($query) => $query->where('status', 'absent'),
                    'attendances as full_battery_days' => fn ($query) => $query->where('energy_battery', '100%'),
                    'attendances as medium_battery_days' => fn ($query) => $query->where('energy_battery', '60%'),
                    'attendances as low_battery_days' => fn ($query) => $query->where('energy_battery', 'low_battery'),
                ])
                ->orderBy('admission_number');

            $students->chunk(500, function ($learners) use ($output) {
                foreach ($learners as $student) {
                    fputcsv($output, [
                        $student->user->name,
                        $student->admission_number,
                        $student->schoolClass->name ?? 'Unassigned',
                        $student->present_days,
                        $student->sensory_rest_days,
                        $student->absent_days,
                        $student->full_battery_days,
                        $student->medium_battery_days,
                        $student->low_battery_days,
                    ]);
                }
            });
            fclose($output);
        }, 'school-attendance-summary.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
