@php($editing = $student->exists)
@extends('admin.layouts.app')
@section('title', $title . ' | Admin')
@section('page_title', $title)
@section('page_subtitle', 'Manage student details and course enrollment.')
@push('styles')
<link rel="stylesheet" href="{{ public_asset('assets/vendor/intl-tel-input/css/intlTelInput.css') }}">
<style>

    .student-form-grid { grid-template-columns:repeat(3,minmax(0,1fr)); }
    .student-first-row { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem; }
    .student-first-row--editing { grid-template-columns:repeat(3,minmax(0,1fr)); }
    .student-form-grid > .field { min-width:0; }
    @media(max-width:1100px) { .student-form-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media(max-width:600px) { .student-form-grid, .student-first-row { grid-template-columns:1fr; } }

    .field .student-date-input {
        color-scheme:dark;
        min-height:3rem;
        background:linear-gradient(135deg, rgba(135,80,247,.09), rgba(255,255,255,.025));
        border-color:rgba(135,80,247,.3);
        font-variant-numeric:tabular-nums;
        transition:border-color .18s ease, box-shadow .18s ease;
    }
    .field .student-date-input:hover { border-color:rgba(181,125,255,.65); }
    .field .student-date-input:focus { border-color:var(--primary-2); box-shadow:0 0 0 3px rgba(135,80,247,.15); }
    .student-date-input::-webkit-datetime-edit { padding:.1rem 0; }
    .student-date-input::-webkit-datetime-edit-fields-wrapper { padding:0; }
    .student-date-input::-webkit-calendar-picker-indicator {
        padding:.4rem;
        margin:-.3rem -.4rem -.3rem .5rem;
        border-radius:.5rem;
        background-color:rgba(135,80,247,.18);
        cursor:pointer;
        opacity:.85;
    }
    .student-date-input::-webkit-calendar-picker-indicator:hover { background-color:rgba(135,80,247,.32); opacity:1; }

    .student-phone-field .iti { width:100%; }
    .iti {
        --iti-border-color:var(--line);
        --iti-hover-color:rgba(135,80,247,.16);
        --iti-country-selector-bg:#1b1026;
        --iti-icon-color:var(--muted);
        --iti-text-color:var(--text);
    }
    .student-phone-field .iti input[type="tel"] { width:100%; }
    .student-phone-field .iti__selected-country { border-radius:.75rem 0 0 .75rem; color:var(--text); }
    .iti__country-container { padding:1px; }
    .iti__country-selector { border-radius:.75rem; box-shadow:0 12px 30px #0006; }
    .iti__search-input { color:var(--text); background:var(--panel); }
    .iti__country-list { scrollbar-width:thin; scrollbar-color:var(--primary) var(--panel); }
    .iti__country { color:var(--text); font-size:.85rem; }
    .iti__dial-code { color:var(--muted); }
</style>
@endpush
@section('content')
@if ($courses->isEmpty() || $instructors->isEmpty())
    <div class="admin-card"><div class="admin-card__body"><p>Create at least one course and one instructor before creating students.</p><div class="stack-actions"><a class="button" href="{{ route('admin.courses.create') }}">Add Course</a><a class="button button--ghost" href="{{ route('admin.instructors.create') }}">Add Instructor</a></div></div></div>
@else
<div class="admin-card"><div class="admin-card__body"><form action="{{ $editing ? route('admin.students.update', $student) : route('admin.students.store') }}" method="POST">
@csrf @if ($editing) @method('PUT') @endif
<div class="form-grid student-form-grid">
<div class="field--full student-first-row {{ $editing ? 'student-first-row--editing' : '' }}">
    <div class="field"><label for="student_name">Student Name</label><input id="student_name" name="student_name" autocapitalize="words" value="{{ old('student_name', $student->student_name) }}" required>@error('student_name')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="monthly_fee">Monthly Fee</label><input id="monthly_fee" name="monthly_fee" type="number" min="0" max="9999999999" step="1" value="{{ old('monthly_fee', $student->exists ? $student->monthly_fee : '') }}" required>@error('monthly_fee')<span class="error">{{ $message }}</span>@enderror</div>
@if ($editing)
    <div class="field"><label for="status">Student Status</label><select id="status" name="status" required>@foreach (\App\Models\Student::STATUSES as $value => $label)<option value="{{ $value }}" @selected(old('status', $student->status) === $value)>{{ $label }}</option>@endforeach</select>@error('status')<span class="error">{{ $message }}</span>@enderror</div>
@endif
</div>
    <div class="field student-phone-field"><label for="contact_number">Student Contact Number</label><input id="contact_number" name="contact_number" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('contact_number', $student->contact_number) }}" required>@error('contact_number')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="id_card_number">ID Card Number</label><input id="id_card_number" name="id_card_number" inputmode="numeric" maxlength="15" pattern="[0-9]{5}-[0-9]{7}-[0-9]" title="Enter 13 digits in the format 38403-8788065-9" value="{{ old('id_card_number', $student->id_card_number) }}" required>@error('id_card_number')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="father_name">Father Name</label><input id="father_name" name="father_name" autocapitalize="words" value="{{ old('father_name', $student->father_name) }}" required>@error('father_name')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field student-phone-field"><label for="father_contact_number">Father Contact Number</label><input id="father_contact_number" name="father_contact_number" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('father_contact_number', $student->father_contact_number) }}" required>@error('father_contact_number')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="date_of_birth">Date of Birth</label><input id="date_of_birth" name="date_of_birth" type="date" class="student-date-input" value="{{ old('date_of_birth', $student->date_of_birth?->format('Y-m-d')) }}" required>@error('date_of_birth')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="date_of_admission">Date of Admission</label><input id="date_of_admission" name="date_of_admission" type="date" class="student-date-input" value="{{ old('date_of_admission', $student->date_of_admission?->format('Y-m-d')) }}" required>@error('date_of_admission')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="course_id">Course</label><select id="course_id" name="course_id" required><option value="">Select a course</option>@foreach ($courses as $course)<option value="{{ $course->id }}" data-duration="{{ $course->duration }}" data-fee="{{ $course->fee_amount }}" @selected((string) old('course_id', $student->course_id) === (string) $course->id)>{{ $course->name }} ({{ $course->duration }})</option>@endforeach</select>@error('course_id')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="email">Email (optional)</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $student->email) }}">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="degree">Degree</label><input id="degree" name="degree" autocapitalize="characters" value="{{ old('degree', $student->degree) }}" required>@error('degree')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="instructor_id">Instructor</label><select id="instructor_id" name="instructor_id" required><option value="">Select an instructor</option>@foreach ($instructors as $instructor)<option value="{{ $instructor->id }}" @selected((string) old('instructor_id', $student->instructor_id) === (string) $instructor->id)>{{ $instructor->name }}</option>@endforeach</select>@error('instructor_id')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field field--full"><label for="address">Address</label><textarea id="address" name="address" autocapitalize="words" required>{{ old('address', $student->address) }}</textarea>@error('address')<span class="error">{{ $message }}</span>@enderror</div>
</div>
<div class="stack-actions"><button class="button" type="submit">Save Student</button><a class="button button--ghost" href="{{ route('admin.students.index') }}">Cancel</a></div>
</form></div></div>
@push('scripts')
<script src="{{ public_asset('assets/vendor/intl-tel-input/js/intlTelInputWithUtils.min.js') }}"></script>
<script>
const degreeInput = document.getElementById('degree');
degreeInput.addEventListener('input', () => {
    const start = degreeInput.selectionStart;
    const end = degreeInput.selectionEnd;
    degreeInput.value = degreeInput.value.toUpperCase();
    degreeInput.setSelectionRange(start, end);
});

const phoneFields = ['contact_number', 'father_contact_number'].map(id => {
    const input = document.getElementById(id);
    const instance = intlTelInput(input, {
        initialCountry: 'pk',
        countryOrder: ['pk'],
        separateDialCode: true,
        countrySearch: true,
        autoPlaceholder: 'off',
    });
    return { input, instance };
});
phoneFields[0].input.form.addEventListener('submit', () => {
    phoneFields.forEach(({ input, instance }) => {
        const internationalNumber = instance.getNumber();
        if (internationalNumber) input.value = internationalNumber;
    });
});

document.querySelectorAll('#student_name, #father_name, #address').forEach(input => {
    input.addEventListener('input', () => {
        const start = input.selectionStart;
        const end = input.selectionEnd;
        input.value = input.value.replace(/(^|\s)(\p{L})/gu, (match, space, letter) => space + letter.toLocaleUpperCase());
        input.setSelectionRange(start, end);
    });
});

const idCardInput = document.getElementById('id_card_number');

const formatIdCard = () => {
    const digitsBeforeCursor = idCardInput.value.slice(0, idCardInput.selectionStart).replace(/[^0-9]/g, '').length;
    const digits = idCardInput.value.replace(/[^0-9]/g, '').slice(0, 13);
    let formatted = digits.slice(0, 5);
    if (digits.length >= 5) formatted += '-' + digits.slice(5, 12);
    if (digits.length >= 12) formatted += '-' + digits.slice(12);
    idCardInput.value = formatted;
    const position = Math.min(digitsBeforeCursor + (digitsBeforeCursor >= 5 ? 1 : 0) + (digitsBeforeCursor >= 12 ? 1 : 0), formatted.length);
    idCardInput.setSelectionRange(position, position);
};

idCardInput.addEventListener('beforeinput', (event) => {
    const start = idCardInput.selectionStart;
    if (start !== idCardInput.selectionEnd) return;
    // Skip the fixed separators when deleting, so backspace removes a digit.
    if (event.inputType === 'deleteContentBackward' && idCardInput.value[start - 1] === '-') {
        idCardInput.setSelectionRange(start - 1, start - 1);
    } else if (event.inputType === 'deleteContentForward' && idCardInput.value[start] === '-') {
        idCardInput.setSelectionRange(start + 1, start + 1);
    }
});
idCardInput.addEventListener('input', formatIdCard);
formatIdCard();

const courseSelect = document.getElementById('course_id');
courseSelect?.addEventListener('change', () => {
    const option = courseSelect.selectedOptions[0];
    const monthlyFee = document.getElementById('monthly_fee');
    if (monthlyFee.value === '') monthlyFee.value = option?.dataset.fee || '';
});
</script>@endpush
@endif
@endsection
