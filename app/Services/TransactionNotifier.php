<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use App\Notifications\TransactionNotification;

class TransactionNotifier
{
    /**
     * @return list<User>
     */
    public function courseParticipants(User $actor, Course $course): array
    {
        $course->loadMissing('teacher.programHead');
        $teacher = $course->teacher;

        return array_values(array_filter([
            $actor,
            $teacher,
            $teacher?->programHead,
        ], fn (mixed $user): bool => $user instanceof User));
    }

    /**
     * @param  iterable<User|null>  $users
     */
    public function notifyUsers(
        iterable $users,
        string $event,
        string $title,
        string $message,
        string $url,
    ): void {
        $recipients = [];

        foreach ($users as $user) {
            if ($user instanceof User) {
                $recipients[$user->getKey()] = $user;
            }
        }

        foreach ($recipients as $recipient) {
            $recipient->notify(new TransactionNotification($event, $title, $message, $url));
        }
    }

    public function notifyCourseParticipants(
        User $actor,
        Course $course,
        string $event,
        string $title,
        string $message,
        string $url,
    ): void {
        $this->notifyUsers(
            $this->courseParticipants($actor, $course),
            $event,
            $title,
            $message,
            $url,
        );
    }
}
