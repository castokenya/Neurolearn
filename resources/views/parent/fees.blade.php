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

    <div hidden role="status" aria-live="polite" data-payment-banner
        class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800"></div>

    <!-- Fee Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-medium text-slate-500">Total Billed</span>
            <p data-fee-summary="total_billed" class="text-2xl font-bold text-slate-900 mt-1">KES {{ number_format($totalDue) }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-medium text-slate-500">Total Paid</span>
            <p data-fee-summary="total_paid" class="text-2xl font-bold text-emerald-600 mt-1">KES {{ number_format($totalPaid) }}</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-medium text-slate-500">Outstanding Balance</span>
            <p data-fee-summary="outstanding_balance" class="text-2xl font-bold {{ $totalRemaining > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-1">
                KES {{ number_format($totalRemaining) }}
            </p>
        </div>
    </div>

    <!-- Invoices Table -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200/80 shadow-xs overflow-x-auto">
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
                @php
                    $isComplete = (float) $invoice->amount_due > 0 && $balance <= 0;
                    $statusLabel = $isComplete ? 'Paid' : ((float) $invoice->amount_paid > 0 ? 'Partial' : 'Unpaid');
                @endphp
                <tr id="fee-row-{{ $invoice->id }}" data-fee-row="{{ $invoice->id }}">
                    <td class="py-3 pr-4 font-semibold text-slate-900">{{ $invoice->student->user->name }}</td>
                    <td class="py-3 pr-4 text-slate-600">{{ $invoice->term }}</td>
                    <td data-fee-due class="py-3 pr-4 text-slate-700">KES {{ number_format($invoice->amount_due) }}</td>
                    <td data-fee-paid class="py-3 pr-4 text-emerald-700 font-semibold">KES {{ number_format($invoice->amount_paid) }}</td>
                    <td data-fee-balance class="py-3 pr-4 font-bold {{ $balance > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                        KES {{ number_format($balance) }}
                    </td>
                    <td data-fee-method-ref class="py-3 pr-4 text-slate-500">
                        {{ $invoice->payment_method ? strtoupper($invoice->payment_method) : '—' }}
                        @if($invoice->mpesa_receipt)
                        <span class="block text-xs text-slate-500">M-Pesa receipt: {{ $invoice->mpesa_receipt }}</span>
                        @elseif($invoice->transaction_ref)
                        <span class="block text-xs">{{ $invoice->transaction_ref }}</span>
                        @endif
                    </td>
                    <td class="py-3">
                        <span data-fee-status class="px-2.5 py-1 rounded-full font-semibold {{ $isComplete ? 'bg-emerald-50 text-emerald-700' : ((float) $invoice->amount_paid > 0 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                            {{ $statusLabel }}
                        </span>
                    </td>
                    <td class="py-3">
                        @if(!$isComplete)
                        <form data-payment-form method="POST" action="{{ route('parent.fees.mpesa.stk') }}" class="flex min-w-48 flex-col gap-1">
                            @csrf
                            <input type="hidden" name="fee_payment_id" value="{{ $invoice->id }}">
                            <input type="tel" name="phone" required maxlength="30" value="{{ auth()->user()->phone }}"
                                placeholder="M-Pesa phone" aria-label="M-Pesa phone number"
                                class="w-full rounded-lg border border-slate-200 px-2 py-1 text-xs">
                            <div class="flex gap-1">
                                <input data-payment-amount type="number" name="amount" required min="1" max="{{ (int) floor($balance) }}"
                                    step="1" value="{{ (int) floor($balance) }}" aria-label="Payment amount in Kenyan shillings"
                                    class="w-24 rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                <button type="submit" class="rounded-lg bg-emerald-600 px-2 py-1 text-xs font-semibold text-white hover:bg-emerald-700">
                                    Pay with M-Pesa
                                </button>
                            </div>
                        </form>
                        @endif
                        @if($invoice->checkout_request_id && ($invoice->mpesa_status === 'pending' || (!$invoice->mpesa_status && !$invoice->mpesa_receipt)))
                        <button type="button" class="mt-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                            data-mpesa-status-url="{{ route('parent.fees.mpesa.status', $invoice) }}"
                            aria-label="Refresh payment status">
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
        const pendingStatusButtons = [...document.querySelectorAll('[data-mpesa-status-url]')];
        const currency = new Intl.NumberFormat('en-KE', { maximumFractionDigits: 0 });
        const statusClasses = {
            Paid: ['bg-emerald-50', 'text-emerald-700'],
            Partial: ['bg-amber-50', 'text-amber-700'],
            Unpaid: ['bg-rose-50', 'text-rose-700']
        };
        let reloadScheduled = false;

        function setSummary(name, value) {
            const element = document.querySelector(`[data-fee-summary="${name}"]`);
            if (element) element.textContent = `KES ${currency.format(value)}`;
            if (name === 'outstanding_balance' && element) {
                element.classList.toggle('text-rose-600', value > 0);
                element.classList.toggle('text-emerald-600', value <= 0);
            }
        }

        function updatePaymentRow(payment) {
            const row = document.querySelector(`[data-fee-row="${payment.fee_id}"]`);
            if (!row) return;

            row.querySelector('[data-fee-due]').textContent = `KES ${currency.format(payment.amount_due)}`;
            row.querySelector('[data-fee-paid]').textContent = `KES ${currency.format(payment.amount_paid)}`;
            const balanceCell = row.querySelector('[data-fee-balance]');
            balanceCell.textContent = `KES ${currency.format(payment.balance)}`;
            balanceCell.classList.toggle('text-rose-600', payment.balance > 0);
            balanceCell.classList.toggle('text-slate-500', payment.balance <= 0);

            const methodCell = row.querySelector('[data-fee-method-ref]');
            methodCell.replaceChildren(document.createTextNode(payment.method_ref ? 'MPESA' : '—'));
            if (payment.method_ref) {
                const ref = document.createElement('span');
                ref.className = 'block text-xs text-slate-500';
                ref.textContent = `M-Pesa receipt / reference: ${payment.method_ref}`;
                methodCell.append(ref);
            }

            const badge = row.querySelector('[data-fee-status]');
            badge.textContent = payment.status;
            badge.classList.remove('bg-emerald-50', 'text-emerald-700', 'bg-amber-50', 'text-amber-700', 'bg-rose-50', 'text-rose-700');
            badge.classList.add(...(statusClasses[payment.status] || statusClasses.Unpaid));

            const form = row.querySelector('[data-payment-form]');
            if (form) {
                form.hidden = payment.balance <= 0;
                const amountInput = form.querySelector('[data-payment-amount]');
                if (amountInput && payment.balance > 0) {
                    amountInput.max = Math.floor(payment.balance);
                    amountInput.value = Math.floor(payment.balance);
                }
            }
        }

        async function refreshPaymentStatus(button, manual = false) {
            if (button.dataset.checking === 'true') return;
            button.dataset.checking = 'true';
            const message = button.parentElement.querySelector('[data-mpesa-status-message]');
            button.disabled = true;
            if (manual) message.textContent = 'Checking payment status...';

            try {
                const response = await fetch(button.dataset.mpesaStatusUrl, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                if (!response.ok) throw new Error('Unable to check status');
                const payment = await response.json();
                setSummary('total_billed', payment.total_billed);
                setSummary('total_paid', payment.total_paid);
                setSummary('outstanding_balance', payment.outstanding_balance);
                updatePaymentRow(payment);
                message.textContent = payment.message;

                if (payment.mpesa_status === 'completed') {
                    const banner = document.querySelector('[data-payment-banner]');
                    banner.textContent = payment.message;
                    banner.hidden = false;
                    button.hidden = true;
                    if (!reloadScheduled) {
                        reloadScheduled = true;
                        window.setTimeout(() => window.location.reload(), 1200);
                    }
                } else if (payment.mpesa_status === 'failed') {
                    button.hidden = true;
                } else if (!manual && !message.textContent) {
                    message.textContent = 'Payment is still pending. We will keep checking automatically.';
                }
            } catch (error) {
                message.textContent = 'Could not check the payment status. Please try again.';
                console.error(error);
            } finally {
                button.disabled = false;
                button.dataset.checking = 'false';
            }
        }

        pendingStatusButtons.forEach((button) => {
            button.dataset.pollStarted = String(Date.now());
            button.addEventListener('click', () => refreshPaymentStatus(button, true));
        });
        if (pendingStatusButtons.length) {
            window.setInterval(() => {
                if (document.hidden) return;
                pendingStatusButtons.forEach((button) => {
                    const withinPollingWindow = Date.now() - Number(button.dataset.pollStarted) < 90000;
                    if (!button.hidden && withinPollingWindow) refreshPaymentStatus(button);
                });
            }, 3000);
        }
    </script>

</x-portal-layout>