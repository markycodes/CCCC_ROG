<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceEntry extends Model
{
    use HasFactory;

    public const STATUS_PRESENT = 'present';

    public const STATUS_ABSENT = 'absent';

    public const STATUS_EXCUSED = 'excused';

    public const STATUS_LATE = 'late';

    public const STATUSES = [
        self::STATUS_PRESENT => 'Present',
        self::STATUS_ABSENT => 'Absent',
        self::STATUS_EXCUSED => 'Excused',
        self::STATUS_LATE => 'Late',
    ];

    protected $fillable = [
        'attendance_session_id',
        'student_id',
        'is_absent',
        'status',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $entry): void {
            if ($entry->isDirty('status')) {
                $entry->is_absent = $entry->status === self::STATUS_ABSENT;
            } elseif ($entry->isDirty('is_absent')) {
                $entry->status = $entry->is_absent ? self::STATUS_ABSENT : self::STATUS_PRESENT;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_absent' => 'boolean',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? self::STATUSES[self::STATUS_PRESENT];
    }

    public function statusCode(): string
    {
        return match ($this->status) {
            self::STATUS_ABSENT => '1',
            self::STATUS_EXCUSED => 'E',
            self::STATUS_LATE => 'L',
            default => '',
        };
    }
}
