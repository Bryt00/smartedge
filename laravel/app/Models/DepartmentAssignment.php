<?php

declare(strict_types=1);

namespace App\Models;

use App\Policies\DepartmentAssignmentPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UsePolicy(DepartmentAssignmentPolicy::class)]
class DepartmentAssignment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'department_id',
        'staff_id',
        'assigned_role',
        'assignment_type',
        'assigned_by_user_id',
        'assigned_by_name',
        'assigned_at',
        'status',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_id', 'staff_id');
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }
}
