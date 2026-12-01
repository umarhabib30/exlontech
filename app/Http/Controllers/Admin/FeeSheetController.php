<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\FeeRecord;
use App\Models\FeeMonthlyPayment;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeeSheetController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->sheet($request);
        $data['courses'] = Course::orderBy('name')->get();
        $monthStart = now()->startOfMonth();
        $data['addedThisMonth'] = FeeMonthlyPayment::where('created_at', '>=', $monthStart)
            ->where('created_at', '<', $monthStart->copy()->addMonth())
            ->sum('amount_paid');
        $data['allStudentsFee'] = Student::sum('monthly_fee');

        return view('admin.fees.index', $data);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fee_record_id' => ['nullable', 'required_without:student_id', 'exists:fee_records,id'],
            'student_id' => ['nullable', 'required_without:fee_record_id', 'exists:students,id'],
            'billing_month' => ['required', 'date_format:Y-m'],
            'amount_due' => ['required', 'integer', 'min:0', 'max:9999999999'],
            'amount_paid' => ['required', 'integer', 'min:0', 'max:9999999999'],
            'paid_at' => ['nullable', Rule::requiredIf(fn () => (float) $request->input('amount_paid') > 0), 'date'],
            'q' => ['nullable', 'string', 'max:100'],
            'course_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(Student::STATUSES))],
            'start' => ['nullable', 'integer', 'min:1', 'max:589'],
        ]);
        $month = Carbon::createFromFormat('!Y-m', $data['billing_month'])->toDateString();
        DB::transaction(function () use ($data, $month) {
            // Serialize writes for this ledger, including creation of a new month.
            if (! empty($data['fee_record_id'])) {
                $fee = FeeRecord::lockForUpdate()->findOrFail($data['fee_record_id']);
                abort_if(! empty($data['student_id']) && (int) $data['student_id'] !== $fee->student_id, 422);
            } else {
                $student = Student::lockForUpdate()->findOrFail($data['student_id']);
                $fee = $student->feeRecords()->latest('id')->first()
                    ?? FeeRecord::createForStudent($student, $student->monthly_fee);
            }
            $payment = $fee->monthlyPayments()->whereDate('billing_month', $month)->first()
                ?? $fee->monthlyPayments()->make(['billing_month' => $month]);
            $payment->fill([
                'amount_due' => $data['amount_due'],
                'amount_paid' => $data['amount_paid'],
                'paid_at' => $data['paid_at'] ?? null,
            ])->save();
        });

        return redirect()->route('admin.fees.index', $request->only(['q', 'course_id', 'status', 'start']))
            ->with('success', 'Monthly fee saved.');
    }

    public function export(Request $request): StreamedResponse
    {
        $data = $this->sheet($request);

        return response()->streamDownload(function () use ($data) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            $header = ['Name', 'Course', 'ID Card'];
            foreach ($data['months'] as $number) {
                array_push($header, "Month {$number} billing period", "Month {$number} paid date", "Month {$number} paid amount");
            }
            array_push($header, 'Total Due', 'Total Paid', 'Balance');
            fputcsv($stream, $header);
            foreach ($data['rows'] as $row) {
                $student = $row['student'];
                $values = [$student->student_name, $student->course->name, $student->id_card_number];
                foreach ($data['months'] as $number) {
                    $month = $row['payments']->get($row['base']->copy()->addMonths($number - 1)->format('Y-m'));
                    array_push($values, $month?->billing_month->format('Y-m') ?? '', $month?->paid_at?->format('Y-m-d') ?? '', $month?->amount_paid ?? '');
                }
                array_push($values, $row['due'], $row['paid'], $row['balance']);
                // Prevent spreadsheet programs from treating names or other text as formulas.
                $values = array_map(fn ($value) => is_string($value) && preg_match('/^[=+@\-\t\r\n]/', $value) ? "'".$value : $value, $values);
                fputcsv($stream, $values);
            }
            fclose($stream);
        }, 'student-fees-months-'.$data['start'].'-'.($data['start'] + 11).'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function sheet(Request $request): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'status' => ['nullable', Rule::in(array_keys(Student::STATUSES))],
            'start' => ['nullable', 'integer', 'min:1', 'max:589'],
        ]);
        $students = Student::with(['course', 'feeRecords.monthlyPayments'])
            ->when($filters['q'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('student_name', 'like', '%'.$search.'%')
                        ->orWhere('id_card_number', 'like', '%'.$search.'%');
                    if (ctype_digit($search)) {
                        $query->orWhere('id', $search);
                    }
                });
            })
            ->when($filters['course_id'] ?? null, fn ($query, $course) => $query->where('course_id', $course))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('student_name')->get();
        $rows = collect();
        foreach ($students as $student) {
            // Normally one ledger per student; retain separate rows for any historic extra ledgers.
            foreach ($student->feeRecords->isEmpty() ? [null] : $student->feeRecords as $fee) {
                $payments = $fee?->monthlyPayments->keyBy(fn ($month) => $month->billing_month->format('Y-m')) ?? collect();
                $base = $student->date_of_admission->copy()->startOfMonth();
                $first = $fee?->monthlyPayments->min('billing_month');
                if ($first && $first->lt($base)) {
                    $base = $first->copy()->startOfMonth();
                }
                $due = (float) $payments->sum('amount_due');
                $paid = (float) $payments->sum('amount_paid');
                $rows->push(compact('student', 'fee', 'payments', 'base', 'due', 'paid') + ['balance' => max(0, $due - $paid)]);
            }
        }
        $start = (int) ($filters['start'] ?? 1);

        return ['rows' => $rows, 'filters' => $filters, 'start' => $start, 'months' => range($start, $start + 11),
            'totalPaid' => $rows->sum('paid'), 'totalBalance' => $rows->sum('balance')];
    }
}
