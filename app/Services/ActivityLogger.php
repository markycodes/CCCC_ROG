<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogger
{
    /**
     * @param  list<string>  $studentNames
     */
    public function record(
        User $actor,
        string $category,
        string $event,
        string $description,
        array $studentNames = [],
    ): void {
        $studentNames = array_values(array_unique(array_filter(
            array_map('trim', $studentNames),
            static fn (string $name): bool => $name !== '',
        )));

        ActivityLog::query()->create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => $actor->activeRole(),
            'category' => $category,
            'event' => $event,
            'description' => $description,
            'student_names' => $studentNames === [] ? null : $studentNames,
        ]);
    }
}
