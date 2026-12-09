<?php

namespace App\Models;

use Database\Factories\GradeChangeRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class GradeChangeRequest extends Model
{
    public const STATUS_PENDING_DEAN = 'pending_dean';

    public const STATUS_PENDING_MIS = 'pending_mis';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CONSUMED = 'consumed';

    protected $fillable = [
        'course_id',
        'status',
        'dean_approved_by',
        'dean_approved_at',
        'mis_approved_by',
        'mis_approved_at',
        'rejected_by',
        'rejected_at',
    ];

    /** @use HasFactory<GradeChangeRequestFactory> */
    use HasFactory;

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'grade_change_request_student')
            ->withTimestamps();
    }

    public function assessments(): BelongsToMany
    {
        return $this->belongsToMany(Assessment::class, 'grade_change_request_assessment')
            ->withPivot('used_at')
            ->withTimestamps();
    }

    public function deanApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dean_approved_by');
    }

    public function misApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mis_approved_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    protected function casts(): array
    {
        return [
            'dean_approved_at' => 'datetime',
            'mis_approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }
}
