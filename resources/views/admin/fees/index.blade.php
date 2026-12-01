@extends('admin.layouts.app')
@section('title', 'Fee Sheet | Admin')
@section('page_title', 'Student Fee Sheet')
@section('page_subtitle', 'Monthly payments in one place, organized like your spreadsheet.')
@push('styles')
<style>
    .fee-toolbar { display:flex; flex-wrap:wrap; align-items:end; gap:.8rem; padding:1.25rem; border-bottom:1px solid var(--line); }
    .fee-toolbar .field { flex:1; min-width:10rem; margin:0; }
    .fee-toolbar .field:first-child { flex:1.5; }
    .fee-filter-total { flex-shrink:0; padding:.35rem 0; }
    .fee-filter-total span { display:block; font-size:.7rem; color:var(--muted); margin-bottom:.4rem; }
    .fee-filter-total strong { font-size:1rem; font-variant-numeric:tabular-nums; }
    .fee-filter-total:first-of-type strong { color:#75e6ab; }
    .fee-scroll { overflow:auto; max-height:70vh; border-top:1px solid var(--line); scrollbar-width:thin; scrollbar-color:#8750f7 #160d21; }
    .fee-scroll::-webkit-scrollbar { width:6px; height:6px; }
    .fee-scroll::-webkit-scrollbar-track { background:#160d21; border-radius:999px; }
    .fee-scroll::-webkit-scrollbar-thumb { background:#8750f7; border-radius:999px; }
    .fee-scroll::-webkit-scrollbar-thumb:hover { background:#b57dff; }
    .fee-scroll::-webkit-scrollbar-corner { background:#160d21; }
    .fee-sheet { border-collapse:separate; border-spacing:0; width:max-content; min-width:100%; font-size:.8rem; }
    .fee-sheet th, .fee-sheet td { border-right:1px solid var(--line); border-bottom:1px solid var(--line); padding:0; white-space:nowrap; }
    .fee-sheet th[rowspan], .fee-sheet tbody td.fee-name, .fee-sheet tbody td.fee-course, .fee-sheet tbody td.fee-card-id { vertical-align:middle; }
    .fee-sheet thead th { position:sticky; top:0; z-index:3; background:#26173a; padding:.65rem; text-transform:none; letter-spacing:normal; text-align:center; color:var(--text); }
    .fee-sheet thead tr:first-child { height:38px; }
    .fee-sheet thead tr:nth-child(2) th { top:38px; padding:.35rem .6rem; font-size:.7rem; color:var(--muted); background:#1e122e; }
    .fee-sheet .fee-name { position:sticky; left:0; min-width:180px; max-width:220px; background:#140c1c; z-index:2; box-shadow:3px 0 8px rgba(0,0,0,.2); }
    .fee-sheet thead .fee-name { z-index:5; background:#26173a; }
    .fee-sheet tbody tr:hover > td { background-color:#20112f; }
    .fee-student { display:block; padding:.45rem .65rem; overflow:hidden; text-overflow:ellipsis; }
    .fee-sheet .fee-course, .fee-sheet .fee-card-id { padding:.45rem .65rem; color:var(--muted); }
    .fee-cell { min-width:100px; }
    .fee-cell button { border:0; border-radius:0; width:100%; min-height:42px; padding:.35rem .6rem; background:transparent; color:var(--muted); cursor:pointer; font-size:.78rem; line-height:1.3; }
    .fee-cell button:hover, .fee-cell button:focus-visible { background:rgba(135,80,247,.18); outline:2px solid var(--primary-2); outline-offset:-2px; }
    .fee-cell.is-paid { background:rgba(39,196,107,.08); }
    .fee-cell.is-paid button { color:#75e6ab; }
    .fee-cell.is-partial { background:rgba(245,183,65,.08); }
    .fee-cell.is-partial button { color:#f5ce79; }
    .fee-cell.is-unpaid button { color:#f99caa; }
    .fee-cell small { display:block; margin-top:.15rem; color:var(--muted); font-size:.65rem; }
    .fee-sheet .fee-total { padding:.45rem .65rem; text-align:right; min-width:100px; font-variant-numeric:tabular-nums; }
    .fee-dialog { width:min(520px, calc(100% - 2rem)); max-height:90vh; overflow:auto; border:1px solid var(--line); border-radius:1rem; padding:1.5rem; background:var(--panel); color:var(--text); box-shadow:0 24px 80px #0008; }
    .fee-dialog::backdrop { background:rgba(0,0,0,.7); backdrop-filter:blur(4px); }
    .fee-dialog h2 { margin:0 0 .5rem; font-size:1.2rem; }
    .fee-dialog p { color:var(--muted); font-size:.8rem; line-height:1.6; }
    .fee-dialog .form-grid { margin:1.25rem 0; grid-template-columns:repeat(2,minmax(0,1fr)); align-items:start; }
    .fee-month-badge { display:inline-flex; align-items:center; gap:.6rem; padding:.55rem .85rem; border:1px solid var(--line); border-radius:999px; background:rgba(135,80,247,.14); font-size:.8rem; color:var(--muted); margin-top:.5rem; }
    .fee-month-badge strong { color:var(--text); font-size:.95rem; }
    .fee-empty { padding:2rem !important; text-align:center; color:var(--muted); }
    @media(max-width:560px) { .fee-sheet .fee-name { min-width:140px; max-width:160px; } }

</style>
@endpush
@section('content')
@php
    $formatAmount = fn ($amount) => number_format((float) $amount, 0);
@endphp
@if ($errors->any())
<div class="admin-card" role="alert" style="padding:1rem;margin-bottom:1rem"><strong>Payment could not be saved</strong><ul>@foreach ($errors->all() as $error)<li class="error">{{ $error }}</li>@endforeach</ul></div>
@endif
<div class="admin-card">
    <form class="fee-toolbar" method="GET" action="{{ route('admin.fees.index') }}">
        <div class="field"><label for="fee-search">Search students</label><input id="fee-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, ID card or student ID"></div>
        <div class="field"><label for="fee-course">Course</label><select id="fee-course" name="course_id"><option value="">All courses</option>@foreach ($courses as $course)<option value="{{ $course->id }}" @selected((string) ($filters['course_id'] ?? '') === (string) $course->id)>{{ $course->name }}</option>@endforeach</select></div>
        <div class="fee-filter-total"><span>Payments added this month</span><strong>{{ $formatAmount($addedThisMonth) }}</strong></div>
        <div class="fee-filter-total"><span>All students · monthly fees</span><strong>{{ $formatAmount($allStudentsFee) }}</strong></div>
    </form>
    <div class="fee-scroll" tabindex="0" role="region" aria-label="Student monthly fee sheet. Scroll horizontally for more months.">
        <table class="fee-sheet">
            <caption class="sr-only" style="position:absolute;width:1px;height:1px;overflow:hidden">Monthly student fees. Each month has a payment date and paid amount. Month 1 is the admission month, or the earliest recorded month if earlier.</caption>
            <thead><tr><th rowspan="2" class="fee-name" scope="col">Name</th><th rowspan="2" scope="col">Course</th><th rowspan="2" scope="col">ID Card</th>
                @foreach ($months as $number)<th colspan="2" scope="colgroup">{{ $number . (($number % 100 >= 11 && $number % 100 <= 13) ? 'th' : ([1 => 'st', 2 => 'nd', 3 => 'rd'][$number % 10] ?? 'th')) }} month</th>@endforeach
                <th rowspan="2" scope="col">Total Paid</th><th rowspan="2" scope="col">Ledger</th>
            </tr><tr>@foreach ($months as $number)<th scope="col">Date</th><th scope="col">Amount Paid</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($rows as $row)
                @php
                    $student = $row['student'];
                    $fee = $row['fee'];
                @endphp
                <tr>
                    <td class="fee-name"><a class="fee-student" href="{{ route('admin.students.show', $student) }}" title="{{ $student->student_name }}">{{ $student->student_name }}</a></td>
                    <td class="fee-course">{{ $student->course->name }}</td>
                    <td class="fee-card-id">{{ $student->id_card_number }}</td>
                    @foreach ($months as $number)
                        @php
                            $billingMonth = $row['base']->copy()->addMonths($number - 1)->format('Y-m');
                            $payment = $row['payments']->get($billingMonth);
                            $state = !$payment ? '' : ((float) $payment->amount_paid >= (float) $payment->amount_due ? 'is-paid' : ((float) $payment->amount_paid > 0 ? 'is-partial' : 'is-unpaid'));
                        @endphp
                        @foreach (['date', 'amount'] as $cell)
                        <td class="fee-cell {{ $state }}">
                            <button type="button" data-fee-month data-fee="{{ $fee?->id }}" data-student-id="{{ $student->id }}" data-student="{{ $student->student_name }}" data-month="{{ $billingMonth }}" data-number="{{ $number }}" data-due="{{ $student->monthly_fee }}" data-paid="{{ $payment?->amount_paid ?? 0 }}" data-date="{{ $payment?->paid_at?->format('Y-m-d') }}" aria-label="Edit month {{ $number }} amount and date for {{ $student->student_name }}, billing {{ $billingMonth }}">
                                @if ($cell === 'date')
                                    {{ $payment?->paid_at?->format('d-M-y') ?? '—' }}
                                @else
                                    {{ $payment ? $formatAmount($payment->amount_paid) : '+' }}
                                @endif
                            </button>
                        </td>
                        @endforeach
                    @endforeach
                    <td class="fee-total">{{ $formatAmount($row['paid']) }}</td>
                    <td style="padding:.35rem">@if ($fee)<a class="button button--ghost button--sm" href="{{ route('admin.fees.show', $fee) }}">View Ledger</a>@else<a class="button button--sm" href="{{ route('admin.fees.create', ['student_id' => $student->id]) }}">Set Up Fee</a>@endif</td>
                </tr>
            @empty<tr><td class="fee-empty" colspan="29">No students match these filters.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>
<dialog class="fee-dialog" id="fee-payment-dialog" aria-labelledby="fee-dialog-title">
    <h2 id="fee-dialog-title">Monthly Payment</h2><p id="fee-dialog-description"></p>
    @if ($errors->any())<ul role="alert">@foreach ($errors->all() as $error)<li class="error">{{ $error }}</li>@endforeach</ul>@endif
    <form method="POST" action="{{ route('admin.fees.sheet.save') }}" id="fee-payment-form">
        @csrf
        <input type="hidden" name="student_id" id="sheet-student-id"><input type="hidden" name="fee_record_id" id="sheet-fee-id"><input type="hidden" name="billing_month" id="sheet-month">
        @foreach (['q', 'course_id', 'start'] as $filter)<input type="hidden" name="{{ $filter }}" value="{{ $filters[$filter] ?? '' }}">@endforeach
        <input id="sheet-due" name="amount_due" type="hidden">
        <div class="fee-month-badge">Fee: <strong id="sheet-fee-badge"></strong></div>
        <div class="form-grid">
            <div class="field"><label for="sheet-paid">Amount Paid</label><input id="sheet-paid" name="amount_paid" type="number" min="0" step="1" required></div>
            <div class="field"><label for="sheet-paid-at">Payment Date</label><input id="sheet-paid-at" name="paid_at" type="date"><small>Use the actual date the payment was received.</small></div>
        </div>
        <p>Saving updates this month's entry. Use the ledger to delete a month or view the full payment history.</p>
        <div class="stack-actions"><button class="button" type="submit">Save Payment</button><button class="button button--ghost" type="button" id="close-fee-dialog">Cancel</button></div>
    </form>
</dialog>
@push('scripts')
<script>
(() => {
    const filters = document.querySelector('.fee-toolbar');
    const search = document.getElementById('fee-search');
    let searchTimer;
    search.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => filters.requestSubmit(), 600);
    });
    document.getElementById('fee-course').addEventListener('change', () => filters.requestSubmit());
    const dialog = document.getElementById('fee-payment-dialog');
    const due = document.getElementById('sheet-due');
    const paid = document.getElementById('sheet-paid');
    const date = document.getElementById('sheet-paid-at');
    const validatePayment = () => {
        document.getElementById('sheet-fee-badge').textContent = new Intl.NumberFormat('en', { maximumFractionDigits: 0 }).format(Number(due.value));
        date.required = Number(paid.value) > 0;
    };
    document.querySelectorAll('[data-fee-month]').forEach(button => button.addEventListener('click', () => {
        const entry = button.dataset;
        document.getElementById('fee-dialog-description').textContent = `${entry.student} · Month ${entry.number} · Billing ${entry.month}`;
        document.getElementById('sheet-fee-id').value = entry.fee;
        document.getElementById('sheet-student-id').value = entry.studentId;
        document.getElementById('sheet-month').value = entry.month;
        due.value = entry.due;
        paid.value = Number(entry.paid) > 0 ? String(Number(entry.paid)) : '';
        date.value = entry.date;
        validatePayment();
        dialog.showModal();
    }));
    const previous = @json(old());
    if ((previous.fee_record_id || previous.student_id) && previous.billing_month) {
        document.getElementById('sheet-fee-id').value = previous.fee_record_id || '';
        document.getElementById('sheet-student-id').value = previous.student_id || '';
        document.getElementById('sheet-month').value = previous.billing_month;
        document.getElementById('fee-dialog-description').textContent = `Billing ${previous.billing_month} · Please correct the payment details.`;
        due.value = previous.amount_due || '';
        paid.value = previous.amount_paid || '';
        date.value = previous.paid_at || '';
        validatePayment();
        dialog.showModal();
    }
    due.addEventListener('input', validatePayment);
    paid.addEventListener('input', validatePayment);
    document.getElementById('close-fee-dialog').addEventListener('click', () => dialog.close());
    document.getElementById('fee-payment-form').addEventListener('submit', event => {
        const button = event.submitter;
        if (button) { button.disabled = true; button.textContent = 'Saving…'; }
    });
})();
</script>
@endpush
@endsection
