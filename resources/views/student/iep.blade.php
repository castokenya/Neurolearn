<x-student-layout title="My Goals – NeuroLearn" pageTitle="My Goals 🎯">

    <p class="mb-4" style="font-size:.88rem;color:#6b7a6c">
        These are your personal learning goals. Each bar shows how much progress you have made.
        When a goal turns green, you have achieved it! 🌟
    </p>

    {{-- Summary row --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="nl-card text-center nl-card-sm">
                <div style="font-size:2rem;font-weight:800;color:#4a7c59">{{ $total }}</div>
                <div style="font-size:.78rem;color:#6b7a6c">Total Goals</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="nl-card text-center nl-card-sm">
                <div style="font-size:2rem;font-weight:800;color:#2d6a4f">{{ $achieved }}</div>
                <div style="font-size:.78rem;color:#6b7a6c">Achieved ✓</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="nl-card text-center nl-card-sm">
                <div style="font-size:2rem;font-weight:800;color:#c97d2e">{{ $total - $achieved }}</div>
                <div style="font-size:.78rem;color:#6b7a6c">Still Working On</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="nl-card text-center nl-card-sm">
                @php $overallPct = $total > 0 ? round($milestones->avg('progress_percent')) : 0; @endphp
                <div style="font-size:2rem;font-weight:800;color:#6b8cae">{{ $overallPct }}%</div>
                <div style="font-size:.78rem;color:#6b7a6c">Average Progress</div>
            </div>
        </div>
    </div>

    @if($milestones->isEmpty())
    <div class="nl-card text-center py-5">
        <i class="bi bi-award fs-1 d-block mb-3" style="opacity:.4;color:#4a7c59"></i>
        <h4 class="fw-bold">No goals set yet</h4>
        <p style="color:#6b7a6c;font-size:.88rem">Your teacher will add your personal goals soon. Check back!</p>
    </div>
    @endif

    @foreach($milestones->groupBy('kid_domain') as $domain => $items)
    <div class="mb-5">
        <div class="d-flex align-items-center gap-2 mb-3">
            @php
                $domainIcon = match (true) {
                    str_contains($domain, 'Calm')      => 'bi-moon-stars-fill',
                    str_contains($domain, 'Speaking')  => 'bi-chat-heart-fill',
                    str_contains($domain, 'Organised') => 'bi-list-check',
                    str_contains($domain, 'School')    => 'bi-mortarboard-fill',
                    str_contains($domain, 'Working')   => 'bi-people-fill',
                    default                             => 'bi-award-fill',
                };
            @endphp
            <i class="bi {{ $domainIcon }} fs-5" style="color:#4a7c59"></i>
            <h3 class="fw-bold mb-0" style="font-size:1rem">{{ $domain }}</h3>
            <span class="badge ms-auto rounded-pill" style="background:#e8f2eb;color:#2d6a4f;font-size:.74rem">
                {{ $items->where('status','achieved')->count() }} / {{ $items->count() }} done
            </span>
        </div>

        @foreach($items as $milestone)
        <div class="nl-card mb-3" style="{{ $milestone->status === 'achieved' ? 'border-color:#a8d5b5' : '' }}">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="d-flex align-items-center gap-2">
                    @if($milestone->status === 'achieved')
                    <i class="bi bi-patch-check-fill" style="color:#2d6a4f;font-size:1.1rem"></i>
                    @else
                    <i class="bi bi-clock" style="color:#c97d2e;font-size:1rem"></i>
                    @endif
                    <span class="fw-semibold" style="font-size:.9rem">{{ $milestone->goal_title }}</span>
                </div>
                @if($milestone->status === 'achieved')
                <span class="badge" style="background:#e8f2eb;color:#2d6a4f;font-size:.74rem">
                    <i class="bi bi-check2-all me-1"></i>Achieved! 🎉
                </span>
                @else
                <span class="badge" style="background:#fdf2e3;color:#c97d2e;font-size:.74rem">
                    Working on it…
                </span>
                @endif
            </div>

            {{-- Progress bar --}}
            <div class="d-flex align-items-center gap-3">
                <div class="nl-progress flex-grow-1">
                    <div class="nl-progress-bar {{ $milestone->badge_color === 'amber' ? 'amber' : '' }}"
                        style="width:{{ $milestone->progress_percent }}%">
                    </div>
                </div>
                <span class="fw-bold" style="font-size:.82rem;min-width:36px;text-align:right;color:{{ $milestone->status === 'achieved' ? '#2d6a4f' : '#c97d2e' }}">
                    {{ $milestone->progress_percent }}%
                </span>
            </div>
        </div>
        @endforeach
    </div>
    @endforeach

</x-student-layout>
