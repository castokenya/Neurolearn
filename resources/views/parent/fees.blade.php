<x-portal-layout title="Fees & Invoices — Parent Portal" header="Term Fees & Payment History">

    @if($errors->any())
    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <ul class="list-disc space-y-1 pl-5">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Fee Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-medium text-slate-500">Total Billed</span>
            <p class="text-2xl font-bold text-slate-900 mt-1">KES {{ number_format($totalDue) }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-medium text-slate-500">Total Paid</span>
            <p class="text-2xl font-bold text-emerald-600 mt-1">KES {{ number_format($totalPaid) }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-medium text-slate-500">Outstanding Balance</span>
            <p class="text-2xl font-bold {{ $totalRemaining > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-1">
                KES {{ number_format($totalRemaining) }}
            </p>
        </div>
    </div>

    <!-- Invoices Table -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs overflow-x-auto">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Fee Invoices & Receipts</h2>

        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase text-[11px]">
                    <th class="py-2.5 pr-4">Learner</th>
                    <th class="py-2.5 pr-4">Term</th>
                    <th class="py-2.5 pr-4">Amount Due</th>
                    <th class="py-2.5 pr-4">Paid</th>
                    <th class="py-2.5 pr-4">Balance</th>
                    <th class="py-2.5 pr-4">Method & Ref</th>
                    <th class="py-2.5">Status</th>
                    <th class="py-2.5">Payment</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($invoices as $invoice)
                @php $balance = max(0, $invoice->amount_due - $invoice->amount_paid); @endphp
                @php $isComplete = in_array($invoice->status, ['paid', 'successful'], true) || ((float) $invoice->amount_due > 0 && $balance <= 0); @endphp
                <tr>
                    <td class="py-3 pr-4 font-semibold text-slate-900">{{ $invoice->student->user->name }}</td>
                    <td class="py-3 pr-4 text-slate-600">{{ $invoice->term }}</td>
                    <td class="py-3 pr-4 text-slate-700">KES {{ number_format($invoice->amount_due) }}</td>
                    <td class="py-3 pr-4 text-emerald-700 font-semibold">KES {{ number_format($invoice->amount_paid) }}</td>
                    <td class="py-3 pr-4 font-bold {{ $balance > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                        KES {{ number_format($balance) }}
                    </td>
                    <td class="py-3 pr-4 text-slate-500">
                        {{ $invoice->payment_method ? strtoupper($invoice->payment_method) : '—' }}
                        @if($invoice->mpesa_receipt)
                        <span class="block text-xs text-slate-500">M-Pesa receipt: {{ $invoice->mpesa_receipt }}</span>
                        @elseif($invoice->transaction_ref)
                        <span class="block text-xs">{{ $invoice->transaction_ref }}</span>
                        @endif
                    </td>
                    <td class="py-3">
                        <span class="px-2.5 py-1 rounded-full font-semibold {{ $isComplete ? 'bg-emerald-50 text-emerald-700' : ($invoice->status === 'partial' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                            {{ $isComplete ? 'Paid / Successful' : ucfirst($invoice->status) }}
                        </span>
                    </td>
                    <td class="py-3">
                        @if(!$isComplete)
                        <form method="POST" action="{{ route('parent.fees.mpesa.stk') }}" class="flex min-w-48 flex-col gap-1">
                            @csrf
                            <input type="hidden" name="fee_payment_id" value="{{ $invoice->id }}">
                            <input type="tel" name="phone" required maxlength="30" value="{{ auth()->user()->phone }}"
                                placeholder="M-Pesa phone" aria-label="M-Pesa phone number"
                                class="w-full rounded-lg border border-slate-200 px-2 py-1 text-xs">
                            <div class="flex gap-1">
                                <input type="number" name="amount" required min="1" max="{{ (int) floor($balance) }}"
                                    step="1" value="{{ (int) floor($balance) }}" aria-label="Payment amount in Kenyan shillings"
                                    class="w-24 rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                <button type="submit" class="rounded-lg bg-emerald-600 px-2 py-1 text-xs font-semibold text-white hover:bg-emerald-700">
                                    Pay with M-Pesa
                                </button>
                            </div>
                        </form>
                        @endif
                        @if($invoice->checkout_request_id && !$invoice->mpesa_receipt)
                        <button type="button" class="mt-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                            data-mpesa-status-url="{{ route('parent.fees.mpesa.status', $invoice) }}"
                            data-mpesa-status-note>
                            Refresh payment status
                        </button>
                        <span class="block text-xs text-slate-500" aria-live="polite" data-mpesa-status-message></span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="py-4 text-slate-400">No fee invoices found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        document.querySelectorAll('[data-mpesa-status-url]').forEach((button) => {
            button.addEventListener('click', async () => {
                const message = button.parentElement.querySelector('[data-mpesa-status-message]');
                button.disabled = true;
                message.textContent = 'Checking payment status...';

                try {
                    const response = await fetch(button.dataset.mpesaStatusUrl, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error('Unable to check status');
                    }

                    const payment = await response.json();
                    if (payment.complete || payment.mpesa_receipt) {
                        window.location.reload();
                        return;
                    }
                    message.textContent = 'Payment is still pending. Refresh again in a moment.';
                } catch (error) {
                    message.textContent = 'Could not check the payment status. Please try again.';
                } finally {
                    button.disabled = false;
                }
            });
        });
    </script>

</x-portal-layout>