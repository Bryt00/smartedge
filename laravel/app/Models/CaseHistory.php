<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseHistory extends Model
{
    protected $table = 'case_history';
    public $timestamps = false;

    protected $fillable = [
        'case_id',
        'user_id',
        'action_name',
        'old_status',
        'new_status',
        'old_stage',
        'new_stage',
        'reason',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function workflowCase(): BelongsTo
    {
        return $this->belongsTo(WorkflowCase::class, 'case_id', 'case_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
