<x-portal-layout title="Admin Portal — NeuroLearn Hub" header="School Administration Overview">

    <!-- Top KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Enrolled Learners</span>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['total_students'] }}</p>
            <span class="text-[11px] text-emerald-600 font-medium">Active in system</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Twice-Exceptional (2e)</span>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $stats['high_challenge_2e'] }}</p>
            <span class="text-[11px] text-slate-500">High-IQ Deep-Dive Track</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Visual PIN Logins</span>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['visual_pin_users'] }}</p>
            <span class="text-[11px] text-slate-500">Picture-sequence enabled</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Support Classes</span>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['active_classes'] }}</p>
            <span class="text-[11px] text-slate-500">Structured learning streams</span>
        </div>
    </div>

    <!-- Separate Page Navigation Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <a href="{{ route('admin.students.create') }}" class="bg-white p-6 rounded-2xl border border-slate-200/80 hover:border-indigo-300 transition space-y-2">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg">
                <i class="bi bi-person-plus-fill"></i>
            </div>
            <h2 class="text-sm font-bold text-slate-900">Admit Learner</h2>
            <p class="text-xs text-slate-500">Open the dedicated admission form to enroll a learner and link a guardian.</p>
        </a>

        <a href="{{ route('admin.students.index') }}" class="bg-white p-6 rounded-2xl border border-slate-200/80 hover:border-indigo-300 transition space-y-2">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                <i class="bi bi-people-fill"></i>
            </div>
            <h2 class="text-sm font-bold text-slate-900">Enrolled Students</h2>
            <p class="text-xs text-slate-500">View the full student directory, tracks, Visual PINs, and linked guardians.</p>
        </a>

        <a href="{{ route('admin.classes.index') }}" class="bg-white p-6 rounded-2xl border border-slate-200/80 hover:border-indigo-300 transition space-y-2">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                <i class="bi bi-collection-fill"></i>
            </div>
            <h2 class="text-sm font-bold text-slate-900">Support Classes</h2>
            <p class="text-xs text-slate-500">Create and view structured learning streams and assigned lead teachers.</p>
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <a href="{{ route('admin.fees.index') }}" class="bg-white p-5 rounded-2xl border border-slate-200/80 hover:border-emerald-300 transition">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Fees Collected</span>
            <p class="text-2xl font-bold text-emerald-600 mt-1">KES {{ number_format($stats['fees_collected']) }}</p>
            <span class="text-xs text-slate-500">View fee ledger and record a payment</span>
        </a>
        <a href="{{ route('admin.fees.index') }}" class="bg-white p-5 rounded-2xl border border-slate-200/80 hover:border-rose-300 transition">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pending Fee Balance</span>
            <p class="text-2xl font-bold text-rose-600 mt-1">KES {{ number_format($stats['fees_pending']) }}</p>
            <span class="text-xs text-slate-500">Review outstanding student balances</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Recent Fee Payments</h2>
                <p class="text-xs text-slate-500">Latest payment records across students</p>
            </div>
            <a href="{{ route('admin.fees.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">View all fees</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Student</th>
                        <th class="py-3 px-4">Term</th>
                        <th class="py-3 px-4">Paid</th>
                        <th class="py-3 px-4">Balance</th>
                        <th class="py-3 px-4">M-Pesa Receipt</th>
                        <th class="py-3 px-6 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentPayments as $payment)
                    @php
                        $balance = max(0, (float) $payment->amount_due - (float) $payment->amount_paid);
                        $isComplete = in_array($payment->status, ['paid', 'successful'], true) || ((float) $payment->amount_due > 0 && $balance <= 0);
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-6 font-semibold text-slate-900">{{ $payment->student->user->name ?? 'Student' }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $payment->term }}</td>
                        <td class="py-3.5 px-4 font-semibold text-emerald-700">KES {{ number_format($payment->amount_paid) }}</td>
                        <td class="py-3.5 px-4 font-semibold {{ $balance > 0 ? 'text-rose-600' : 'text-emerald-700' }}">KES {{ number_format($balance) }}</td>
                        <td class="py-3.5 px-4 font-mono text-slate-600">{{ $payment->mpesa_receipt ?? '—' }}</td>
                        <td class="py-3.5 px-6 text-right">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $isComplete ? 'bg-emerald-50 text-emerald-700' : ($payment->status === 'partial' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                                {{ $isComplete ? 'Paid / Successful' : $payment->status }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400">No fee payments recorded yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</x-portal-layout>