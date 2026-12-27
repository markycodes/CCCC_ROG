<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'semester',
        'academic_year',
        'course_code',
        'course_title',
        'section',
        'schedule',
        'credits',
        'room',
        'department',
        'passing_threshold',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function gradeChangeRequests(): HasMany
    {
        return $this->hasMany(GradeChangeRequest::class);
    }

    protected function casts(): array
    {
        return [
            'grades_submitted_at' => 'datetime',
            'passing_threshold' => 'decimal:2',
        ];
    }
}
