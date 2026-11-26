<x-student-layout title="School Gazette – NeuroLearn" pageTitle="School Gazette 📰">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <p class="mb-0" style="font-size:.88rem;color:#6b7a6c">
            Read what students are sharing, or send your own writing to your teacher for review.
        </p>
        <a href="{{ route('student.clubs') }}" class="btn btn-sm"
            style="background:#e8f2eb;color:#2d6a4f;border-radius:10px;font-weight:600">
            <i class="bi bi-arrow-left me-1"></i> Game Clubs
        </a>
    </div>

    @if(session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <section class="nl-card mb-4" aria-labelledby="gazette-form-title">
        <h2 id="gazette-form-title" class="fw-bold mb-1" style="font-size:.98rem">
            <i class="bi bi-pencil-square me-2" style="color:#6b8cae"></i>
            Write for the School Gazette
        </h2>
        <p class="mb-3" style="font-size:.82rem;color:#6b7a6c">
            Share a story, poem, chess recap, or puzzle. Your teacher will review it before it goes live.
        </p>

        @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form method="POST" action="{{ route('student.gazette.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="gazette-title" class="fw-semibold mb-1 d-block" style="font-size:.82rem">Title</label>
                    <input id="gazette-title" type="text" name="title" class="form-control form-control-sm"
                        style="border-radius:10px" placeholder="Your title here…" maxlength="120"
                        value="{{ old('title') }}" required>
                </div>
                <div class="col-12 col-md-6">
                    <label for="gazette-category" class="fw-semibold mb-1 d-block" style="font-size:.82rem">Category</label>
                    <select id="gazette-category" name="category" class="form-select form-select-sm"
                        style="border-radius:10px" required>
                        @foreach(['Story', 'Poem', 'Chess Recap', 'Puzzle', 'Campus News'] as $category)
                        <option value="{{ $category }}" @selected(old('category', 'Story') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label for="gazette-content" class="fw-semibold mb-1 d-block" style="font-size:.82rem">Your writing</label>
                    <textarea id="gazette-content" name="content" class="form-control"
                        style="border-radius:10px;font-size:.85rem" rows="5"
                        placeholder="Start writing here… (20 to 3000 characters)"
                        minlength="20" maxlength="3000" required>{{ old('content') }}</textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-sm"
                        style="background:#4a7c59;color:#fff;border-radius:10px;font-weight:600">
                        <i class="bi bi-send me-1"></i> Send to Teacher for Review
                    </button>
                </div>
            </div>
        </form>
    </section>

    <h2 class="fw-bold mb-3" style="font-size:.98rem">
        <i class="bi bi-newspaper me-2" style="color:#4a7c59"></i> Published Gazette
    </h2>

    @forelse($gazettePosts as $post)
    <article class="nl-card mb-3">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
            <div>
                <span class="badge me-1" style="background:#e8f2eb;color:#2d6a4f;font-size:.72rem">{{ $post->category }}</span>
                <h3 class="fw-bold mb-0 d-inline" style="font-size:.92rem">{{ $post->title }}</h3>
            </div>
            <div style="font-size:.75rem;color:#6b7a6c">
                By {{ $post->student?->user?->name ?? 'A Student' }} · {{ $post->created_at->diffForHumans() }}
            </div>
        </div>
        <p class="mb-0" style="font-size:.84rem;color:#374151;line-height:1.75;white-space:pre-line">{{ $post->content }}</p>
    </article>
    @empty
    <div class="nl-card text-center py-5">
        <i class="bi bi-newspaper fs-1 d-block mb-2" style="opacity:.35;color:#4a7c59"></i>
        <p class="mb-0" style="color:#6b7a6c;font-size:.88rem">No Gazette posts have been published yet.</p>
    </div>
    @endforelse

    <div class="mt-3">{{ $gazettePosts->links() }}</div>
</x-student-layout>
