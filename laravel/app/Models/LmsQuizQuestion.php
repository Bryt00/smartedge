<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsQuizQuestion extends Model
{
    use HasUuidIdentifier;

    protected $appends = [
        'prompt',
        'options',
    ];

    protected $fillable = [
        'uuid',
        'lms_quiz_id',
        'question_type',
        'question_text',
        'options_json',
        'accepted_answers',
        'is_case_sensitive',
        'points',
        'explanation',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'options_json' => 'array',
            'is_case_sensitive' => 'boolean',
            'points' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(LmsQuiz::class, 'lms_quiz_id');
    }

    public function getPromptAttribute(): string
    {
        return (string) ($this->question_text ?? '');
    }

    public function getOptionsAttribute(): ?array
    {
        return $this->options_json;
    }

    /**
     * Evaluate a student's raw response against the accepted answers (supports pipe-delimited synonyms).
     */
    public function evaluateAnswer(string $rawStudentAnswer): bool
    {
        $normalizedInput = preg_replace('/\s+/', ' ', trim($rawStudentAnswer)) ?? '';
        if ($normalizedInput === '') {
            return false;
        }

        $rawAccepted = (string) $this->accepted_answers;
        $parts = $this->question_type === 'short_answer'
            ? (preg_split('/[|;]+/', $rawAccepted) ?: [$rawAccepted])
            : explode('|', $rawAccepted);

        $synonyms = array_filter(array_map(
            static fn (string $s): string => preg_replace('/\s+/', ' ', trim($s)) ?? '',
            $parts
        ), static fn (string $s): bool => $s !== '');

        foreach ($synonyms as $accepted) {
            if ($this->is_case_sensitive) {
                if ($normalizedInput === $accepted) {
                    return true;
                }
            } else {
                if (mb_strtolower($normalizedInput) === mb_strtolower($accepted)) {
                    return true;
                }
            }
        }

        return false;
    }
}

