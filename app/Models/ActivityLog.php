<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const CATEGORY_RECORDS = 'records';

    public const CATEGORY_GRADES = 'grades';

    public const CATEGORY_PROFILE = 'profile';

    protected $fillable = [
        'actor_id',
        'actor_name',
        'actor_role',
        'category',
        'event',
        'description',
        'student_names',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    protected function casts(): array
    {
        return [
            'student_names' => 'array',
        ];
    }
}
