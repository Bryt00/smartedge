<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseForumReply extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'thread_id',
        'author_user_id',
        'body',
        'is_instructor_endorsement',
    ];

    protected function casts(): array
    {
        return [
            'is_instructor_endorsement' => 'boolean',
        ];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(CourseForumThread::class, 'thread_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}

