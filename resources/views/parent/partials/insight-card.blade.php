<section class="bg-white p-5 rounded-2xl border border-sky-100 shadow-xs space-y-3">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">{{ $child->admission_number }}</p>
            <h2 class="text-sm font-bold text-slate-900">{{ $child->user->name }}</h2>
        </div>
        <span class="text-[11px] text-slate-500">
            {{ $insight['generated_by_ai'] ? 'AI-supported summary' : 'Summary from recent records' }}
        </span>
    </div>

    <div>
        <h3 class="text-xs font-semibold text-slate-700">How your child is doing</h3>
        <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $insight['progress_summary'] }}</p>
    </div>

    <div>
        <h3 class="text-xs font-semibold text-slate-700">Helpful ways to support at home</h3>
        <ul class="mt-1 space-y-1.5 text-xs leading-relaxed text-slate-600">
            @foreach($insight['home_support'] as $suggestion)
            <li class="rounded-lg bg-sky-50/70 p-3">{{ $suggestion }}</li>
            @endforeach
        </ul>
    </div>
</section>
