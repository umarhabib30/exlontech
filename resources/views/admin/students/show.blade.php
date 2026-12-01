@extends('admin.layouts.app')
@section('title', $student->student_name . ' | Students')
@section('page_title', 'Student Profile')
@section('page_subtitle', 'Personal information and course enrollment.')

@push('styles')
<style>
    .student-profile { display: grid; gap: 1.25rem; }
    .student-back { display: inline-flex; align-items: center; gap: .6rem; color: var(--muted); font-size: .85rem; width: fit-content; }
    .student-back:hover { color: var(--text); }
    .student-hero { padding: 1.75rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; background: radial-gradient(ellipse at top right, rgba(135,80,247,.23), transparent 65%), var(--panel); }
    .student-identity { display: flex; align-items: center; gap: 1.25rem; min-width: 0; }
    .student-avatar { flex-shrink: 0; width: 5rem; height: 5rem; display: grid; place-items: center; border-radius: 1.25rem; background: linear-gradient(145deg, #a474ff, #6327c5); box-shadow: 0 12px 30px rgba(135,80,247,.25); font-size: 1.75rem; font-weight: 700; }
    .student-eyebrow { margin: 0 0 .5rem; font-size: .7rem; letter-spacing: .12em; text-transform: uppercase; color: var(--primary-2); font-weight: 600; }
    .student-name { margin: 0; font-size: clamp(1.35rem, 3vw, 1.9rem); overflow-wrap: anywhere; }
    .student-meta { display: flex; flex-wrap: wrap; gap: .65rem 1.25rem; margin-top: .75rem; font-size: .8rem; color: var(--muted); }
    .student-meta span { display: inline-flex; align-items: center; gap: .5rem; }
    .student-hero .button { flex-shrink: 0; }
    .student-columns { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 1.25rem; align-items: start; }
    .student-section { padding: 1.5rem; }
    .student-section + .student-section { margin-top: 1.25rem; }
    .student-section-title { display: flex; align-items: center; gap: .75rem; margin: 0 0 1.5rem; font-size: 1rem; }
    .student-section-title i { display: grid; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: .7rem; color: var(--primary-2); background: rgba(135,80,247,.12); font-size: .9rem; }
    .student-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.5rem; margin: 0; }
    .student-fields dt { font-size: .75rem; color: var(--muted); margin-bottom: .5rem; }
    .student-fields dd { margin: 0; font-size: .9rem; line-height: 1.6; overflow-wrap: anywhere; white-space: pre-line; }
    .student-fields .student-wide { grid-column: 1 / -1; padding-top: 1.25rem; border-top: 1px solid var(--line); }
    .student-course { padding: 1rem 1.1rem; border-radius: .8rem; background: rgba(135,80,247,.09); border: 1px solid var(--line); margin-bottom: 1.5rem; }
    .student-course span { display: block; color: var(--muted); font-size: .75rem; margin-bottom: .5rem; }
    .student-course strong { font-size: 1rem; line-height: 1.6; overflow-wrap: anywhere; }
    .student-delete { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; padding: 1.25rem 1.5rem; }
    .student-delete p { color: var(--muted); font-size: .8rem; margin: 0; line-height: 1.6; }
    .student-delete strong { display: block; font-size: .85rem; margin-bottom: .3rem; }
    .student-delete form { margin: 0; }
    @media (max-width: 1100px) { .student-columns { grid-template-columns: 1fr; } }
    @media (max-width: 560px) {
        .student-hero { align-items: stretch; flex-direction: column; padding: 1.25rem; }
        .student-identity { align-items: flex-start; gap: .85rem; }
        .student-avatar { width: 3.5rem; height: 3.5rem; border-radius: 1rem; font-size: 1.25rem; }
        .student-section { padding: 1.25rem; }
        .student-fields { grid-template-columns: 1fr; gap: 1.25rem; }
    }
</style>
@endpush

@section('content')
<div class="student-profile">
    <a class="student-back" href="{{ route('admin.students.index') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> All students</a>

    <section class="admin-card student-hero" aria-labelledby="student-name">
        <div class="student-identity">
            <div class="student-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($student->student_name, 0, 1)) }}</div>
            <div>
                <p class="student-eyebrow">Student profile · #{{ str_pad($student->id, 4, '0', STR_PAD_LEFT) }}</p>
                <h2 class="student-name" id="student-name">{{ $student->student_name }}</h2>
                <div style="margin-top:.65rem">@include('admin.students.status', ['student' => $student])</div>
                <div class="student-meta">
                    <span><i class="fa-solid fa-id-card" aria-hidden="true"></i> {{ $student->id_card_number }}</span>
                    <span><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Admitted {{ $student->date_of_admission->format('M d, Y') }}</span>
                </div>
            </div>
        </div>
        <a class="button" href="{{ route('admin.students.edit', $student) }}"><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit Student</a>
    </section>

    <div class="student-columns">
        <div>
            <section class="admin-card student-section" aria-labelledby="personal-heading">
                <h2 class="student-section-title" id="personal-heading"><i class="fa-regular fa-user" aria-hidden="true"></i> Personal Information</h2>
                <dl class="student-fields">
                    <div><dt>Full name</dt><dd>{{ $student->student_name }}</dd></div>
                    <div><dt>Contact number</dt><dd>{{ $student->contact_number }}</dd></div>
                    <div><dt>ID card number</dt><dd>{{ $student->id_card_number }}</dd></div>
                    <div><dt>Date of birth</dt><dd>{{ $student->date_of_birth->format('M d, Y') }}</dd></div>
                    <div><dt>Email</dt><dd>@if ($student->email)<a href="mailto:{{ $student->email }}">{{ $student->email }}</a>@else—@endif</dd></div>
                    <div><dt>Education / degree</dt><dd>{{ $student->degree }}</dd></div>
                    <div class="student-wide"><dt>Home address</dt><dd>{{ $student->address }}</dd></div>
                </dl>
            </section>
            <section class="admin-card student-section" aria-labelledby="guardian-heading">
                <h2 class="student-section-title" id="guardian-heading"><i class="fa-solid fa-users" aria-hidden="true"></i> Parent Information</h2>
                <dl class="student-fields">
                    <div><dt>Father's name</dt><dd>{{ $student->father_name }}</dd></div>
                    <div><dt>Father's contact number</dt><dd>{{ $student->father_contact_number }}</dd></div>
                </dl>
            </section>
        </div>
        <section class="admin-card student-section" aria-labelledby="enrollment-heading">
            <h2 class="student-section-title" id="enrollment-heading"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Course Enrollment</h2>
            <div class="student-course"><span>Enrolled course</span><strong>{{ $student->course->name }}</strong></div>
            <dl class="student-fields">
                <div><dt>Monthly fee</dt><dd>{{ number_format((float) $student->monthly_fee, 0) }}</dd></div>
                <div><dt>Course duration</dt><dd>{{ $student->course_duration }}</dd></div>
                <div><dt>Admission date</dt><dd>{{ $student->date_of_admission->format('M d, Y') }}</dd></div>
                <div class="student-wide"><dt>Assigned instructor</dt><dd>{{ $student->instructor->name }}</dd></div>
            </dl>
        </section>
    </div>

    <div class="admin-card student-delete">
        <div><strong>Delete student</strong><p>Students with fee records cannot be deleted.</p></div>
        <form action="{{ route('admin.students.destroy', $student) }}" method="POST" data-confirm-delete data-confirm-title="Delete this student?" data-confirm-text="This permanently removes the student's profile and enrollment details.">
            @csrf @method('DELETE')
            <button type="submit" class="button button--danger button--sm"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Delete Student</button>
        </form>
    </div>
</div>
@endsection
