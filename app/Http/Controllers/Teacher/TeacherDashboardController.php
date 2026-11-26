<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClubPost;
use App\Models\ClubStream;
use App\Models\IepMilestone;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentProgressLog;
use App\Services\NeuroAiService;
use App\Services\SchoolNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeacherDashboardController extends Controller
{
    private function assignedStudents()
    {
        return $this->assignedStudentQuery()->get();
    }

    private function assignedStudentQuery()
    {
        $teacherId = Auth::id();
        $classIds  = SchoolClass::where('teacher_id', $teacherId)->pluck('id');

        return Student::with(['user', 'parent', 'schoolClass', 'iqAssessments'])
            ->whereIn('class_id', $classIds);
    }

    /**
     * 1. Teacher Overview Page (/teacher/dashboard)
     */
    public function index()
    {
        $teacherId = Auth::id();
        $classes   = SchoolClass::where('teacher_id', $teacherId)->withCount('students')->get();
        $students  = $this->assignedStudents();

        $stats = [
            'assigned_classes' => $classes->count(),
            'total_learners'   => $students->count(),
            'two_e_learners'   => $students->where('learning_track', 'high_challenge_2e')->count(),
            'active_ieps'      => IepMilestone::whereIn('student_id', $students->pluck('id'))
                ->where('status', '!=', 'achieved')
                ->count(),
        ];

        $recentLogs = StudentProgressLog::with(['student.user', 'parent'])
            ->where('teacher_id', $teacherId)
            ->whereIn('student_id', $students->pluck('id'))
            ->latest()
            ->take(5)
            ->get();

        return view('teacher.dashboard', compact('stats', 'recentLogs'));
    }

    /**
     * 2. Separate Classes & Learner Roster Page (/teacher/classes)
     */
    public function classes()
    {
        $teacherId = Auth::id();
        $classes   = SchoolClass::where('teacher_id', $teacherId)
            ->with(['students.user', 'students.parent', 'students.iqAssessments'])
            ->get();

        return view('teacher.classes', compact('classes'));
    }

    public function learnerInsights(Student $student, NeuroAiService $neuroAi)
    {
        $student = $this->assignedStudentQuery()->findOrFail($student->id);
        $insights = $neuroAi->generateTeacherLearnerInsights($student);

        return view('teacher.learner-insights', compact('student', 'insights'));
    }

    /**
     * 3. Assigned Learners' Clubs & Live Campus Broadcasts (/teacher/clubs)
     */
    public function clubs()
    {
        $students = $this->assignedStudents()->load('clubs');
        $studentIds = $students->modelKeys();

        $liveStreams = ClubStream::with('club')
            ->where('is_live', true)
            ->latest()
            ->get();

        $recentPosts = ClubPost::with(['club', 'student.user'])
            ->whereIn('student_id', $studentIds)
            ->where('is_published', true)
            ->latest()
            ->take(10)
            ->get();

        $stats = [
            'participating_learners' => $students->filter(fn (Student $student) => $student->clubs->isNotEmpty())->count(),
            'club_memberships'       => $students->sum(fn (Student $student) => $student->clubs->count()),
            'published_posts'        => ClubPost::whereIn('student_id', $studentIds)
                ->where('is_published', true)
                ->count(),
            'active_broadcasts'      => $liveStreams->count(),
        ];

        return view('teacher.clubs', compact('stats', 'students', 'liveStreams', 'recentPosts'));
    }

    /**
     * 4. Separate Attendance, Sensory Battery & Parent Pulses Page (/teacher/check-ins)
     */
    public function checkIns()
    {
        $teacherId = Auth::id();
        $students  = $this->assignedStudents();
        $studentIds = $students->pluck('id');

        $todayAttendance = Attendance::with('student.user')
            ->whereIn('student_id', $studentIds)
            ->whereDate('date', today())
            ->latest()
            ->get();

        $progressLogs = StudentProgressLog::with(['student.user', 'parent'])
            ->where('teacher_id', $teacherId)
            ->whereIn('student_id', $studentIds)
            ->latest()
            ->take(15)
            ->get();

        return view('teacher.check-ins', compact('students', 'todayAttendance', 'progressLogs'));
    }

    public function storeAttendance(Request $request)
    {
        $request->validate([
            'student_id'     => 'required|integer',
            'date'           => 'required|date',
            'status'         => 'required|in:present,absent,sensory_rest',
            'energy_battery' => 'required|in:100%,60%,low_battery',
        ]);

        $student = $this->assignedStudentQuery()->findOrFail($request->student_id);
        Attendance::updateOrCreate(
            [
                'student_id' => $student->id,
                'date'       => $request->date,
            ],
            [
                'status'         => $request->status,
                'energy_battery' => $request->energy_battery,
            ]
        );

        return back()->with('success', 'Attendance & sensory battery saved.');
    }

    public function storeProgressLog(Request $request, SchoolNotificationService $notifications)
    {
        $request->validate([
            'student_id'        => 'required|integer',
            'mood_status'       => 'required|string|max:100',
            'learning_response' => 'required|string|max:120',
            'teacher_note'      => 'required|string|max:1000',
        ]);

        $student = $this->assignedStudentQuery()->findOrFail($request->student_id);

        StudentProgressLog::create([
            'student_id'        => $student->id,
            'teacher_id'        => Auth::id(),
            'parent_id'         => $student->parent_id,
            'mood_status'       => $request->mood_status,
            'learning_response' => $request->learning_response,
            'teacher_note'      => $request->teacher_note,
        ]);
        $notifications->progressReport(
            $student,
            'Daily progress update',
            $request->mood_status . '. ' . $request->learning_response . ' ' . $request->teacher_note
        );

        return back()->with('success', "Daily pulse sent to {$student->user->name}'s guardian.");
    }

    /**
     * 5. Separate IEP Milestones Page (/teacher/iep)
     */
    public function iep()
    {
        $students = $this->assignedStudents();
        $milestones = IepMilestone::with(['student.user', 'creator'])
            ->whereIn('student_id', $students->pluck('id'))
            ->latest()
            ->get();

        return view('teacher.iep', compact('students', 'milestones'));
    }

    public function storeMilestone(Request $request, SchoolNotificationService $notifications)
    {
        $request->validate([
            'student_id' => 'required|integer',
            'domain'     => 'required|string|max:100',
            'goal_title' => 'required|string|max:255',
        ]);

        $student = $this->assignedStudentQuery()->findOrFail($request->student_id);
        $milestone = IepMilestone::create([
            'student_id'       => $student->id,
            'created_by'       => Auth::id(),
            'domain'           => $request->domain,
            'goal_title'       => $request->goal_title,
            'progress_percent' => 0,
            'status'           => 'in_progress',
        ]);
        $notifications->progressReport(
            $student,
            'A learning goal was added',
            $milestone->goal_title . ' (' . $milestone->domain . ') is now in progress.'
        );

        return back()->with('success', 'IEP milestone added.');
    }

    public function updateMilestone(Request $request, IepMilestone $milestone, SchoolNotificationService $notifications)
    {
        $request->validate([
            'progress_percent' => 'required|integer|min:0|max:100',
            'status'           => 'required|in:in_progress,achieved',
        ]);

        $assignedStudentIds = Student::whereIn(
            'class_id',
            SchoolClass::where('teacher_id', Auth::id())->select('id')
        )->select('id');
        $milestone = IepMilestone::whereIn('student_id', $assignedStudentIds)->findOrFail($milestone->id);

        $milestone->update([
            'progress_percent' => $request->progress_percent,
            'status'           => $request->progress_percent >= 100 ? 'achieved' : $request->status,
        ]);
        $student = $milestone->student;
        $notifications->progressReport(
            $student,
            'A learning goal was updated',
            $milestone->goal_title . ' is ' . $milestone->progress_percent . '% complete (' . str_replace('_', ' ', $milestone->status) . ').'
        );

        return back()->with('success', 'IEP milestone updated.');
    }
}
