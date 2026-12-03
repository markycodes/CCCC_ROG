<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\PasswordResetNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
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
            ->where('role', self::ROLE_TEACHER);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isTeacher(): bool
    {
        return $this->role === self::ROLE_TEACHER;
    }

    public function isProgramHead(): bool
    {
        return $this->role === self::ROLE_PROGRAM_HEAD;
    }

    public function isRegistrar(): bool
    {
        return $this->role === self::ROLE_REGISTRAR;
    }

    public function homeRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.teachers.index',
            self::ROLE_TEACHER => 'dashboard',
            self::ROLE_PROGRAM_HEAD, self::ROLE_REGISTRAR => 'oversight.teachers.index',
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
            'password' => 'hashed',
        ];
    }
}
