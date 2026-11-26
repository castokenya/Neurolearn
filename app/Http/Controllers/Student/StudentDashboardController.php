<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Club;
use App\Models\ClubChallenge;
use App\Models\ClubChallengeHint;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\GazettePost;
use App\Models\IepMilestone;
use App\Models\Result;
use App\Models\Student;
use App\Services\NeuroAiService;
use App\Services\SchoolNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentDashboardController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private function student(): Student
    {
        return Student::with(['user', 'schoolClass.teacher'])
            ->where('user_id', Auth::id())
            ->firstOrFail();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. LEARNER HOME — /student/dashboard
    // ─────────────────────────────────────────────────────────────────────────

    public function dashboard()
    {
        $student = $this->student();

        // Today's attendance check-in (if already done)
        $todayCheckIn = Attendance::where('student_id', $student->id)
            ->whereDate('date', today())
            ->first();

        // Pending exams (published, not yet taken, for the student's class)
        $pendingExams = Exam::where('is_published', true)
            ->where(function ($q) use ($student) {
                $q->where('class_id', $student->class_id)
                  ->orWhere('student_id', $student->id);
            })
            ->whereDoesntHave('results', fn ($q) => $q->where('student_id', $student->id))
            ->with('schoolClass')
            ->latest()
            ->take(3)
            ->get();

        // Today's pending activities
        $pendingActivities = Activity::where('class_id', $student->class_id)
            ->whereDoesntHave('students', fn ($q) =>
                $q->where('student_id', $student->id)->where('status', 'completed')
            )
            ->where(function ($q) {
                $q->whereNull('due_date')->orWhereDate('due_date', '>=', today());
            })
            ->latest()
            ->take(3)
            ->get();

        // Active club challenges the student hasn't solved
        $activeClubChallenges = ClubChallenge::whereHas('club.students', fn ($q) =>
                $q->where('student_id', $student->id)
            )
            ->latest()
            ->take(3)
            ->get();

        return view('student.dashboard', compact(
            'student',
            'todayCheckIn',
            'pendingExams',
            'pendingActivities',
            'activeClubChallenges',
        ));
    }

    /**
     * POST /student/check-in
     * Student self-reports their energy battery.
     */
    public function checkIn(Request $request)
    {
        $request->validate([
            'energy' => ['required', 'in:100%,60%,low_battery'],
        ]);

        $student = $this->student();
        $energy  = $request->energy;
        $status  = $energy === 'low_battery' ? 'sensory_rest' : 'present';

        Attendance::updateOrCreate(
            ['student_id' => $student->id, 'date' => today()->toDateString()],
            ['status' => $status, 'energy_battery' => $energy]
        );

        $message = match ($energy) {
            '100%'       => 'Great! You are all set for a full day of learning! 🌟',
            '60%'        => 'Got it! Take it one step at a time today. 💚',
            'low_battery'=> 'Thanks for letting us know. It is okay to rest. Your teacher has been notified.',
        };

        return redirect()->route('student.dashboard')->with('checkin_success', $message);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. EXAMS — /student/exams
    // ─────────────────────────────────────────────────────────────────────────

    public function exams()
    {
        $student = $this->student();

        $exams = Exam::where('is_published', true)
            ->where(function ($q) use ($student) {
                $q->where('class_id', $student->class_id)
                  ->orWhere('student_id', $student->id);
            })
            ->with(['questions', 'results' => fn ($q) => $q->where('student_id', $student->id)])
            ->latest()
            ->get();

        return view('student.exams', compact('student', 'exams'));
    }

    /**
     * GET /student/exams/{exam}  — Distraction-free exam runner
     */
    public function takeExam(Exam $exam)
    {
        $student = $this->student();
        $this->authorizeExam($exam, $student);

        // If already taken, redirect to dashboard with message
        $existing = Result::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing) {
            return redirect()->route('student.exams')
                ->with('info', 'You have already finished that exam!');
        }

        $exam->load('questions');

        return view('student.exam-take', compact('student', 'exam'));
    }

    /**
     * POST /student/exams/{exam}/submit
     */
    public function submitExam(Request $request, Exam $exam, SchoolNotificationService $notifications)
    {
        $student = $this->student();
        $this->authorizeExam($exam, $student);

        // Guard against double-submission
        if (Result::where('exam_id', $exam->id)->where('student_id', $student->id)->exists()) {
            return redirect()->route('student.exams')->with('info', 'Already submitted!');
        }

        $exam->load('questions');
        $answers    = $request->input('answers', []);
        $totalScore = 0;
        $maxScore   = 0;
        $graded     = [];

        foreach ($exam->questions as $q) {
            $maxScore    += $q->points;
            $given        = $answers[$q->id] ?? null;
            $correct      = $given === $q->correct_answer;
            $earned       = $correct ? $q->points : 0;
            $totalScore  += $earned;

            $graded[$q->id] = [
                'question'       => $q->question_text,
                'given'          => $given,
                'correct_answer' => $q->correct_answer,
                'is_correct'     => $correct,
                'points_earned'  => $earned,
                'points_max'     => $q->points,
            ];
        }

        $result = Result::create([
            'exam_id'      => $exam->id,
            'student_id'   => $student->id,
            'score'        => $totalScore,
            'answers'      => $graded,
            'completed_at' => now(),
        ]);
        $notifications->examCompleted($student, $exam, $result, $maxScore);

        // Award XP — 1 XP per point earned, minimum 5
        $xpEarned = max(5, (int) round($totalScore / max(1, $maxScore) * 50));
        $student->increment('points', $xpEarned);
        $this->maybeUpdateStreak($student);

        return redirect()->route('student.exam.result', $exam)
            ->with([
                'score'      => $totalScore,
                'max_score'  => $maxScore,
                'xp_earned'  => $xpEarned,
                'graded'     => $graded,
            ]);
    }

    /**
     * GET /student/exams/{exam}/result — Calm encouraging summary
     */
    public function examResult(Exam $exam)
    {
        $student = $this->student();

        $result = Result::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $exam->load('questions');

        return view('student.exam-result', compact('student', 'exam', 'result'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. AUTISM SUPPORT ACTIVITIES — /student/activities
    // ─────────────────────────────────────────────────────────────────────────

    public function activities()
    {
        $student = $this->student();

        // Activity types map to kid-friendly pillar names
        $allActivities = Activity::where('class_id', $student->class_id)
            ->where(function ($q) {
                $q->whereNull('due_date')->orWhereDate('due_date', '>=', today());
            })
            ->get();

        // Annotate completion status for this student
        $completedIds = DB::table('activity_student')
            ->where('student_id', $student->id)
            ->where('status', 'completed')
            ->pluck('activity_id')
            ->toArray();

        $activities = $allActivities->map(function ($a) use ($completedIds) {
            $a->is_completed = in_array($a->id, $completedIds);
            $a->pillar_label = match ($a->activity_type) {
                'sensory_task'      => 'Need a Quiet Break',
                '2e_deep_dive'      => 'Extra Challenge',
                'visual_worksheet'  => 'Picture & Step Guide',
                'group_activity'    => 'Social Skills',
                default             => 'Learning Activity',
            };
            $a->pillar_icon = match ($a->activity_type) {
                'sensory_task'     => 'bi-moon-stars-fill',
                '2e_deep_dive'     => 'bi-lightning-charge-fill',
                'visual_worksheet' => 'bi-images',
                'group_activity'   => 'bi-people-fill',
                default            => 'bi-bookmark-fill',
            };
            return $a;
        });

        // Group by activity_type (kid label)
        $grouped = $activities->groupBy('pillar_label');

        return view('student.activities', compact('student', 'grouped', 'activities'));
    }

    /**
     * POST /student/activities/{activity}/complete
     */
    public function completeActivity(Activity $activity)
    {
        $student = $this->student();

        if ($student->class_id !== $activity->class_id) {
            abort(403, 'This activity is not for your class.');
        }

        $completed = DB::transaction(function () use ($student, $activity): bool {
            $lockedStudent = Student::whereKey($student->id)->lockForUpdate()->firstOrFail();
            $existing = DB::table('activity_student')
                ->where('activity_id', $activity->id)
                ->where('student_id', $lockedStudent->id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === 'completed') {
                return false;
            }

            DB::table('activity_student')->updateOrInsert(
                ['activity_id' => $activity->id, 'student_id' => $lockedStudent->id],
                ['status' => 'completed', 'completed_at' => now(), 'updated_at' => now(), 'created_at' => now()]
            );

            $lockedStudent->increment('points', $activity->xp_reward ?? 10);
            $this->maybeUpdateStreak($lockedStudent);

            return true;
        });

        if (!$completed) {
            return back()->with('success', 'This activity is already marked complete. No extra XP was added.');
        }

        return back()->with('success', "Great job completing \"{$activity->title}\"! +{$activity->xp_reward} XP ⭐");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. CLUBS & GAZETTE — /student/clubs
    // ─────────────────────────────────────────────────────────────────────────

    public function clubs()
    {
        $student = $this->student();

        $clubs = Club::with(['students', 'challenges', 'streams' => fn ($q) => $q->where('is_live', true)])
            ->get()
            ->map(function ($club) use ($student) {
                $club->is_member    = $club->students->contains('id', $student->id);
                $club->member_count = $club->students->count();
                return $club;
            });

        return view('student.clubs', compact('student', 'clubs'));
    }

    /**
     * GET /student/gazette
     */
    public function gazetteIndex()
    {
        $student = $this->student();
        $gazettePosts = GazettePost::where('status', 'published')
            ->with('student.user')
            ->latest()
            ->paginate(10);

        return view('student.gazette', compact('student', 'gazettePosts'));
    }

    /**
     * GET /student/clubs/{club}
     */
    public function showClub(Club $club)
    {
        $student = $this->student();

        $club->load(['students', 'challenges', 'streams' => fn ($q) => $q->where('is_live', true),
                     'posts' => fn ($q) => $q->where('is_published', true)->with('student.user')]);

        $isMember = $club->students->contains('id', $student->id);

        // Per-challenge hint progress for this student
        $hintProgress = ClubChallengeHint::where('student_id', $student->id)
            ->whereIn('club_challenge_id', $club->challenges->pluck('id'))
            ->pluck('hint_level', 'club_challenge_id');

        return view('student.club-show', compact('student', 'club', 'isMember', 'hintProgress'));
    }

    /**
     * POST /student/clubs/{club}/join
     */
    public function joinClub(Club $club)
    {
        $student = $this->student();

        if (!$club->students()->where('student_id', $student->id)->exists()) {
            $club->students()->attach($student->id, ['role' => 'Member']);
            $student->increment('points', 10);
        }

        return back()->with('success', "Welcome to {$club->name}! +10 XP 🎉");
    }

    /**
     * POST /student/clubs/challenges/{challenge}/hint
     * Reveal the next progressive hint for a club challenge.
     */
    public function requestHint(Request $request, ClubChallenge $challenge)
    {
        $student = $this->student();

        // Ensure student is in this club
        if (!$challenge->club->students()->where('student_id', $student->id)->exists()) {
            return response()->json(['error' => 'Join the club first to get hints.'], 403);
        }

        $hintRecord = ClubChallengeHint::firstOrNew([
            'club_challenge_id' => $challenge->id,
            'student_id'        => $student->id,
        ]);

        $currentLevel = $hintRecord->exists ? $hintRecord->hint_level : 0;
        $maxHints     = count($challenge->hint_steps ?? []);

        if ($currentLevel >= $maxHints) {
            return response()->json([
                'hint'        => 'You have used all the hints for this challenge. Try submitting your best answer!',
                'hint_level'  => $currentLevel,
                'max_hints'   => $maxHints,
                'at_max'      => true,
            ]);
        }

        $nextLevel                = $currentLevel + 1;
        $hintRecord->hint_level   = $nextLevel;
        $hintRecord->save();

        $hintText = $challenge->hint_steps[$nextLevel - 1] ?? 'No more hints available.';

        return response()->json([
            'hint'       => $hintText,
            'hint_level' => $nextLevel,
            'max_hints'  => $maxHints,
            'at_max'     => $nextLevel >= $maxHints,
        ]);
    }

    /**
     * POST /student/gazette — Submit a gazette contribution
     */
    public function submitGazette(Request $request)
    {
        $request->validate([
            'title'    => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:Story,Poem,Chess Recap,Puzzle,Campus News'],
            'content'  => ['required', 'string', 'min:20', 'max:3000'],
        ]);

        $student = $this->student();

        GazettePost::create([
            'student_id' => $student->id,
            'title'      => $request->title,
            'category'   => $request->category,
            'content'    => $request->content,
            'status'     => 'pending',
        ]);

        return redirect()->route('student.gazette.index')
            ->with('success', 'Your story has been sent to your teacher for review! 📝');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. MY GOALS (IEP) — /student/iep
    // ─────────────────────────────────────────────────────────────────────────

    public function iep()
    {
        $student = $this->student();

        $milestones = IepMilestone::where('student_id', $student->id)
            ->orderBy('status')
            ->orderBy('domain')
            ->get()
            ->map(function ($m) {
                // Map domain names to kid-friendly labels
                $m->kid_domain = match (true) {
                    str_contains(strtolower($m->domain), 'sensory')       => 'Feeling Calm',
                    str_contains(strtolower($m->domain), 'communication') => 'Speaking & Listening',
                    str_contains(strtolower($m->domain), 'executive')     => 'Getting Organised',
                    str_contains(strtolower($m->domain), 'academic')      => 'School Learning',
                    str_contains(strtolower($m->domain), 'social')        => 'Working With Others',
                    default                                                 => $m->domain,
                };
                $m->badge_color = $m->status === 'achieved' ? 'emerald' : 'amber';
                return $m;
            });

        $achieved = $milestones->where('status', 'achieved')->count();
        $total    = $milestones->count();

        return view('student.iep', compact('student', 'milestones', 'achieved', 'total'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 6. AI STUDY HELPER — POST /student/ai-helper
    // ─────────────────────────────────────────────────────────────────────────

    public function aiHelper(Request $request, NeuroAiService $ai)
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:1000'],
        ]);

        $student = $this->student();

        try {
            $reply = $ai->explainForLearner(
                $validated['prompt'],
                $student->kid_track_label,
                $student->age
            );
        } catch (\Throwable $exception) {
            Log::error('Student AI helper could not generate a reply.', [
                'student_id' => $student->id,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            $reply = 'The Study Helper is not available right now. Please try again in a little while or ask your teacher for help.';
        }

        return response()->json(['reply' => $reply]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private function authorizeExam(Exam $exam, Student $student): void
    {
        $allowed = $exam->is_published &&
                   ($exam->class_id === $student->class_id || $exam->student_id === $student->id);

        if (!$allowed) {
            abort(403, 'This exam is not available for you.');
        }
    }

    /**
     * Update streak_days if the student hasn't logged any action today already.
     */
    private function maybeUpdateStreak(Student $student): void
    {
        $lastAction = $student->updated_at?->isToday();
        if (!$lastAction) {
            $yesterday = Attendance::where('student_id', $student->id)
                ->whereDate('date', today()->subDay())
                ->exists();

            if ($yesterday) {
                $student->increment('streak_days');
            } else {
                $student->update(['streak_days' => 1]);
            }
        }
        $student->touch();
    }
}
