<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\FeeRecord;
use App\Models\Instructor;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentFeeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        return $app;
    }

    private function studentData(): array
    {
        return [
            'monthly_fee' => 5000, 'status' => 'active', 'student_name' => 'Test Student', 'contact_number' => '03001234567',
            'id_card_number' => '12345-1234567-1', 'father_name' => 'Test Parent',
            'father_contact_number' => '03001234568', 'address' => 'Test Address',
            'date_of_birth' => '2000-01-01', 'degree' => 'Intermediate',
            'date_of_admission' => '2026-11-13',
            'course_id' => Course::create(['name' => 'Web', 'duration' => '3 months', 'fee_amount' => 5000])->id,
            'instructor_id' => Instructor::create(['name' => 'Test Instructor'])->id,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_student_crud_does_not_create_fees(): void
    {
        $data = $this->studentData();
        $data['email'] = 'student@example.com';
        $this->post(route('admin.students.store'), $data)->assertSessionHasNoErrors();
        $student = Student::firstOrFail();
        $this->assertDatabaseCount('fee_records', 0);
        $this->assertDatabaseCount('fee_monthly_payments', 0);
        $this->assertSame('3 months', $student->course_duration);
        $this->assertSame('student@example.com', $student->email);
        $this->get(route('admin.students.index'))->assertOk()->assertSee('student@example.com')->assertSee('Father Contact')->assertSee('DOB');
        $this->get(route('admin.students.index'))->assertOk()->assertSee('Test Student');
        $this->get(route('admin.students.create'))->assertOk()->assertDontSee('name="total_fee"', false);
        $this->get(route('admin.students.show', $student))->assertOk()->assertSee('Test Parent');
        $this->get(route('admin.students.edit', $student))->assertOk();
        $this->put(route('admin.students.update', $student), array_replace($data, ['student_name' => 'Updated Student']))->assertSessionHasNoErrors();
        $this->assertSame('Updated Student', $student->fresh()->student_name);
        $this->delete(route('admin.students.destroy', $student))->assertRedirect(route('admin.students.index'));
        $this->assertDatabaseCount('students', 0);
    }

    public function test_fee_flow_uses_existing_student_without_editing_profile(): void
    {
        $student = Student::create($this->studentData() + ['course_duration' => '3 months']);
        $this->get(route('admin.fees.create'))->assertOk()->assertDontSee('name="father_name"', false);
        $this->post(route('admin.fees.store'), ['student_id' => $student->id, 'total_fee' => 5000, 'student_name' => 'Unwanted change'])->assertSessionHasNoErrors();
        $fee = FeeRecord::firstOrFail();
        $this->assertSame('Test Student', $student->fresh()->student_name);
        $this->assertSame($student->id, $fee->student_id);
        $this->assertSame('2026-11', $fee->monthlyPayments->first()->billing_month->format('Y-m'));
        foreach (['index', 'show', 'edit'] as $action) {
            $this->get(route('admin.fees.'.$action, $action === 'index' ? [] : [$fee]))->assertOk();
        }
        $this->put(route('admin.fees.update', $fee), ['total_fee' => 6000])->assertSessionHasNoErrors();
        $this->assertEquals(6000, $fee->fresh()->total_fee);
        $this->assertEquals(5000, $fee->monthlyPayments()->first()->amount_due);
        $this->delete(route('admin.students.destroy', $student))->assertStatus(302);
        $this->assertDatabaseHas('students', ['id' => $student->id]);
        $this->delete(route('admin.fees.destroy', $fee))->assertRedirect();
        $this->assertDatabaseCount('fee_monthly_payments', 0);
        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }

    public function test_fee_requires_existing_student_and_student_requires_valid_profile(): void
    {
        $this->post(route('admin.fees.store'), ['student_id' => 999, 'total_fee' => 500])->assertSessionHasErrors('student_id');
        $this->post(route('admin.students.store'), [])->assertSessionHasErrors(['student_name', 'course_id', 'instructor_id']);
        $this->assertDatabaseCount('fee_records', 0);
        $this->assertDatabaseCount('students', 0);
    }

    public function test_student_status_can_be_updated_and_invalid_status_is_rejected(): void
    {
        $data = $this->studentData();
        $this->post(route('admin.students.store'), $data)->assertSessionHasNoErrors();
        $student = Student::firstOrFail();
        $this->assertSame('active', $student->status);
        foreach (Student::STATUSES as $status => $label) {
            $this->put(route('admin.students.update', $student), array_replace($data, ['status' => $status]))->assertSessionHasNoErrors();
            $this->assertSame($status, $student->fresh()->status);
            $this->get(route('admin.students.show', $student))->assertOk()->assertSee($label);
            $this->get(route('admin.students.index'))->assertOk()->assertSee($label);
        }
        $this->put(route('admin.students.update', $student), array_replace($data, ['status' => 'invalid']))->assertSessionHasErrors('status');
        $this->assertSame('withdrawn', $student->fresh()->status);
    }

    public function test_fee_sheet_preserves_missing_months_and_filters_by_course_and_status(): void
    {
        $student = Student::create($this->studentData() + ['course_duration' => '3 months']);
        $this->post(route('admin.fees.store'), ['student_id' => $student->id, 'total_fee' => 5000]);
        $fee = FeeRecord::firstOrFail();
        $fee->monthlyPayments()->create(['billing_month' => '2027-01-01', 'amount_due' => 5000, 'amount_paid' => 4500, 'paid_at' => '2027-01-15']);
        $response = $this->get(route('admin.fees.index'));
        $response->assertOk()->assertSee('1st month')->assertSee('12th month')->assertSee('15-Jan-27');
        $response->assertViewHas('rows', function ($rows) {
            $this->assertSame('2026-11', $rows[0]['base']->format('Y-m'));
            $this->assertFalse($rows[0]['payments']->has('2026-12'));
            $this->assertEquals(5500, $rows[0]['balance']);

            return true;
        });
        $this->get(route('admin.fees.index', ['q' => 'not a student']))->assertViewHas('rows', fn ($rows) => $rows->isEmpty());
        $this->get(route('admin.fees.index', ['course_id' => $student->course_id, 'status' => 'active']))->assertViewHas('rows', fn ($rows) => $rows->count() === 1);
        $this->get(route('admin.fees.index', ['status' => 'graduated']))->assertViewHas('rows', fn ($rows) => $rows->isEmpty());
        $this->get(route('admin.fees.index', ['start' => 13]))->assertOk()->assertSee('13th month');
    }

    public function test_sheet_updates_the_same_month_and_validates_payments(): void
    {
        $student = Student::create($this->studentData() + ['course_duration' => '3 months']);
        $this->post(route('admin.fees.store'), ['student_id' => $student->id, 'total_fee' => 5000]);
        $fee = FeeRecord::firstOrFail();
        $data = ['fee_record_id' => $fee->id, 'billing_month' => '2026-11', 'amount_due' => 5000, 'amount_paid' => 3500, 'paid_at' => '2026-11-15', 'status' => 'active'];
        $this->post(route('admin.fees.sheet.save'), $data)->assertSessionHasNoErrors()->assertRedirect(route('admin.fees.index', ['status' => 'active']));
        $this->post(route('admin.fees.sheet.save'), array_replace($data, ['amount_paid' => 5000]))->assertSessionHasNoErrors();
        $this->assertSame(1, $fee->monthlyPayments()->count());
        $this->assertEquals(5000, $fee->monthlyPayments()->first()->amount_paid);
        $this->post(route('admin.fees.sheet.save'), array_replace($data, ['amount_paid' => 6000]))->assertSessionHasNoErrors();
        $this->post(route('admin.fees.sheet.save'), array_replace($data, ['paid_at' => '']))->assertSessionHasErrors('paid_at');
        $this->post(route('admin.fees.sheet.save'), array_replace($data, ['billing_month' => 'invalid']))->assertSessionHasErrors('billing_month');
        $this->assertEquals(6000, $fee->monthlyPayments()->first()->amount_paid);
        $this->post(route('admin.fees.store'), ['student_id' => $student->id, 'total_fee' => 5000])->assertSessionHasErrors('student_id');
    }

    public function test_sheet_includes_students_without_ledgers_and_exports_safe_csv(): void
    {
        $student = Student::create(array_replace($this->studentData(), ['student_name' => '=1+1']) + ['course_duration' => '3 months']);
        $this->get(route('admin.fees.index'))->assertOk()->assertSee('Set Up Fee');
        $csv = $this->get(route('admin.fees.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString('Month 1 paid date', $csv);
        $this->assertStringContainsString($student->id_card_number, $csv);
        $filtered = $this->get(route('admin.fees.export', ['status' => 'withdrawn']))->streamedContent();
        $this->assertStringNotContainsString($student->id_card_number, $filtered);
        $this->assertDatabaseCount('fee_records', 0);
    }

    public function test_fee_sheet_requires_admin_access(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]));
        $this->get(route('admin.fees.index'))->assertForbidden();
        $this->get(route('admin.fees.export'))->assertForbidden();
        $this->post(route('admin.fees.sheet.save'), [])->assertForbidden();
    }

    public function test_student_monthly_fee_updates_future_defaults_without_rewriting_history(): void
    {
        $data = $this->studentData();
        $this->post(route('admin.students.store'), $data)->assertSessionHasNoErrors();
        $student = Student::firstOrFail();
        $this->assertEquals(5000, $student->monthly_fee);
        $this->post(route('admin.fees.store'), ['student_id' => $student->id, 'total_fee' => 5000]);
        $fee = FeeRecord::firstOrFail();
        $this->put(route('admin.students.update', $student), array_replace($data, ['monthly_fee' => 4250]))->assertSessionHasNoErrors();
        $this->assertEquals(4250, $student->fresh()->monthly_fee);
        $this->assertEquals(4250, $fee->fresh()->total_fee);
        $this->assertEquals(5000, $fee->monthlyPayments()->first()->amount_due);
        $this->get(route('admin.fees.index'))->assertOk()->assertSee('data-due="4250"', false)->assertDontSee('data-due="5000"', false);
        $this->put(route('admin.students.update', $student), array_replace($data, ['monthly_fee' => -1]))->assertSessionHasErrors('monthly_fee');
        $this->assertEquals(4250, $student->fresh()->monthly_fee);
    }

    public function test_monthly_payment_changes_are_visible_in_table_and_popup(): void
    {
        $student = Student::create($this->studentData() + ['course_duration' => '3 months']);
        $this->post(route('admin.fees.sheet.save'), [
            'student_id' => $student->id, 'billing_month' => '2026-11',
            'amount_due' => 4700, 'amount_paid' => 4200, 'paid_at' => '2026-11-13',
        ])->assertSessionHasNoErrors();
        $fee = $student->feeRecords()->firstOrFail();
        $this->assertSame(1, $fee->monthlyPayments()->count());
        $this->get(route('admin.fees.index'))->assertOk()->assertSee('4,200')->assertSee('13-Nov-26')->assertSee('data-due="5000"', false);
        $this->post(route('admin.fees.sheet.save'), [
            'fee_record_id' => $fee->id, 'student_id' => $student->id, 'billing_month' => '2026-11',
            'amount_due' => 4500, 'amount_paid' => 4400, 'paid_at' => '2026-11-14',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, $fee->monthlyPayments()->count());
        $this->assertEquals(5000, $student->fresh()->monthly_fee);
        $this->get(route('admin.fees.index'))->assertOk()->assertSee('4,400')->assertSee('14-Nov-26')->assertSee('data-paid="4400"', false);
    }

    public function test_sheet_totals_use_creation_month_and_all_student_fees(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 15)->startOfDay());
        $student = Student::create($this->studentData() + ['course_duration' => '3 months']);
        $this->post(route('admin.fees.store'), ['student_id' => $student->id, 'total_fee' => 5000]);
        $fee = FeeRecord::firstOrFail();
        $fee->monthlyPayments()->create(['billing_month' => '2026-08-01', 'amount_due' => 5000, 'amount_paid' => 3200, 'paid_at' => '2026-08-15']);
        $old = $fee->monthlyPayments()->create(['billing_month' => '2026-09-01', 'amount_due' => 5000, 'amount_paid' => 2000]);
        $old->forceFill(['created_at' => '2026-10-31 12:00:00'])->save();
        $this->get(route('admin.fees.index', ['q' => 'no match']))->assertOk()
            ->assertViewHas('addedThisMonth', fn ($total) => (float) $total === 3200.0)
            ->assertViewHas('allStudentsFee', fn ($total) => (float) $total === 5000.0)
            ->assertSee('3,200')->assertSee('5,000');
        $this->travelBack();
    }

    public function test_new_student_is_active_without_status_input(): void
    {
        $data = $this->studentData();
        $this->get(route('admin.students.create'))->assertOk()->assertDontSee('name="status"', false);
        unset($data['status']);
        $this->post(route('admin.students.store'), $data)->assertSessionHasNoErrors();
        $student = Student::firstOrFail();
        $this->assertSame('active', $student->status);
        $this->get(route('admin.students.edit', $student))->assertOk()->assertSee('name="status"', false);
    }

    public function test_fee_fields_only_accept_whole_numbers(): void
    {
        $data = $this->studentData();
        $this->post(route('admin.students.store'), array_replace($data, ['monthly_fee' => '5000.50']))->assertSessionHasErrors('monthly_fee');
        $this->post(route('admin.courses.store'), ['name' => 'Course', 'duration' => '3 months', 'fee_amount' => '5000.50'])->assertSessionHasErrors('fee_amount');
        $student = Student::create($data + ['course_duration' => '3 months']);
        $this->post(route('admin.fees.store'), ['student_id' => $student->id, 'total_fee' => '5000.50'])->assertSessionHasErrors('total_fee');
        $this->post(route('admin.fees.sheet.save'), ['student_id' => $student->id, 'billing_month' => '2026-11', 'amount_due' => 5000, 'amount_paid' => '4000.50', 'paid_at' => '2026-11-15'])->assertSessionHasErrors('amount_paid');
    }

    public function test_catalog_pages_and_navigation_use_students(): void
    {
        $student = Student::create($this->studentData() + ['course_duration' => '3 months']);
        $this->get(route('admin.courses.index'))->assertOk()->assertSeeInOrder(['Courses', 'Instructors', 'Students', 'Fees']);
        $this->get(route('admin.instructors.index'))->assertOk();
        $this->delete(route('admin.courses.destroy', $student->course))->assertStatus(302);
        $this->delete(route('admin.instructors.destroy', $student->instructor))->assertStatus(302);
        $this->assertDatabaseHas('courses', ['id' => $student->course_id]);
        $this->assertDatabaseHas('instructors', ['id' => $student->instructor_id]);
    }
}
