<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseForumThread extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'course_id',
        'author_user_id',
        'title',
        'body',
        'is_pinned',
        'is_announcement',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_announcement' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(CourseForumReply::class, 'thread_id')->orderBy('created_at');
    }
}

