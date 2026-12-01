@extends('admin.layouts.app')
@section('title', $fee->student->student_name . ' | Fees')
@section('page_title', $fee->student->student_name)
@section('page_subtitle', 'Payment history')
@push('styles')
<style>
    .ledger-toolbar, .ledger-summary { display:flex; flex-wrap:wrap; align-items:center; gap:.65rem 1.25rem; }
    .ledger-toolbar { justify-content:space-between; margin-bottom:1rem; }
    .ledger-summary { padding:1rem 1.15rem; border-bottom:1px solid var(--line); font-size:.8rem; color:var(--muted); }
    .ledger-summary strong { color:var(--text); margin-left:.4rem; }
    .ledger-table th, .ledger-table td { padding:.65rem 1.15rem; vertical-align:middle; white-space:nowrap; }
    .ledger-table td { font-size:.85rem; }
    .ledger-table .ledger-amount { font-variant-numeric:tabular-nums; }
    .ledger-table .stack-actions { justify-content:flex-end; gap:.45rem; }
    .ledger-table form { margin:0; }
    .ledger-delete { margin-top:1rem; text-align:right; }
    .ledger-delete button { border:0; background:none; color:var(--muted); cursor:pointer; font-size:.75rem; padding:.4rem; }
    .ledger-delete button:hover { color:#f99caa; }
    .ledger-dialog { width:min(500px, calc(100% - 2rem)); max-height:90vh; overflow:auto; border:1px solid var(--line); border-radius:1rem; padding:1.5rem; background:var(--panel); color:var(--text); }
    .ledger-dialog::backdrop { background:#000a; backdrop-filter:blur(4px); }
    .ledger-dialog h2 { margin:0 0 1rem; font-size:1.2rem; }
    .ledger-dialog .form-grid { grid-template-columns:repeat(2,minmax(0,1fr)); margin:1rem 0; }
    .ledger-dialog .ledger-month { margin-top:1rem; }
    .ledger-dialog .badge { display:inline-flex; gap:.5rem; }
</style>
@endpush
@section('content')
@php
    $formatAmount = fn ($amount) => number_format((float) $amount, 0);
    $nextMonth = $fee->monthlyPayments->last()?->billing_month?->copy()->addMonth()->format('Y-m') ?? $fee->student->date_of_admission->format('Y-m');
@endphp
<div class="ledger-toolbar">
    <div class="stack-actions"><a href="{{ route('admin.fees.index') }}" class="button button--ghost button--sm"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Fees</a><a href="{{ route('admin.students.show', $fee->student) }}" class="button button--ghost button--sm">Student Profile</a></div>
    <button type="button" class="button button--sm" id="add-ledger-payment"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Payment</button>
</div>
<div class="admin-card">
    <div class="ledger-summary"><span>{{ $fee->student->course->name }}</span><span>Monthly fee <strong>{{ $formatAmount($fee->student->monthly_fee) }}</strong></span><span>Total paid <strong>{{ $formatAmount($fee->monthlyPayments->sum('amount_paid')) }}</strong></span></div>
    <div class="table-wrap"><table class="ledger-table">
        <thead><tr><th>Month</th><th>Payment Date</th><th>Amount Paid</th><th style="text-align:right">Actions</th></tr></thead>
        <tbody>
        @forelse ($fee->monthlyPayments as $payment)
            <tr>
                <td>{{ $payment->billing_month->format('M Y') }}</td>
                <td>{{ $payment->paid_at?->format('d M Y') ?? '—' }}</td>
                <td class="ledger-amount">{{ $formatAmount($payment->amount_paid) }}</td>
                <td><div class="stack-actions">
                    <button type="button" class="button button--ghost button--sm" data-edit-payment data-id="{{ $payment->id }}" data-url="{{ route('admin.fees.months.update', [$fee, $payment]) }}" data-month="{{ $payment->billing_month->format('Y-m') }}" data-paid="{{ $payment->amount_paid }}" data-date="{{ $payment->paid_at?->format('Y-m-d') }}">Edit</button>
                    <form action="{{ route('admin.fees.months.destroy', [$fee, $payment]) }}" method="POST" data-confirm-delete data-confirm-title="Delete this payment?">@csrf @method('DELETE')<button class="button button--danger button--sm" type="submit" aria-label="Delete payment for {{ $payment->billing_month->format('M Y') }}"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button></form>
                </div></td>
            </tr>
        @empty<tr><td colspan="4">No payments yet. Add a payment to get started.</td></tr>@endforelse
        </tbody>
    </table></div>
</div>
<form action="{{ route('admin.fees.destroy', $fee) }}" method="POST" data-confirm-delete data-confirm-title="Delete this fee record?" data-confirm-text="This deletes the fee record and all its monthly payments." class="ledger-delete">@csrf @method('DELETE')<button type="submit"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Delete fee record</button></form>

<dialog class="ledger-dialog" id="ledger-payment-dialog" aria-labelledby="ledger-dialog-title">
    <h2 id="ledger-dialog-title">Add Payment</h2>
    @if ($errors->any())<ul role="alert">@foreach ($errors->all() as $error)<li class="error">{{ $error }}</li>@endforeach</ul>@endif
    <form method="POST" action="{{ route('admin.fees.months.store', $fee) }}" id="ledger-payment-form">
        @csrf
        <input type="hidden" name="_method" id="ledger-method" value="POST">
        <input type="hidden" name="payment_id" id="ledger-payment-id">
        <input type="hidden" name="amount_due" value="{{ $fee->student->monthly_fee }}">
        <span class="badge">Fee: <strong>{{ $formatAmount($fee->student->monthly_fee) }}</strong></span>
        <div class="field ledger-month"><label for="ledger-month">Billing Month</label><input type="month" id="ledger-month" name="billing_month" required></div>
        <div class="form-grid">
            <div class="field"><label for="ledger-paid">Amount Paid</label><input type="number" id="ledger-paid" name="amount_paid" min="0" step="1" required></div>
            <div class="field"><label for="ledger-date">Payment Date</label><input type="date" id="ledger-date" name="paid_at"></div>
        </div>
        <div class="stack-actions"><button class="button" type="submit">Save Payment</button><button class="button button--ghost" type="button" id="cancel-ledger-payment">Cancel</button></div>
    </form>
</dialog>
@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('ledger-payment-dialog');
    const form = document.getElementById('ledger-payment-form');
    const paid = document.getElementById('ledger-paid');
    const date = document.getElementById('ledger-date');
    const openPayment = (entry = {}) => {
        form.action = entry.url || @json(route('admin.fees.months.store', $fee));
        document.getElementById('ledger-method').value = entry.id ? 'PUT' : 'POST';
        document.getElementById('ledger-payment-id').value = entry.id || '';
        document.getElementById('ledger-dialog-title').textContent = entry.id ? 'Edit Payment' : 'Add Payment';
        document.getElementById('ledger-month').value = entry.month || @json($nextMonth);
        paid.value = entry.paid !== undefined && entry.paid !== '' ? String(Number(entry.paid)) : '';
        date.value = entry.date || '';
        date.required = Number(paid.value) > 0;
        dialog.showModal();
    };
    document.getElementById('add-ledger-payment').addEventListener('click', () => openPayment());
    document.querySelectorAll('[data-edit-payment]').forEach(button => button.addEventListener('click', () => openPayment(button.dataset)));
    document.getElementById('cancel-ledger-payment').addEventListener('click', () => dialog.close());
    paid.addEventListener('input', () => { date.required = Number(paid.value) > 0; });
    const previous = @json(old());
    if (previous.billing_month) {
        const button = Array.from(document.querySelectorAll('[data-edit-payment]')).find(button => button.dataset.id === previous.payment_id);
        openPayment({ id: button?.dataset.id, url: button?.dataset.url, month: previous.billing_month, paid: previous.amount_paid, date: previous.paid_at });
    }
})();
</script>
@endpush
@endsection
