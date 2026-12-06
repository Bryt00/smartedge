<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowCaseNote extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'case_id',
        'author_user_id',
        'author_name',
        'note',
        'is_internal',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function workflowCase(): BelongsTo
    {
        return $this->belongsTo(WorkflowCase::class, 'case_id', 'case_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}

