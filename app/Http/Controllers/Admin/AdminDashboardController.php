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
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminDashboardController extends Controller
{
    /**
     * 1. Executive Overview Page (/admin/dashboard)
     */
    public function index()
    {
        $stats = [
            'total_students' => Student::count(),
            'high_challenge_2e' => Student::where('learning_track', 'high_challenge_2e')->count(),
            'visual_pin_users' => Student::where('accessibility_mode', 'visual_pin')->count(),
            'active_classes' => SchoolClass::count(),
            'fees_collected' => FeePayment::sum('amount_paid'),
            'fees_pending' => FeePayment::selectRaw('COALESCE(SUM(CASE WHEN amount_due > amount_paid THEN amount_due - amount_paid ELSE 0 END), 0) as pending')->value('pending'),
        ];

        $recentPayments = FeePayment::with(['student.user', 'guardian'])
            ->latest()
            ->take(5)
            ->get();

        return response()
            ->view('admin.dashboard', compact('stats', 'recentPayments'))
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * 2. Separate Admit Learner Page (/admin/students/create)
     */
    public function createStudent()
    {
        $classes = SchoolClass::whereIn('name', SchoolClass::GRADE_NAMES)
            ->orderBy('name')
            ->get();

        // Auto-generate next sequential Student ID (e.g., NLH-2026-001)
        $nextNumber = (Student::max('id') ?? 0) + 1;
        $nextStudentId = 'NLH-'.date('Y').'-'.str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        return view('admin.admit', compact('classes', 'nextStudentId'));
    }

    /**
     * 3. Separate Enrolled Students Directory Page (/admin/students)
     */
    public function students()
    {
        $query = Student::with(['user', 'parent', 'schoolClass']);
        $search = trim((string) request()->query('search', ''));
        if ($search !== '') {
            $phoneSearch = $this->normalizePhone($search);
            $query->where(function ($studentQuery) use ($search, $phoneSearch) {
                $studentQuery
                    ->where('admission_number', 'like', '%'.$search.'%')
                    ->orWhere('guardian_name', 'like', '%'.$search.'%')
                    ->orWhere('guardian_phone', 'like', '%'.$search.'%')
                    ->orWhere('guardian_phone', 'like', '%'.$phoneSearch.'%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%'.$search.'%');
                    })
                    ->orWhereHas('parent', function ($parentQuery) use ($search, $phoneSearch) {
                        $parentQuery->where(function ($guardianQuery) use ($search, $phoneSearch) {
                            $guardianQuery
                                ->where('name', 'like', '%'.$search.'%')
                                ->orWhere('phone', 'like', '%'.$search.'%')
                                ->orWhere('phone', 'like', '%'.$phoneSearch.'%');
                        });
                    });
            });
        }

        $grade = request()->query('grade');
        if (in_array($grade, SchoolClass::GRADE_NAMES, true)) {
            $query->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('name', $grade));
        }

        $classId = filter_var(request()->query('class'), FILTER_VALIDATE_INT);
        if ($classId !== false && $classId > 0) {
            $query->whereIn('class_id', SchoolClass::whereIn('name', SchoolClass::GRADE_NAMES)
                ->whereKey($classId)
                ->select('id'));
        }

        $stream = trim((string) request()->query('stream', ''));
        if ($stream !== '') {
            $query->where('stream', $stream);
        }

        $status = request()->query('status');
        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('is_active', $status === 'active');
        }

        $sort = request()->query('sort', 'recent');
        match ($sort) {
            'name_asc' => $query->orderBy(User::select('name')->whereColumn('users.id', 'students.user_id')),
            'name_desc' => $query->orderByDesc(User::select('name')->whereColumn('users.id', 'students.user_id')),
            'oldest' => $query->orderBy('students.created_at')->orderBy('students.id'),
            default => $query->latest('students.created_at')->orderByDesc('students.id'),
        };

        $students = $query->get();
        $grades = SchoolClass::GRADE_NAMES;
        $streams = DB::table('students')
            ->where('stream', '!=', '')
            ->whereNotNull('stream')
            ->distinct()
            ->orderBy('stream')
            ->get(['stream'])
            ->pluck('stream');
        $stats = [
            'total' => Student::count(),
            'active' => Student::where('is_active', true)->count(),
            'inactive' => Student::where('is_active', false)->count(),
        ];

        return response()
            ->view('admin.students', compact('students', 'streams', 'stats', 'grades'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function showStudent(Student $student)
    {
        $student->load(['user', 'parent', 'schoolClass']);

        return view('admin.student-profile', compact('student'));
    }

    public function editStudent(Student $student)
    {
        $student->load(['user', 'parent', 'schoolClass']);
        $classes = SchoolClass::whereIn('name', SchoolClass::GRADE_NAMES)
            ->orderBy('name')
            ->get();

        return view('admin.student-edit', compact('student', 'classes'));
    }

    public function updateStudent(Request $request, Student $student)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'admission_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('students', 'admission_number')->ignore($student->id),
            ],
            'class_id' => [
                'nullable',
                'integer',
                Rule::exists('school_classes', 'id')
                    ->where(fn ($query) => $query->whereIn('name', SchoolClass::GRADE_NAMES)),
            ],
            'stream' => 'nullable|string|max:120',
            'gender' => 'nullable|string|max:30',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => ['nullable', 'string', 'max:30', 'regex:/^\\+?[0-9\\s().-]+$/'],
            'is_active' => 'required|boolean',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $oldPhotoPath = $student->profile_photo_path;
        $newPhotoPath = $oldPhotoPath;
        if ($request->hasFile('profile_photo')) {
            $newPhotoPath = $request->file('profile_photo')->store('student-profiles', 'public');
            if ($newPhotoPath === false) {
                throw new \RuntimeException('Unable to store the student profile photo.');
            }
        }
        $guardianPhone = $this->normalizePhone($validated['guardian_phone'] ?? null);

        try {
            DB::transaction(function () use ($student, $validated, $newPhotoPath, $guardianPhone) {
                $student->user()->update(['name' => $validated['name']]);
                $student->update([
                    'admission_number' => $validated['admission_number'],
                    'class_id' => $validated['class_id'] ?? null,
                    'stream' => $validated['stream'] ?? null,
                    'gender' => $validated['gender'] ?? null,
                    'guardian_name' => $validated['guardian_name'] ?? null,
                    'guardian_phone' => $guardianPhone,
                    'is_active' => $validated['is_active'],
                    'profile_photo_path' => $newPhotoPath,
                ]);

                $parent = $student->parent;
                if ($parent) {
                    $parent->update([
                        'name' => $validated['guardian_name'] ?: $parent->name,
                        'phone' => $guardianPhone,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            if ($newPhotoPath !== $oldPhotoPath && $newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($oldPhotoPath !== $newPhotoPath && $oldPhotoPath !== null) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()
            ->route('admin.students.show', $student)
            ->with('success', 'Student details updated successfully.');
    }

    public function deleteStudent(Request $request, Student $student)
    {
        $photoPath = $student->profile_photo_path;
        $studentUser = $student->user;

        DB::transaction(function () use ($student, $studentUser) {
            $student->delete();
            $studentUser?->delete();
        });

        if ($photoPath !== null) {
            Storage::disk('public')->delete($photoPath);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Student deleted successfully.']);
        }

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Student deleted successfully.');
    }

    /**
     * Save New Learner, Link Guardian, and Generate Initial Fee Invoice
     */
    public function storeStudent(Request $request, SchoolNotificationService $notifications)
    {
        $studentEmail = $request->input('student_email');
        $admissionNumber = $request->input('admission_number');
        $guardianEmail = $request->input('guardian_email') ?? $request->input('parent_email');
        $guardianPhone = $request->input('guardian_phone') ?? $request->input('parent_phone');

        $request->merge([
            'student_email' => is_string($studentEmail) ? strtolower(trim($studentEmail)) : $studentEmail,
            'admission_number' => is_string($admissionNumber) ? trim($admissionNumber) : $admissionNumber,
            'school_class_id' => $request->input('school_class_id') ?? $request->input('class_id'),
            'login_mode' => $request->input('login_mode') ?? $request->input('accessibility_mode'),
            'picture_pin' => $request->input('picture_pin') ?? $request->input('visual_pin'),
            'auto_read_aloud' => $request->input('auto_read_aloud') ?? $request->input('audio_narration'),
            'guardian_name' => $request->input('guardian_name') ?? $request->input('parent_name'),
            'guardian_email' => is_string($guardianEmail) ? strtolower(trim($guardianEmail)) : $guardianEmail,
            'guardian_phone' => $guardianPhone,
            'guardian_password' => $request->input('guardian_password') ?? $request->input('parent_password'),
        ]);

        $validator = Validator::make($request->all(), [
            'student_name' => 'required|string|max:255',
            'student_email' => 'required|email|max:255|unique:users,email',
            'admission_number' => 'required|string|max:255|unique:students,admission_number',
            'school_class_id' => [
                'nullable',
                'integer',
                Rule::exists('school_classes', 'id')
                    ->where(fn ($query) => $query->whereIn('name', SchoolClass::GRADE_NAMES)),
            ],
            'learning_track' => 'required|in:balanced,high_challenge_2e,visual_step_by_step,audio_guided',
            'login_mode' => 'required|in:calm,high_contrast,screen_reader,visual_pin',
            'picture_pin' => 'nullable|in:star-rocket-cat,sun-tree-fish,heart-book-bird',
            'auto_read_aloud' => 'nullable|boolean',
            'initial_fee_due' => 'nullable|numeric|min:0',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_email' => 'nullable|email|max:255|different:student_email|required_with:guardian_name,guardian_phone,guardian_password',
            'guardian_phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]+$/'],
            'guardian_password' => 'nullable|string|min:8|max:255',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput($request->except(['guardian_password', 'parent_password']));
        }

        $validated = $validator->validated();
        $validated += [
            'school_class_id' => null,
            'picture_pin' => null,
            'auto_read_aloud' => false,
            'initial_fee_due' => null,
            'guardian_name' => null,
            'guardian_email' => null,
            'guardian_phone' => null,
            'guardian_password' => null,
        ];
        $validated['guardian_phone'] = $this->normalizePhone($validated['guardian_phone']);
        $request->request->remove('guardian_password');
        $request->request->remove('parent_password');

        $studentPassword = Str::password(12);
        try {
            $admission = DB::transaction(function () use ($validated, $studentPassword) {
                $guardian = null;
                $guardianPassword = null;
                $guardianReused = false;

                if (! empty($validated['guardian_email'])) {
                    $guardian = User::where('email', $validated['guardian_email'])
                        ->lockForUpdate()
                        ->first();

                    if ($guardian && $guardian->role !== 'parent') {
                        throw ValidationException::withMessages([
                            'guardian_email' => 'This email is already used by a non-guardian account.',
                        ]);
                    }

                    $guardianReused = $guardian !== null;
                    if ($guardianReused) {
                        $guardianUpdates = [];
                        if (! empty($validated['guardian_name'])) {
                            $guardianUpdates['name'] = $validated['guardian_name'];
                        }
                        if (! empty($validated['guardian_phone'])) {
                            $guardianUpdates['phone'] = $validated['guardian_phone'];
                        }
                        if ($guardianUpdates) {
                            $guardian->update($guardianUpdates);
                        }
                    } else {
                        $guardianPassword = $validated['guardian_password'] ?? Str::password(12);
                        $guardian = User::create([
                            'name' => $validated['guardian_name'] ?: 'Parent Guardian',
                            'email' => $validated['guardian_email'],
                            'phone' => $validated['guardian_phone'] ?? null,
                            'role' => 'parent',
                            'password' => Hash::make($guardianPassword),
                        ]);
                    }
                }

                $studentUser = User::create([
                    'name' => $validated['student_name'],
                    'email' => $validated['student_email'],
                    'role' => 'student',
                    'password' => Hash::make($studentPassword),
                ]);

                $student = Student::create([
                    'user_id' => $studentUser->id,
                    'parent_id' => $guardian?->id,
                    'class_id' => $validated['school_class_id'],
                    'admission_number' => $validated['admission_number'],
                    'guardian_name' => $guardian?->name ?? $validated['guardian_name'],
                    'guardian_phone' => $guardian?->phone ?? $validated['guardian_phone'],
                    'is_active' => true,
                    'learning_track' => $validated['learning_track'],
                    'accessibility_mode' => $validated['login_mode'],
                    'visual_pin' => $validated['picture_pin'] ?: 'star-rocket-cat',
                    'audio_narration' => (bool) $validated['auto_read_aloud'],
                    'sensory_preferences' => [
                        'prefers_literal' => true,
                        'calm_default' => $validated['login_mode'] === 'calm',
                    ],
                    'points' => 0,
                    'streak_days' => 1,
                ]);

                FeePayment::create([
                    'student_id' => $student->id,
                    'guardian_id' => $guardian?->id,
                    'term' => 'Term 1 - '.date('Y'),
                    'amount_due' => $validated['initial_fee_due'] ?? 25000,
                    'amount_paid' => 0,
                    'status' => 'pending',
                ]);

                return [
                    'student_id' => $student->id,
                    'student_user_id' => $studentUser->id,
                    'guardian_id' => $guardian?->id,
                    'guardian_password' => $guardianPassword,
                    'guardian_reused' => $guardianReused,
                ];
            });
        } catch (QueryException $exception) {
            if (! $this->isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            $errors = [];
            if (User::where('email', $validated['student_email'])->exists()) {
                $errors['student_email'] = 'This student email is already in use.';
            }
            if (Student::where('admission_number', $validated['admission_number'])->exists()) {
                $errors['admission_number'] = 'This admission number is already in use.';
            }
            if (! empty($validated['guardian_email'])) {
                $existingGuardian = User::where('email', $validated['guardian_email'])->first();
                if ($existingGuardian && $existingGuardian->role !== 'parent') {
                    $errors['guardian_email'] = 'This email is already used by a non-guardian account.';
                } elseif ($existingGuardian && ! $errors) {
                    $errors['guardian_email'] = 'This guardian account was just created. Please submit the admission again to link it.';
                }
            }

            if (! $errors) {
                throw $exception;
            }

            return back()
                ->withErrors($errors)
                ->withInput($request->except(['guardian_password', 'parent_password']));
        }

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

        $message = "Learner {$studentUser->name} admitted with ID {$student->admission_number}. Student login: {$studentUser->email}.";
        if ($guardian) {
            $message .= " Guardian login: {$guardian->email}.";
        }
        if ($admission['guardian_id'] && $admission['guardian_password'] === null) {
            $message .= ' Existing guardian account reused; its password was not changed.';
        }

        $credentials = [
            'admission_number' => $student->admission_number,
            'student' => [
                'email' => $studentUser->email,
                'password' => $studentPassword,
            ],
            'guardian' => $guardian ? [
                'email' => $guardian->email,
                'password' => $admission['guardian_password'],
                'reused' => $admission['guardian_reused'],
            ] : null,
        ];

        return redirect()
            ->route('admin.students.index')
            ->with('success', $message)
            ->with('admission_credentials', $credentials);
    }

    private function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $phone = preg_replace('/[\s().-]/', '', trim($phone));
        if ($phone === '') {
            return null;
        }
        if (preg_match('/^0\d{9}$/', $phone)) {
            return '+254'.substr($phone, 1);
        }
        if (preg_match('/^254\d{9}$/', $phone)) {
            return '+'.$phone;
        }

        return $phone;
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        return ($exception->errorInfo[1] ?? null) === 1062
            || $exception->getCode() === '23505'
            || str_contains(strtolower($exception->getMessage()), 'unique constraint failed')
            || str_contains(strtolower($exception->getMessage()), 'duplicate entry');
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
            if (! $guardian) {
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
                if (! empty($validated['parent_name'])) {
                    $updates['name'] = $validated['parent_name'];
                }
                if (! empty($validated['parent_phone'])) {
                    $updates['phone'] = $validated['parent_phone'];
                }
                if (! empty($validated['parent_password'])) {
                    $updates['password'] = Hash::make($validated['parent_password']);
                    $passwordToShare = $validated['parent_password'];
                }
                if ($updates) {
                    $guardian->update($updates);
                }
            }

            $student->parent()->associate($guardian);
            $student->guardian_name = $guardian->name;
            $student->guardian_phone = $guardian->phone;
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
        $classes = SchoolClass::with('teacher')->withCount('students')->orderBy('name')->get();
        $gradeClasses = SchoolClass::whereIn('name', SchoolClass::GRADE_NAMES)
            ->orderBy('name')
            ->get();
        $teachers = User::where('role', 'teacher')
            ->with('schoolClasses')
            ->orderBy('name')
            ->get();

        return view('admin.classes', compact('classes', 'gradeClasses', 'teachers'));
    }

    public function storeTeacher(Request $request)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]+$/'],
            'password' => 'nullable|string|min:8|max:255',
        ]);

        $plainPassword = ! empty($validated['password'])
            ? $validated['password']
            : Str::password(10);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $this->normalizePhone($validated['phone'] ?? null),
            'role' => 'teacher',
            'password' => Hash::make($plainPassword),
        ]);

        return back()->with('success', "Teacher account created for {$validated['email']}. Temporary Password: {$plainPassword}");
    }

    public function updateTeacher(Request $request, User $teacher)
    {
        $teacher = User::where('role', 'teacher')->findOrFail($teacher->id);
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($teacher->id),
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]+$/'],
            'class_ids' => 'nullable|array',
            'class_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('school_classes', 'id')
                    ->where(fn ($query) => $query->whereIn('name', SchoolClass::GRADE_NAMES)),
            ],
            'password' => 'nullable|string|min:8|max:255',
        ]);

        $classIds = $validated['class_ids'] ?? [];
        DB::transaction(function () use ($teacher, $validated, $classIds) {
            $updates = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $this->normalizePhone($validated['phone'] ?? null),
            ];
            if (! empty($validated['password'])) {
                $updates['password'] = Hash::make($validated['password']);
            }
            $teacher->update($updates);

            SchoolClass::where('teacher_id', $teacher->id)->update(['teacher_id' => null]);
            if ($classIds !== []) {
                SchoolClass::whereIn('id', $classIds)->update(['teacher_id' => $teacher->id]);
            }
        });

        return redirect()->route('admin.classes.index')
            ->with('success', "Educator {$validated['name']} updated successfully.");
    }

    public function deleteTeacher(User $teacher)
    {
        DB::transaction(function () use ($teacher) {
            $teacher = User::where('role', 'teacher')->lockForUpdate()->findOrFail($teacher->id);
            SchoolClass::where('teacher_id', $teacher->id)->update(['teacher_id' => null]);
            $teacher->delete();
        });

        return redirect()->route('admin.classes.index')
            ->with('success', 'Educator account deleted successfully.');
    }

    // In AdminDashboardController.php -> storeClass()
    public function storeClass(Request $request)
    {
        $validated = $request->validate([
            'class_stream_id' => 'required|integer|exists:school_classes,id',
            'support_tier' => 'required|string|max:120',
            'teacher_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'teacher')),
            ],
        ]);

        SchoolClass::findOrFail($validated['class_stream_id'])->update([
            'support_tier' => $validated['support_tier'],
            'teacher_id' => $validated['teacher_id'] ?? null,
        ]);

        return back()->with('success', 'Class stream updated successfully.');
    }

    /**
     * 5. Separate Clubs & Broadcasts Page (/admin/clubs)
     */
    public function clubs()
    {
        $clubs = Club::withCount('students')->latest()->get();
        $liveStreams = ClubStream::with('club')->where('is_live', true)->latest()->get();

        return view('admin.clubs', compact('clubs', 'liveStreams'));
    }

    public function storeClub(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:120',
            'category' => 'required|string|max:60',
            'description' => 'required|string|max:500',
            'meeting_schedule' => 'nullable|string|max:120',
        ]);

        Club::create([
            'name' => $request->name,
            'category' => $request->category,
            'description' => $request->description,
            'meeting_schedule' => $request->meeting_schedule ?: 'Wednesdays • 2:00 PM',
            'xp_bonus' => 25,
        ]);

        return back()->with('success', 'Club launched.');
    }

    public function storeStream(Request $request)
    {
        $request->validate([
            'club_id' => 'required|exists:clubs,id',
            'title' => 'required|string|max:200',
            'stream_url' => 'required|url',
        ]);

        ClubStream::where('is_live', true)->update(['is_live' => false]);

        ClubStream::create([
            'club_id' => $request->club_id,
            'started_by' => Auth::id(),
            'title' => $request->title,
            'stream_url' => $request->stream_url,
            'is_live' => true,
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

        $totalDue = $payments->sum('amount_due');
        $totalCollected = $payments->sum('amount_paid');
        $totalPending = $payments->sum(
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
            'collected' => $totalCollected,
            'pending' => $totalPending,
            'unpaid_parents' => $unpaidAccounts->count(),
            'cleared_count' => $paidAccountsCount,
        ];

        return view('admin.fees', compact('students', 'payments', 'unpaidAccounts', 'feeStats'));
    }

    public function storeFeePayment(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'term' => 'required|string|max:50',
            'amount_paid' => 'required|numeric|min:1',
            'payment_method' => 'required|in:mpesa,bank_transfer,card,cash,bursary',
            'transaction_ref' => 'nullable|string|max:80',
        ]);

        $student = Student::findOrFail($validated['student_id']);

        $invoice = FeePayment::firstOrCreate(
            ['student_id' => $student->id, 'term' => $validated['term']],
            ['guardian_id' => $student->parent_id, 'amount_due' => 25000, 'amount_paid' => 0]
        );

        $balance = max(0, (float) $invoice->amount_due - (float) $invoice->amount_paid);
        if ((float) $validated['amount_paid'] > $balance) {
            throw ValidationException::withMessages([
                'amount_paid' => 'The payment cannot exceed the outstanding fee balance of KES ' . number_format($balance, 2) . '.',
            ]);
        }

        $newPaidTotal = (float) $invoice->amount_paid + (float) $validated['amount_paid'];
        $status = $newPaidTotal >= (float) $invoice->amount_due ? 'paid' : 'partial';

        $invoice->update([
            'guardian_id' => $student->parent_id,
            'amount_paid' => $newPaidTotal,
            'payment_method' => $validated['payment_method'],
            'transaction_ref' => !empty($validated['transaction_ref']) ? strtoupper($validated['transaction_ref']) : null,
            'status' => $status,
            'paid_at' => $status === 'paid' ? now() : $invoice->paid_at,
        ]);

        return back()->with('success', 'Payment of KES '.number_format($validated['amount_paid'])." recorded for {$student->user->name}.");
    }
}
