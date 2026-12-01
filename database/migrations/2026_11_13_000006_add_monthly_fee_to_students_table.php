<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->decimal('monthly_fee', 12, 2)->default(0);
        });
        DB::table('students')->orderBy('id')->chunkById(100, function ($students) {
            foreach ($students as $student) {
                $fee = DB::table('fee_records')->where('student_id', $student->id)->latest('id')->value('total_fee');
                $fee ??= DB::table('courses')->where('id', $student->course_id)->value('fee_amount');
                DB::table('students')->where('id', $student->id)->update(['monthly_fee' => $fee ?? 0]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', fn (Blueprint $table) => $table->dropColumn('monthly_fee'));
    }
};
