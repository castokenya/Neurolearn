<x-portal-layout title="Student Enrollment Cards — Admin Portal" header="Student Enrollment Dashboard">
    @if($errors->any())
    <div role="alert" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
        <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif

    @if(session('success'))
    <div role="status" class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
        {{ session('success') }}
    </div>
    @endif

    @if($admissionCredentials = session('admission_credentials'))
    <section role="status" aria-live="polite" class="p-5 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-900 space-y-3">
        <div>
            <h2 class="text-sm font-bold">Temporary admission credentials</h2>
            <p class="mt-1 text-xs">Save these details securely. Passwords are shown only on this confirmation page.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-white/80">
                <p class="font-semibold">Student · {{ $admissionCredentials['admission_number'] }}</p>
                <p>Email: <span class="font-mono">{{ $admissionCredentials['student']['email'] }}</span></p>
                <p>Temporary password: <code>{{ $admissionCredentials['student']['password'] }}</code></p>
            </div>
            @if($admissionCredentials['guardian'])
            <div class="p-3 rounded-xl bg-white/80">
                <p class="font-semibold">Guardian</p>
                <p>Email: <span class="font-mono">{{ $admissionCredentials['guardian']['email'] }}</span></p>
                @if($admissionCredentials['guardian']['reused'])
                <p>Existing guardian account reused; password unchanged.</p>
                @else
                <p>Temporary password: <code>{{ $admissionCredentials['guardian']['password'] }}</code></p>
                @endif
            </div>
            @endif
        </div>
    </section>
    @endif

    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4" aria-label="Student statistics">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Enrolled Students</p>
            <p id="stat-total" class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['total'] }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Active Students</p>
            <p id="stat-active" class="mt-2 text-3xl font-bold text-emerald-800">{{ $stats['active'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-slate-100/80 p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Inactive Students</p>
            <p id="stat-inactive" class="mt-2 text-3xl font-bold text-slate-700">{{ $stats['inactive'] }}</p>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Find a student</h2>
                <p class="mt-1 text-xs text-slate-500">Search by name, admission number, guardian name, or guardian phone.</p>
            </div>
            <a href="{{ route('admin.students.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-indigo-700">
                <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                Admit New Learner
            </a>
        </div>

        <form action="{{ route('admin.students.index') }}" method="GET" class="space-y-3">
            <div class="flex flex-col gap-2 sm:flex-row">
                <label for="student-search" class="sr-only">Search students</label>
                <div class="relative flex-1">
                    <i class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                    <input id="student-search" type="search" name="search" value="{{ request('search') }}"
                        placeholder="Name, admission number, guardian name or phone"
                        class="w-full rounded-xl border border-slate-200 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </div>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    Search
                </button>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="filter-class" class="mb-1 block text-[11px] font-semibold text-slate-600">Class</label>
                    <select id="filter-class" name="class" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs focus:border-indigo-500 focus:outline-none">
                        <option value="">All classes</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) request('class') === (string) $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-stream" class="mb-1 block text-[11px] font-semibold text-slate-600">Stream</label>
                    <select id="filter-stream" name="stream" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs focus:border-indigo-500 focus:outline-none">
                        <option value="">All streams</option>
                        @foreach($streams as $stream)
                        <option value="{{ $stream }}" @selected(request('stream') === $stream)>{{ $stream }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-status" class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
                    <select id="filter-status" name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs focus:border-indigo-500 focus:outline-none">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div>
                    <label for="sort-students" class="mb-1 block text-[11px] font-semibold text-slate-600">Sort by</label>
                    <select id="sort-students" name="sort" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs focus:border-indigo-500 focus:outline-none">
                        <option value="name_asc" @selected(request('sort') === 'name_asc')>Name A–Z</option>
                        <option value="name_desc" @selected(request('sort') === 'name_desc')>Name Z–A</option>
                        <option value="recent" @selected(request('sort', 'recent') === 'recent')>Recently Enrolled</option>
                        <option value="oldest" @selected(request('sort') === 'oldest')>Oldest Enrolled</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-between gap-3">
                <p id="student-result-count" class="text-xs text-slate-500">Showing {{ $students->count() }} of {{ $stats['total'] }} students</p>
                <div class="flex gap-2">
                    <a href="{{ route('admin.students.index') }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">Clear filters</a>
                    <button type="submit" class="rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">Apply filters</button>
                </div>
            </div>
        </form>
    </section>

    <div id="delete-feedback" class="hidden rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700" role="alert"></div>

    <section id="student-card-grid" class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3" aria-label="Enrolled student cards">
        @foreach($students as $student)
        @php
            $guardianName = $student->parent->name ?? $student->guardian_name;
            $guardianPhone = $student->parent->phone ?? $student->guardian_phone;
        @endphp
        <article class="group overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:border-indigo-200 hover:shadow-xl"
            data-student-card data-active="{{ $student->is_active ? '1' : '0' }}">
            <a href="{{ route('admin.students.show', $student) }}" class="block focus:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-indigo-300" aria-label="Open student profile for {{ $student->user->name }}">
                <div class="flex items-center justify-between bg-gradient-to-r from-slate-950 via-indigo-950 to-indigo-800 px-5 py-4 text-white">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-lg ring-1 ring-white/20">
                            <i class="bi bi-mortarboard-fill" aria-hidden="true"></i>
                        </span>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-indigo-100">NeuroLearn Hub</p>
                            <p class="mt-0.5 text-[10px] text-indigo-200">Student identification card</p>
                        </div>
                    </div>
                    <i class="bi bi-shield-check text-xl text-indigo-200" aria-hidden="true"></i>
                </div>

                <div class="p-5">
                    <div class="flex items-center gap-4">
                        @if($student->profile_photo_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($student->profile_photo_path) }}"
                            alt="Photo of {{ $student->user->name }}" class="h-24 w-24 shrink-0 rounded-2xl border-4 border-white object-cover shadow-md ring-1 ring-slate-200">
                        @else
                        <div class="flex h-24 w-24 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-100 to-sky-100 text-3xl text-indigo-500 ring-1 ring-indigo-100" aria-label="No student photo available">
                            <i class="bi bi-person-fill" aria-hidden="true"></i>
                        </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="mb-1 flex items-center gap-2">
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $student->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $student->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <h3 class="truncate text-lg font-bold leading-tight text-slate-900">{{ $student->user->name }}</h3>
                            <p class="mt-1 font-mono text-xs font-semibold tracking-wide text-indigo-700">{{ $student->admission_number }}</p>
                            <p class="mt-1 text-[11px] text-slate-500">Enrolled {{ $student->created_at?->format('M j, Y') ?? '—' }}</p>
                        </div>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-slate-100 pt-4 text-xs">
                        <div>
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Class</dt>
                            <dd class="mt-1 truncate font-semibold text-slate-800">{{ $student->schoolClass->name ?? 'Unassigned' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Stream</dt>
                            <dd class="mt-1 truncate font-semibold text-slate-800">{{ $student->stream ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Gender</dt>
                            <dd class="mt-1 font-semibold text-slate-800">{{ $student->gender ?: 'Not specified' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Guardian</dt>
                            <dd class="mt-1 truncate font-semibold text-slate-800">{{ $guardianName ?: 'Not provided' }}</dd>
                        </div>
                        <div class="col-span-2 flex items-center gap-2 border-t border-slate-100 pt-3 text-slate-600">
                            <i class="bi bi-telephone text-indigo-500" aria-hidden="true"></i>
                            <span>{{ $guardianPhone ?: 'Guardian phone not provided' }}</span>
                        </div>
                    </dl>
                </div>
            </a>

            <div class="grid grid-cols-3 gap-1 border-t border-slate-100 bg-slate-50/80 p-2 text-center">
                <a href="{{ route('admin.students.show', $student) }}" class="rounded-lg px-2 py-2 text-[11px] font-semibold text-indigo-700 transition hover:bg-indigo-50">View Profile</a>
                <a href="{{ route('admin.students.edit', $student) }}" class="rounded-lg px-2 py-2 text-[11px] font-semibold text-slate-700 transition hover:bg-white">Update Student</a>
                <form action="{{ route('admin.students.destroy', $student) }}" method="POST" data-delete-student>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full rounded-lg px-2 py-2 text-[11px] font-semibold text-rose-600 transition hover:bg-rose-50">Delete Student</button>
                </form>
            </div>

            <details class="border-t border-slate-100 px-5 py-3">
                <summary class="cursor-pointer text-[11px] font-semibold text-slate-500 hover:text-indigo-700">Link / Update Guardian</summary>
                <form action="{{ route('admin.students.guardian', $student) }}" method="POST" class="mt-3 space-y-2">
                    @csrf
                    @method('PATCH')
                    <input type="email" name="parent_email" value="{{ $student->parent->email ?? '' }}" required
                        placeholder="Guardian email" aria-label="Guardian email"
                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
                    <input type="text" name="parent_name" value="{{ $guardianName ?? '' }}"
                        placeholder="Guardian name" aria-label="Guardian name"
                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
                    <input type="text" name="parent_phone" value="{{ $guardianPhone ?? '' }}"
                        placeholder="Guardian phone" aria-label="Guardian phone"
                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
                    <input type="password" name="parent_password" minlength="8" autocomplete="new-password"
                        placeholder="Optional password reset" aria-label="Optional guardian password reset"
                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
                    <button type="submit" class="rounded-lg bg-slate-800 px-3 py-2 text-[11px] font-semibold text-white transition hover:bg-slate-700">
                        Link / Update Guardian
                    </button>
                </form>
            </details>
        </article>
        @endforeach
    </section>

    <div id="empty-students-state" class="{{ $students->isEmpty() ? '' : 'hidden' }} rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400">
            <i class="bi bi-person-vcard" aria-hidden="true"></i>
        </div>
        <h2 class="mt-3 text-sm font-bold text-slate-800">No students found</h2>
        <p class="mt-1 text-xs text-slate-500">Try changing your search or filters, or admit a new learner.</p>
    </div>

    <script>
        document.querySelectorAll('[data-delete-student]').forEach(function (form) {
            form.addEventListener('submit', async function (event) {
                if (!window.confirm('Delete this student and their enrollment records? This cannot be undone.')) {
                    event.preventDefault();
                    return;
                }

                event.preventDefault();
                const button = form.querySelector('button[type="submit"]');
                const feedback = document.getElementById('delete-feedback');
                button.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: new FormData(form)
                    });

                    if (!response.ok) {
                        throw new Error('The student could not be deleted. Please try again.');
                    }

                    const card = form.closest('[data-student-card]');
                    const wasActive = card.dataset.active === '1';
                    card.remove();

                    const total = document.getElementById('stat-total');
                    total.textContent = Math.max(0, Number(total.textContent) - 1);
                    const statusCount = document.getElementById(wasActive ? 'stat-active' : 'stat-inactive');
                    statusCount.textContent = Math.max(0, Number(statusCount.textContent) - 1);
                    const resultCount = document.getElementById('student-result-count');
                    const visibleCount = Number(resultCount.textContent.match(/\d+/)[0]);
                    resultCount.textContent = 'Showing ' + Math.max(0, visibleCount - 1) + ' of ' + total.textContent + ' students';

                    if (!document.querySelector('[data-student-card]')) {
                        document.getElementById('empty-students-state').classList.remove('hidden');
                    }
                } catch (error) {
                    feedback.textContent = error.message;
                    feedback.classList.remove('hidden');
                    button.disabled = false;
                }
            });
        });
    </script>
</x-portal-layout>
