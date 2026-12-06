<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use App\Policies\WorkflowCasePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, HasUuidIdentifier, Notifiable;

    protected $fillable = [
        'uuid',
        'full_name',
        'email',
        'personal_email',
        'password_hash',
        'status',
        'force_password_change',
        'mfa_enabled',
        'mfa_secret',
        'mfa_backup_codes',
        'mfa_confirmed_at',
        'failed_login_count',
        'locked_until',
        'last_login_at',
        'last_activity_at',
        'password_changed_at',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
        'mfa_secret',
        'mfa_backup_codes',
    ];

    protected function casts(): array
    {
        return [
            'force_password_change' => 'boolean',
            'mfa_enabled' => 'boolean',
            'mfa_secret' => 'encrypted',
            'mfa_backup_codes' => 'array',
            'mfa_confirmed_at' => 'datetime',
            'failed_login_count' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['department_id', 'is_primary', 'assigned_at'])
            ->orderByPivot('is_primary', 'desc')
            ->orderByDesc('priority');
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function instructorProfile(): HasOne
    {
        return $this->hasOne(InstructorProfile::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function primaryUserRole(): ?UserRole
    {
        return $this->userRoles()
            ->with(['role', 'department'])
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->orderByDesc('user_roles.is_primary')
            ->orderByDesc('roles.priority')
            ->select('user_roles.*')
            ->first();
    }

    public function primaryRoleSlug(): string
    {
        return $this->primaryUserRole()?->role?->slug ?? 'public';
    }

    public function primaryDepartmentSlug(): ?string
    {
        $deptSlug = $this->primaryUserRole()?->department?->slug;
        if ($deptSlug === null && $this->primaryRoleSlug() === 'finance') {
            return 'finance-student-accounts';
        }

        return $deptSlug;
    }

    public function roleSlugs(): array
    {
        return $this->roles()->pluck('roles.slug')->unique()->values()->all();
    }

    public function hasAnyRole(array $allowedRoles): bool
    {
        if ($allowedRoles === []) {
            return true;
        }

        return in_array($this->primaryRoleSlug(), $allowedRoles, true)
            || count(array_intersect($this->roleSlugs(), $allowedRoles)) > 0;
    }

    public function hasRole(string|array $roles): bool
    {
        $allowed = is_array($roles) ? $roles : [$roles];

        return $this->hasAnyRole($allowed);
    }

    public function permissionSlugs(): array
    {
        if ($this->hasRole('super_admin')) {
            return Permission::pluck('slug')->all();
        }

        return $this->roles()
            ->with('permissions')
            ->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))
            ->unique()
            ->values()
            ->all();
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return in_array($permission, $this->permissionSlugs(), true);
    }

    public function hasAnyPermission(array $permissions): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return count(array_intersect($this->permissionSlugs(), $permissions)) > 0;
    }

    public function canViewAllDepartments(): bool
    {
        return $this->can('viewAll', Department::class);
    }

    public function canAssignStaff(): bool
    {
        return $this->can('manage', DepartmentAssignment::class);
    }

    public function canDecideDepartment(string $departmentSlug): bool
    {
        return app(WorkflowCasePolicy::class)->decideForDepartmentSlug($this, $departmentSlug);
    }

    public function canAdvanceDepartment(string $departmentSlug): bool
    {
        return app(WorkflowCasePolicy::class)->advanceForDepartmentSlug($this, $departmentSlug);
    }

    public function toSessionPayload(): array
    {
        $studentProfile = null;
        if ($this->hasRole('student') || $this->role === 'student') {
            $studentProfile = $this->relationLoaded('studentProfile')
                ? $this->studentProfile
                : ($this->studentProfile()->first() ?? StudentProfile::query()->where('email', $this->email)->first());
        }

        return [
            'id' => (int) $this->id,
            'uuid' => $this->uuid,
            'name' => $this->full_name,
            'email' => $this->email,
            'role' => $this->primaryRoleSlug(),
            'roles' => $this->roleSlugs(),
            'permissions' => $this->permissionSlugs(),
            'department' => $this->primaryDepartmentSlug(),
            'department_slug' => $this->primaryDepartmentSlug(),
            'student_number' => $studentProfile?->student_number,
            'program_name' => $studentProfile?->program_name,
            'cohort' => $studentProfile?->cohort,
            'force_password_change' => (bool) $this->force_password_change,
            'mfa_enabled' => (bool) $this->mfa_enabled,
        ];
    }
}
