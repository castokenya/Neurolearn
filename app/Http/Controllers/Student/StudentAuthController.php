<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class StudentAuthController extends Controller
{
    /**
     * The PIN icons available for the picture-login grid.
     */
    public const PIN_ICONS = [
        'star'    => ['icon' => 'bi-star-fill',    'label' => 'Star',   'color' => 'text-amber-500'],
        'rocket'  => ['icon' => 'bi-rocket-fill',   'label' => 'Rocket', 'color' => 'text-indigo-500'],
        'cat'     => ['icon' => 'bi-emoji-smile',   'label' => 'Cat',    'color' => 'text-orange-400'],
        'tree'    => ['icon' => 'bi-tree-fill',     'label' => 'Tree',   'color' => 'text-green-600'],
        'book'    => ['icon' => 'bi-book-fill',     'label' => 'Book',   'color' => 'text-blue-500'],
        'sun'     => ['icon' => 'bi-sun-fill',      'label' => 'Sun',    'color' => 'text-yellow-500'],
        'fish'    => ['icon' => 'bi-water',         'label' => 'Fish',   'color' => 'text-cyan-500'],
        'house'   => ['icon' => 'bi-house-heart-fill', 'label' => 'House', 'color' => 'text-rose-400'],
        'heart'   => ['icon' => 'bi-heart-fill', 'label' => 'Heart', 'color' => 'text-rose-500'],
        'bird'    => ['icon' => 'bi-feather', 'label' => 'Bird', 'color' => 'text-sky-600'],
    ];

    /**
     * Show the picture-PIN login screen.
     * GET /student/picture-login
     */
    public function showPictureLogin()
    {
        // Only show students configured to use picture login.
        $students = Student::with('user')
            ->where(function ($q) {
                $q->where('accessibility_mode', 'visual_pin')
                  ->orWhereNotNull('picture_pin');
            })
            ->get()
            ->map(fn ($s) => [
                'id'               => $s->id,
                'name'             => $s->first_name,
                'full_name'        => $s->user->name,
                'admission_number' => $s->admission_number,
            ]);

        return view('student.picture-login', [
            'students' => $students,
            'icons'    => self::PIN_ICONS,
        ]);
    }

    /**
     * Validate the picture-PIN sequence and log the student in.
     * POST /student/picture-login
     */
    public function handlePictureLogin(Request $request)
    {
        $request->validate([
            'student_id' => ['required', 'integer'],
            'pin_input'  => ['required', 'string'],
        ]);

        $student = Student::with('user')->findOrFail($request->student_id);
        abort_unless($student->user->role === 'student', 404);

        $submittedPin = trim($request->pin_input);
        $expectedPin = $student->picture_pin
            ?: ($student->accessibility_mode === 'visual_pin' ? $student->visual_pin : null);
        $throttleKey = 'student-picture-login:' . $student->id . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()
                ->withInput(['student_id' => $student->id])
                ->withErrors(['pin_input' => 'Too many attempts. Please wait one minute and try again.']);
        }

        if (!$expectedPin || !hash_equals($expectedPin, $submittedPin)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput(['student_id' => $student->id])
                ->withErrors(['pin_input' => 'That picture sequence did not match. Please try again!']);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($student->user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('student.dashboard');
    }
}
