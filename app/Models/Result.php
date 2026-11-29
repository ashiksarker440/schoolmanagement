<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Result extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollment_id',
        'exam_subject_id',
        'written_marks',
        'mcq_marks',
        'practical_marks',
        'obtained_marks',
        'status',
    ];

    protected $casts = [
        'enrollment_id' => 'integer',
        'exam_subject_id' => 'integer',
        'written_marks' => 'decimal:2',
        'mcq_marks' => 'decimal:2',
        'practical_marks' => 'decimal:2',
        'obtained_marks' => 'decimal:2',
    ];

    // Student Enrollment Relationship
    public function enrollment()
    {
        return $this->belongsTo(StudentEnrollment::class);
    }

    // Exam Subject Relationship
    public function examSubject()
    {
        return $this->belongsTo(ExamSubject::class);
    }

    // Bangladesh GPA Grade
    public function getGradeAttribute(): string
    {
        if ($this->status === 'absent') {
            return 'F';
        }

        $fullMarks = (float) ($this->examSubject?->full_marks ?? 0);

        if ($fullMarks <= 0 || $this->status === 'fail') {
            return 'F';
        }

        $percent = ((float) $this->obtained_marks / $fullMarks) * 100;

        return match (true) {
            $percent >= 80 => 'A+',
            $percent >= 70 => 'A',
            $percent >= 60 => 'A-',
            $percent >= 50 => 'B',
            $percent >= 40 => 'C',
            $percent >= 33 => 'D',
            default => 'F',
        };
    }

    // Bangladesh GPA Grade Point
    public function getGradePointAttribute(): float
    {
        return match ($this->grade) {
            'A+' => 5.00,
            'A'  => 4.00,
            'A-' => 3.50,
            'B'  => 3.00,
            'C'  => 2.00,
            'D'  => 1.00,
            default => 0.00,
        };
    }

    // Result Status Badge
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'pass' => 'success',
            'fail' => 'danger',
            'absent' => 'warning',
            default => 'secondary',
        };
    }
}
