<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegacyStudentMigrationTest extends TestCase
{
    public function test_existing_admissions_and_payments_survive_student_separation(): void
    {
        // Use a dedicated in-memory connection, regardless of the developer's database.
        config(['database.connections.student_migration_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        $original = DB::getDefaultConnection();
        DB::setDefaultConnection('student_migration_test');
        try {
            $files = glob(database_path('migrations/*.php'));
            $last = database_path('migrations/2026_11_13_000004_separate_students_from_fee_records.php');
            foreach ($files as $file) {
                if ($file >= $last) {
                    break;
                }
                (require $file)->up();
            }
            $course = DB::table('courses')->insertGetId(['name' => 'Legacy Course', 'duration' => '3 months', 'fee_amount' => 1000]);
            $instructor = DB::table('instructors')->insertGetId(['name' => 'Legacy Instructor']);
            $fee = DB::table('fee_records')->insertGetId([
                'student_name' => 'Existing Student', 'contact_number' => '03001234567',
                'id_card_number' => '12345', 'father_name' => 'Parent', 'father_contact_number' => '03001234568',
                'address' => 'Address', 'date_of_birth' => '2000-01-01', 'degree' => 'Intermediate',
                'date_of_admission' => '2026-11-13', 'course_duration' => '3 months',
                'course_id' => $course, 'instructor_id' => $instructor, 'total_fee' => 1000,
            ]);
            DB::table('fee_monthly_payments')->insert(['fee_record_id' => $fee, 'billing_month' => '2026-11-01', 'amount_due' => 1000, 'amount_paid' => 500]);
            (require $last)->up();
            $student = DB::table('students')->first();
            $this->assertSame('Existing Student', $student->student_name);
            $this->assertEquals($student->id, DB::table('fee_records')->find($fee)->student_id);
            $this->assertEquals(500, DB::table('fee_monthly_payments')->first()->amount_paid);
            $this->assertEquals($fee, DB::table('fee_monthly_payments')->first()->fee_record_id);
            (require database_path('migrations/2026_11_13_000005_add_status_to_students_table.php'))->up();
            DB::table('courses')->where('id', $course)->update(['fee_amount' => 2500]);
            $newStudent = (array) $student;
            unset($newStudent['id']);
            $newId = DB::table('students')->insertGetId($newStudent);
            (require database_path('migrations/2026_11_13_000006_add_monthly_fee_to_students_table.php'))->up();
            $this->assertEquals(1000, DB::table('students')->find($student->id)->monthly_fee);
            $this->assertEquals(2500, DB::table('students')->find($newId)->monthly_fee);

        } finally {
            DB::setDefaultConnection($original);
            DB::purge('student_migration_test');
        }
    }
}
