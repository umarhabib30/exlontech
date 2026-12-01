@php($editing = $fee->exists)
@extends('admin.layouts.app')
@section('title', $title . ' | Admin')
@section('page_title', $title)
@section('page_subtitle', 'Set the monthly fee for an existing student. Manage personal details on the Students page.')
@section('content')
@if ($students->isEmpty())
<div class="admin-card"><div class="admin-card__body"><p>Create a student before adding a fee record.</p><a class="button" href="{{ route('admin.students.create') }}">Add Student</a></div></div>
@else
<div class="admin-card"><div class="admin-card__body"><form method="POST" action="{{ $editing ? route('admin.fees.update', $fee) : route('admin.fees.store') }}">
@csrf @if ($editing) @method('PUT') @endif
<div class="form-grid">
<div class="field"><label for="student_id">Student</label>
@if ($editing)
<p>{{ $fee->student->student_name }} — {{ $fee->student->id_card_number }}</p>
@else
<select id="student_id" name="student_id" required><option value="">Select an existing student</option>@foreach ($students as $student)<option value="{{ $student->id }}" data-fee="{{ $student->monthly_fee }}" @selected((string) old('student_id', request('student_id')) === (string) $student->id)>{{ $student->student_name }} — {{ $student->id_card_number }} — {{ $student->course->name }}</option>@endforeach</select>
@endif
@error('student_id')<span class="error">{{ $message }}</span>@enderror</div>
<div class="field"><label for="total_fee">Monthly Fee</label><input id="total_fee" name="total_fee" type="number" min="0" step="1" value="{{ old('total_fee', $fee->total_fee) }}" required>@error('total_fee')<span class="error">{{ $message }}</span>@enderror</div>
</div>
<p class="admin-subtitle">The first fee month uses the student's admission date. Changing the monthly fee affects defaults for new months; existing charges stay unchanged.</p>
<div class="stack-actions" style="margin-top:1rem"><button class="button">Save Fee Record</button><a class="button button--ghost" href="{{ route('admin.fees.index') }}">Cancel</a></div>
</form></div></div>
@push('scripts')<script>
const studentSelect = document.getElementById('student_id');
if (studentSelect && !document.getElementById('total_fee').value) {
    document.getElementById('total_fee').value = studentSelect.selectedOptions[0]?.dataset.fee || '';
}
studentSelect?.addEventListener('change', () => {
    document.getElementById('total_fee').value = studentSelect.selectedOptions[0]?.dataset.fee || '';
});
</script>@endpush
@endif
@endsection
