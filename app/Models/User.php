<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\PasswordResetNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use InvalidArgumentException;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_ADMIN = 'admin';

    public const ROLE_TEACHER = 'teacher';

    public const ROLE_PROGRAM_HEAD = 'program_head';

    public const ROLE_REGISTRAR = 'registrar';

    public const ROLE_DEAN = 'dean';

    public const ROLE_MIS = 'mis';

    public const DEFAULT_ACTIVE_GRADING_PERIOD = 'midterm';

    public const GRADING_PERIODS = [
        'midterm' => 'Midterm',
        'final' => 'Final',
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    public function programHead(): BelongsTo
    {
        return $this->belongsTo(self::class, 'program_head_id');
    }

    public function managedTeachers(): HasMany
    {
        return $this->hasMany(self::class, 'program_head_id')
            ->where(function (Builder $query): void {
                $query->where('role', self::ROLE_TEACHER)
                    ->orWhereJsonContains('additional_roles', self::ROLE_TEACHER);
            });
    }

    public function assignedRoles(): array
    {
        return array_values(array_unique(array_filter([
            $this->role,
            ...($this->additional_roles ?? []),
        ], fn (mixed $role): bool => is_string($role) && $role !== '')));
    }

    public function activeRole(): string
    {
        $activeRole = session('active_role');

        return is_string($activeRole) && $this->hasRole($activeRole)
            ? $activeRole
            : $this->role;
    }

    public function activeGradingPeriod(): string
    {
        $period = $this->active_grading_period;

        return is_string($period) && array_key_exists($period, self::GRADING_PERIODS)
            ? $period
            : self::DEFAULT_ACTIVE_GRADING_PERIOD;
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->assignedRoles(), true);
    }

    public function scopeWithRole(Builder $query, string $role): Builder
    {
        return $query->where(function (Builder $query) use ($role): void {
            $query->where('role', $role)
                ->orWhereJsonContains('additional_roles', $role);
        });
    }

    public function roleLabel(string $role): string
    {
        return match ($role) {
            self::ROLE_ADMIN => 'Administrator',
            self::ROLE_TEACHER => 'Teacher',
            self::ROLE_PROGRAM_HEAD => 'Program head',
            self::ROLE_REGISTRAR => 'Registrar',
            self::ROLE_DEAN => 'Dean',
            self::ROLE_MIS => 'MIS',
            default => 'Account',
        };
    }

    public function isAdmin(): bool
    {
        return $this->activeRole() === self::ROLE_ADMIN;
    }

    public function isTeacher(): bool
    {
        return $this->activeRole() === self::ROLE_TEACHER;
    }

    public function isProgramHead(): bool
    {
        return $this->activeRole() === self::ROLE_PROGRAM_HEAD;
    }

    public function isRegistrar(): bool
    {
        return $this->activeRole() === self::ROLE_REGISTRAR;
    }

    public function isDean(): bool
    {
        return $this->activeRole() === self::ROLE_DEAN;
    }

    public function isMis(): bool
    {
        return $this->activeRole() === self::ROLE_MIS;
    }

    public function homeRouteName(): string
    {
        return match ($this->activeRole()) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_TEACHER => 'dashboard',
            self::ROLE_PROGRAM_HEAD, self::ROLE_REGISTRAR, self::ROLE_MIS => 'oversight.dashboard',
            self::ROLE_DEAN => 'approvals.index',
            default => 'login',
        };
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification(mixed $token): void
    {
        if (! is_string($token)) {
            throw new InvalidArgumentException('A password reset token must be a string.');
        }

        $this->notify(new PasswordResetNotification($token));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'additional_roles' => 'array',
            'password' => 'hashed',
        ];
    }
}
