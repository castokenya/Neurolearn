<x-portal-layout title="Fees & Payments — Admin" header="School Fee Regulation & Guardian Payments">

    <div x-data="{ showAddPayment: true }" class="space-y-6">

        <!-- 1. Payment Statistical Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Fees Collected</span>
                <p class="text-2xl font-bold text-emerald-600 mt-1">KES {{ number_format($feeStats['collected'] ?? 0) }}</p>
                <span class="text-[11px] text-slate-500">Confirmed guardian payments</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pending Fee Balance</span>
                <p class="text-2xl font-bold text-rose-600 mt-1">KES {{ number_format($feeStats['pending'] ?? 0) }}</p>
                <span class="text-[11px] text-slate-500">Outstanding across active terms</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-rose-200/80 shadow-xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-rose-500">Parents With Unpaid Fees</span>
                <p class="text-2xl font-bold text-rose-700 mt-1">{{ $feeStats['unpaid_parents'] ?? 0 }}</p>
                <span class="text-[11px] text-rose-600 font-medium">Unpaid or partial balances</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Cleared Accounts</span>
                <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $feeStats['cleared_count'] ?? 0 }}</p>
                <span class="text-[11px] text-slate-500">Paid in full</span>
            </div>
        </div>

        <!-- Top Action Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Fee Collection & Guardian Balances</h2>
                <p class="text-xs text-slate-500">Add new payments, monitor unpaid guardians, and review transaction receipts</p>
            </div>
            <button type="button"
                @click="showAddPayment = !showAddPayment"
                class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl transition flex items-center gap-2">
                <i class="bi bi-plus-circle-fill"></i>
                <span x-text="showAddPayment ? 'Hide Add Payment' : 'Add Payment'"></span>
            </button>
        </div>

        <!-- 2. Add Payment Form -->
        <div x-show="showAddPayment" x-cloak class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900">Add Guardian Fee Payment</h3>
                <p class="text-xs text-slate-500">Select a student, enter amount paid, choose payment method, and add M-Pesa/bank reference</p>
            </div>

            <form action="{{ route('admin.fees.store') }}" method="POST" class="p-6 grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
                @csrf
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Student & Linked Guardian *</label>
                    <select name="student_id" required class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none">
                        <option value="">-- Select Student --</option>
                        @foreach($students as $student)
                        <option value="{{ $student->id }}">
                            {{ $student->admission_number }} — {{ $student->user->name ?? 'Learner' }} ({{ $student->parent->name ?? 'No Guardian' }})
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Term *</label>
                    <select name="term" required class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none">
                        <option value="Term 1 - {{ date('Y') }}">Term 1 - {{ date('Y') }}</option>
                        <option value="Term 2 - {{ date('Y') }}">Term 2 - {{ date('Y') }}</option>
                        <option value="Term 3 - {{ date('Y') }}">Term 3 - {{ date('Y') }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Amount Paid (KES) *</label>
                    <input type="number" name="amount_paid" required min="1" step="0.01" placeholder="e.g., 15000"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Method *</label>
                    <select name="payment_method" required class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none">
                        <option value="mpesa">M-Pesa</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="card">Card</option>
                        <option value="cash">Cash</option>
                        <option value="bursary">Bursary</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Receipt / M-Pesa Code</label>
                    <input type="text" name="transaction_ref" placeholder="e.g., QK89X4P21"
                        class="w-full px-3.5 py-2 text-xs font-mono uppercase rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none">
                </div>

                <div class="md:col-span-6 flex justify-end pt-1">
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl transition flex items-center gap-2">
                        <i class="bi bi-check2-circle"></i>
                        <span>Save Payment</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- 3. Parents / Guardians Who Haven't Paid Full Fees -->
        <div class="bg-white rounded-2xl border border-rose-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-rose-100 bg-rose-50/40 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-rose-900">Parents / Guardians With Unpaid or Partial Fees</h3>
                    <p class="text-xs text-rose-700/80">Guardians who still have an outstanding balance to clear</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-bold">
                    {{ $unpaidAccounts->count() }} Pending
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-6">Parent / Guardian</th>
                            <th class="py-3 px-4">Contact</th>
                            <th class="py-3 px-4">Student & ID</th>
                            <th class="py-3 px-4">Term</th>
                            <th class="py-3 px-4">Paid So Far</th>
                            <th class="py-3 px-6 text-right">Balance Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($unpaidAccounts as $account)
                        @php $balanceDue = max(0, $account->amount_due - $account->amount_paid); @endphp
                        <tr class="hover:bg-rose-50/30">
                            <td class="py-3.5 px-6 font-semibold text-slate-900">
                                {{ $account->guardian->name ?? 'Unlinked Guardian' }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                <p>{{ $account->guardian->phone ?? 'No phone' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $account->guardian->email ?? '' }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-slate-800">{{ $account->student->user->name ?? 'Student' }}</p>
                                <span class="text-[10px] font-mono text-indigo-600">{{ $account->student->admission_number ?? '' }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">{{ $account->term }}</td>
                            <td class="py-3.5 px-4 font-semibold text-slate-700">KES {{ number_format($account->amount_paid) }}</td>
                            <td class="py-3.5 px-6 text-right font-bold text-rose-600">
                                KES {{ number_format($balanceDue) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-emerald-700 font-medium">
                                All guardians have cleared their fee balances!
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. All Fee Payment Records Ledger -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900">All Student Fee Records</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-6">Student</th>
                            <th class="py-3 px-4">Guardian</th>
                            <th class="py-3 px-4">Method & Ref</th>
                            <th class="py-3 px-4">Due</th>
                            <th class="py-3 px-4">Paid</th>
                            <th class="py-3 px-4">Balance</th>
                            <th class="py-3 px-4">M-Pesa Receipt</th>
                            <th class="py-3 px-6 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payments as $payment)
                        @php
                            $balance = max(0, (float) $payment->amount_due - (float) $payment->amount_paid);
                            $isComplete = (float) $payment->amount_due > 0 && $balance <= 0;
                            $statusLabel = $isComplete ? 'Fully Paid' : ((float) $payment->amount_paid > 0 ? 'Partial Payment' : 'Unpaid');
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-6">
                                <p class="font-semibold text-slate-900">{{ $payment->student->user->name ?? 'Student' }}</p>
                                <span class="text-[10px] font-mono text-slate-400">{{ $payment->student->admission_number ?? '' }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-700">{{ $payment->guardian->name ?? 'Unlinked' }}</td>
                            <td class="py-3.5 px-4 uppercase font-mono text-[11px]">
                                {{ str_replace('_', ' ', $payment->payment_method) }}
                                <span class="block text-slate-400">{{ $payment->mpesa_receipt ?? $payment->transaction_ref ?? '—' }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">KES {{ number_format($payment->amount_due) }}</td>
                            <td class="py-3.5 px-4 font-bold text-emerald-700">KES {{ number_format($payment->amount_paid) }}</td>
                            <td class="py-3.5 px-4 font-semibold {{ $balance > 0 ? 'text-rose-600' : 'text-emerald-700' }}">KES {{ number_format($balance) }}</td>
                            <td class="py-3.5 px-4 font-mono text-slate-600">{{ $payment->mpesa_receipt ?? '—' }}</td>
                            <td class="py-3.5 px-6 text-right">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $isComplete ? 'bg-emerald-50 text-emerald-700' : ((float) $payment->amount_paid > 0 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">No fee records yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</x-portal-layout>