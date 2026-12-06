<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffProfile extends Model
{
    protected $primaryKey = 'staff_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'staff_id',
        'full_name',
        'position',
        'department_name',
        'email',
        'personal_email',
        'bio',
        'status',
        'supervisor',
        'photo',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(DepartmentAssignment::class, 'staff_id', 'staff_id');
    }

    public function assignedCases(): HasMany
    {
        return $this->hasMany(WorkflowCase::class, 'assigned_staff_id', 'staff_id');
    }
}
