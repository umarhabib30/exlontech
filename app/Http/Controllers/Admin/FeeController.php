<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeRecord;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FeeController extends Controller
{
    public function create(): View
    {
        return $this->form(new FeeRecord, 'Add Fee Record');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->data($request);
        $record = DB::transaction(function () use ($data) {
            $student = Student::findOrFail($data['student_id']);
            $record = FeeRecord::createForStudent($student, $data['total_fee']);
            $student->update(['monthly_fee' => $data['total_fee']]);
            $record->monthlyPayments()->create([
                'billing_month' => $record->student->date_of_admission->startOfMonth()->toDateString(),
                'amount_due' => $data['total_fee'],
                'amount_paid' => 0,
            ]);

            return $record;
        });

        return redirect()->route('admin.fees.show', $record)->with('success', 'Fee record created.');
    }

    public function show(FeeRecord $fee): View
    {
        return view('admin.fees.show', [
            'fee' => $fee->load(['student.course', 'monthlyPayments' => fn ($query) => $query->orderBy('billing_month')]),
        ]);
    }

    public function edit(FeeRecord $fee): View
    {
        return $this->form($fee, 'Edit Fee Record');
    }

    public function update(Request $request, FeeRecord $fee): RedirectResponse
    {
        $data = $this->data($request, $fee);
        DB::transaction(function () use ($fee, $data) {
            $fee->student->update(['monthly_fee' => $data['total_fee']]);
            $fee->student->feeRecords()->update(['total_fee' => $data['total_fee']]);
        });

        return redirect()->route('admin.fees.show', $fee)->with('success', 'Fee record updated.');
    }

    public function destroy(FeeRecord $fee): RedirectResponse
    {
        $fee->delete();

        return redirect()->route('admin.fees.index')->with('success', 'Fee record deleted.');
    }

    private function form(FeeRecord $fee, string $title): View
    {
        return view('admin.fees.form', ['fee' => $fee, 'title' => $title, 'students' => Student::with('course')->orderBy('student_name')->get()]);
    }

    private function data(Request $request, ?FeeRecord $fee = null): array
    {
        $data = $request->validate([
            'student_id' => $fee ? ['prohibited'] : ['required', 'exists:students,id', 'unique:fee_records,student_id'],
            'total_fee' => ['required', 'integer', 'min:0'],
        ]);

        return $data;
    }
}
