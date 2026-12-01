@extends('admin.layouts.app')
@section('title', 'Students | Admin')
@section('page_title', 'Students')
@section('page_subtitle', 'Manage student profiles and course enrollment.')
@push('styles')
<style>
    .student-list-card .exlon-dt { min-width:0; }
    .student-list-card .exlon-dt__controls { justify-content:space-between; }
    .student-list-card .exlon-dt__controls label { display:flex; align-items:center; gap:.5rem; }
    .student-list-card .exlon-dt__footer { justify-content:space-between; }
    .student-list-card .exlon-dt__pagination { margin-left:auto; justify-content:flex-end; }

    .student-sheet-scroll { overflow:auto; scrollbar-width:thin; scrollbar-color:var(--primary) var(--panel); }
    .student-sheet-scroll::-webkit-scrollbar { width:6px; height:6px; }
    .student-sheet-scroll::-webkit-scrollbar-track { background:var(--panel); border-radius:999px; }
    .student-sheet-scroll::-webkit-scrollbar-thumb { background:var(--primary); border-radius:999px; }
    .student-sheet { border-collapse:separate; border-spacing:0; width:max-content; min-width:100%; }
    .student-sheet th, .student-sheet td { padding:.55rem .7rem; border-right:1px solid var(--line); border-bottom:1px solid var(--line); vertical-align:middle; white-space:nowrap; font-size:.8rem; }
    .student-sheet thead th { background:#291a3e; color:var(--text); font-size:.75rem; text-transform:none; letter-spacing:normal; }
    .student-sheet tbody tr { --student-row-bg:#140c1c; }
    .student-sheet tbody tr:nth-child(even) { --student-row-bg:#20132d; }
    .student-sheet tbody tr:hover { --student-row-bg:#2a1940; }
    .student-sheet tbody td { background:var(--student-row-bg); }
    .student-sheet .student-id { position:sticky; left:0; width:55px; min-width:55px; max-width:55px; text-align:center; z-index:2; font-weight:600; }
    .student-sheet .student-name { position:sticky; left:55px; min-width:190px; z-index:2; box-shadow:3px 0 6px #0002; }
    .student-sheet .student-email { color:var(--primary-2); text-decoration:underline; text-underline-offset:3px; }
    .student-sheet .student-address { min-width:250px; max-width:360px; overflow:hidden; text-overflow:ellipsis; }
    .student-sheet .stack-actions { flex-wrap:nowrap; gap:.4rem; }
    .student-sheet .stack-actions form { margin:0; }
    .student-sheet .button--sm { min-height:1.8rem; padding:.3rem .6rem; font-size:.7rem; }
</style>
@endpush
@section('content')
<div class="page-actions"><span class="badge">{{ $students->count() }} students</span><a class="button" href="{{ route('admin.students.create') }}">Add Student</a></div>
<div class="admin-card student-list-card"><div class="admin-card__body"><div class="student-sheet-scroll" tabindex="0" role="region" aria-label="Student records. Scroll horizontally to see all columns.">
<table class="student-sheet {{ $students->isNotEmpty() ? 'admin-data-table' : '' }}" data-page-length="25">
    <thead><tr><th class="student-id" scope="col">ID</th><th class="student-name" scope="col">Name</th><th scope="col">Phone</th><th scope="col">ID Card</th><th scope="col">DOB</th><th scope="col">Email</th><th scope="col">Address</th><th scope="col">Father Name</th><th scope="col">Father Contact</th><th scope="col">Degree</th><th scope="col">Admission Date</th><th scope="col">Course</th><th scope="col">Instructor</th><th scope="col">Status</th><th scope="col" class="no-sort">Actions</th></tr></thead>
    <tbody>
    @forelse ($students as $student)
        <tr>
            <td class="student-id">{{ $student->id }}</td>
            <td class="student-name"><a href="{{ route('admin.students.show', $student) }}">{{ $student->student_name }}</a></td>
            <td>{{ $student->contact_number }}</td>
            <td>{{ $student->id_card_number }}</td>
            <td>{{ $student->date_of_birth->format('d-M-Y') }}</td>
            <td>@if ($student->email)<a class="student-email" href="mailto:{{ $student->email }}">{{ $student->email }}</a>@else—@endif</td>
            <td class="student-address" title="{{ $student->address }}">{{ $student->address }}</td>
            <td>{{ $student->father_name }}</td>
            <td>{{ $student->father_contact_number }}</td>
            <td>{{ $student->degree }}</td>
            <td>{{ $student->date_of_admission->format('d-M-Y') }}</td>
            <td>{{ $student->course->name }}</td>
            <td>{{ $student->instructor->name }}</td>
            <td>@include('admin.students.status', ['student' => $student])</td>
            <td><div class="stack-actions"><a class="button button--ghost button--sm" href="{{ route('admin.students.show', $student) }}">View</a><a class="button button--ghost button--sm" href="{{ route('admin.students.edit', $student) }}">Edit</a><form action="{{ route('admin.students.destroy', $student) }}" method="POST" data-confirm-delete>@csrf @method('DELETE')<button type="submit" class="button button--danger button--sm">Delete</button></form></div></td>
        </tr>
    @empty<tr><td colspan="15">No students yet. Add a student to get started.</td></tr>@endforelse
    </tbody>
</table>
</div></div></div>
@endsection
