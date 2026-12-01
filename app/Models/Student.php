<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    public const STATUSES = [
        'active' => 'Active',
        'graduated' => 'Pass Out',
        'on_hold' => 'On Hold',
        'withdrawn' => 'Withdrawn',
    ];

    protected $attributes = ['status' => 'active', 'monthly_fee' => 0];

    protected $fillable = [
        'student_name', 'email', 'contact_number', 'id_card_number', 'father_name',
        'father_contact_number', 'address', 'date_of_birth', 'degree',
        'date_of_admission', 'course_duration', 'course_id', 'instructor_id', 'status', 'monthly_fee',
    ];

    protected $casts = ['date_of_birth' => 'date', 'date_of_admission' => 'date', 'monthly_fee' => 'decimal:0'];

    public function setDegreeAttribute(string $value): void
    {
        $this->attributes['degree'] = mb_strtoupper($value, 'UTF-8');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function feeRecords(): HasMany
    {
        return $this->hasMany(FeeRecord::class);
    }
}
