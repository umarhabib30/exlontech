<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_name');
            $table->string('contact_number', 40);
            $table->string('id_card_number', 40);
            $table->string('father_name');
            $table->string('father_contact_number', 40);
            $table->text('address');
            $table->date('date_of_birth');
            $table->string('degree');
            $table->date('date_of_admission');
            $table->string('course_duration');
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('instructor_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });
        Schema::table('fee_records', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->constrained()->restrictOnDelete();
        });

        // Keep legacy admission columns as historical snapshots for existing ledgers.
        // One student per legacy record avoids accidentally merging different people.
        DB::table('fee_records')->orderBy('id')->chunkById(100, function ($records) {
            foreach ($records as $record) {
                $student = (array) $record;
                unset($student['id'], $student['student_id'], $student['total_fee'], $student['amount_paid']);
                $id = DB::table('students')->insertGetId($student);
                DB::table('fee_records')->where('id', $record->id)->update(['student_id' => $id]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('fee_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_id');
        });
        Schema::dropIfExists('students');
    }
};
