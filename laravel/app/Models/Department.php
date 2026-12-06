<?php

declare(strict_types=1);

namespace App\Models;

use App\Policies\DepartmentPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UsePolicy(DepartmentPolicy::class)]
class Department extends Model
{
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'slug',
        'name',
        'category',
        'lead_position',
        'email',
        'image',
        'mission',
        'functions_json',
        'health',
        'open_cases',
        'pending_cases',
        'service_level',
        'portal_status',
    ];

    protected function casts(): array
    {
        return [
            'functions_json' => 'array',
            'health' => 'integer',
            'open_cases' => 'integer',
            'pending_cases' => 'integer',
            'service_level' => 'integer',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DepartmentAssignment::class, 'department_id', 'id');
    }

    public function workflowCases(): HasMany
    {
        return $this->hasMany(WorkflowCase::class, 'department_id', 'id');
    }
}
