<x-portal-layout title="Reports & Exports — Admin" header="School Reports & Data Exports">
    <div class="max-w-3xl space-y-4">
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
            <div class="flex gap-4 items-start">
                <span class="w-10 h-10 shrink-0 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center"><i class="bi bi-wallet2"></i></span>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-900">Fee balances & unpaid guardians</h2>
                    <p class="mt-1 text-xs text-slate-500">Exports learners with an outstanding balance, term, payment status, guardian contact, and amount owed.</p>
                    <a href="{{ route('admin.reports.fees') }}" class="inline-flex mt-4 px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold"><i class="bi bi-download mr-2"></i>Download fee balance CSV</a>
                </div>
            </div>
        </section>
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
            <div class="flex gap-4 items-start">
                <span class="w-10 h-10 shrink-0 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center"><i class="bi bi-calendar-check"></i></span>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-900">School-wide attendance summary</h2>
                    <p class="mt-1 text-xs text-slate-500">Exports attendance status and energy battery totals for each enrolled learner across all recorded dates.</p>
                    <a href="{{ route('admin.reports.attendance') }}" class="inline-flex mt-4 px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold"><i class="bi bi-download mr-2"></i>Download attendance CSV</a>
                </div>
            </div>
        </section>
    </div>
</x-portal-layout>
