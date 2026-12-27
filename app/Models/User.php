<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use Notifiable;

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'full_name',
        'username',
        'email',
        'password',
        'phone',
        'role_id',
        'department_id',
        'photo',
        'birth_date',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'instructor_id', 'user_id');
    }

    // --- Role & Block Helpers ---
    public function roleName(): string
    {
        return strtolower(optional($this->role)->role_name ?? '');
    }

    public function isAdmin(): bool
    {
        return $this->roleName() === 'admin';
    }

    public function isManager(): bool
    {
        return $this->roleName() === 'manager';
    }

    public function isEmployee(): bool
    {
        return $this->roleName() === 'employee';
    }

    public function isStudent(): bool
    {
        return $this->roleName() === 'student';
    }

    public function belongsToBlock(int $blockId): bool
    {
        return $this->isAdmin() || (int) $this->department_id === $blockId;
    }

    // Module 2 (Block 2) permission shortcuts for Blade views
    public function canWriteCourses(): bool
    {
        return $this->isAdmin() || ($this->belongsToBlock(2) && in_array($this->roleName(), ['manager', 'employee']));
    }

    public function canManageCourses(): bool
    {
        return $this->isAdmin() || ($this->belongsToBlock(2) && $this->isManager());
    }
}