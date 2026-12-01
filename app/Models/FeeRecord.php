<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeRecord extends Model
{
    protected $fillable = ['student_id', 'total_fee'];

    protected $casts = ['total_fee' => 'decimal:0'];

    public static function createForStudent(Student $student, string|float $monthlyFee): self
    {
        $fee = new self(['student_id' => $student->id, 'total_fee' => $monthlyFee]);
        // Retain admission snapshots in the legacy ledger columns.
        $fee->forceFill($student->only([
            'student_name', 'contact_number', 'id_card_number', 'father_name',
            'father_contact_number', 'address', 'date_of_birth', 'degree',
            'date_of_admission', 'course_duration', 'course_id', 'instructor_id',
        ]))->save();

        return $fee;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function monthlyPayments(): HasMany
    {
        return $this->hasMany(FeeMonthlyPayment::class);
    }
}
