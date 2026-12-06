<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    use HasUuidIdentifier;

    public $timestamps = false;

    protected $fillable = [
        'uuid',
        'course_id',
        'title',
        'maximum_score',
        'due_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'maximum_score' => 'decimal:2',
            'due_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(AssessmentResult::class);
    }
}
