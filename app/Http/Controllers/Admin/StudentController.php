<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(): View
    {
        return view('admin.students.index', ['students' => Student::with(['course', 'instructor'])->latest()->get()]);
    }

    public function create(): View
    {
        return $this->form(new Student, 'Add Student');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->data($request);
        $student = Student::create($data);

        return redirect()->route('admin.students.index')->with('success', 'Student created.');
    }

    public function show(Student $student): View
    {
        return view('admin.students.show', ['student' => $student->load(['course', 'instructor'])]);
    }

    public function edit(Student $student): View
    {
        return $this->form($student, 'Edit Student');
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $this->data($request);
        DB::transaction(function () use ($student, $data) {
            $student->update($data);
            $student->feeRecords()->update(['total_fee' => $student->monthly_fee]);
        });

        return redirect()->route('admin.students.index')->with('success', 'Student updated.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        if ($student->feeRecords()->exists()) {
            return back()->with('error', 'Delete this student’s fee records before deleting the student.');
        } $student->delete();

        return redirect()->route('admin.students.index')->with('success', 'Student deleted.');
    }

    private function form(Student $student, string $title): View
    {
        return view('admin.students.form', ['student' => $student, 'title' => $title, 'courses' => Course::orderBy('name')->get(), 'instructors' => Instructor::orderBy('name')->get()]);
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'email' => ['nullable', 'email', 'max:255'],
            'monthly_fee' => ['required', 'integer', 'min:0', 'max:9999999999'],
            'status' => $request->isMethod('post') ? ['exclude'] : ['required', Rule::in(array_keys(Student::STATUSES))],
            'student_name' => ['required', 'string', 'max:255'], 'contact_number' => ['required', 'string', 'max:40'],
            'id_card_number' => ['required', 'string', 'regex:/^[0-9]{5}-[0-9]{7}-[0-9]$/'], 'father_name' => ['required', 'string', 'max:255'],
            'father_contact_number' => ['required', 'string', 'max:40'], 'address' => ['required', 'string'],
            'date_of_birth' => ['required', 'date', 'before:today'], 'degree' => ['required', 'string', 'max:255'],
            'date_of_admission' => ['required', 'date'], 'course_id' => ['required', 'exists:courses,id'],
            'instructor_id' => ['required', 'exists:instructors,id'],
        ]) + ['course_duration' => Course::findOrFail($request->input('course_id'))->duration];
    }
}
