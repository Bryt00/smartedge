<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lms_quiz_attempts')) {
            Schema::table('lms_quiz_attempts', function (Blueprint $table): void {
                if (! Schema::hasColumn('lms_quiz_attempts', 'ai_review_status')) {
                    $table->string('ai_review_status', 32)->default('not_applicable')->after('status');
                }
                if (! Schema::hasColumn('lms_quiz_attempts', 'ai_suggested_score')) {
                    $table->decimal('ai_suggested_score', 8, 2)->nullable()->after('ai_review_status');
                }
                if (! Schema::hasColumn('lms_quiz_attempts', 'ai_feedback_summary')) {
                    $table->text('ai_feedback_summary')->nullable()->after('ai_suggested_score');
                }
                if (! Schema::hasColumn('lms_quiz_attempts', 'ai_model_used')) {
                    $table->string('ai_model_used', 80)->nullable()->after('ai_feedback_summary');
                }
                if (! Schema::hasColumn('lms_quiz_attempts', 'ai_graded_at')) {
                    $table->timestampTz('ai_graded_at')->nullable()->after('ai_model_used');
                }
                if (! Schema::hasColumn('lms_quiz_attempts', 'approved_by_user_id')) {
                    $table->foreignId('approved_by_user_id')->nullable()->after('ai_graded_at')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('lms_quiz_attempts', 'approved_at')) {
                    $table->timestampTz('approved_at')->nullable()->after('approved_by_user_id');
                }
            });
        }

        if (Schema::hasTable('lms_assignment_submissions')) {
            Schema::table('lms_assignment_submissions', function (Blueprint $table): void {
                if (! Schema::hasColumn('lms_assignment_submissions', 'ai_suggested_score')) {
                    $table->decimal('ai_suggested_score', 8, 2)->nullable()->after('tutor_feedback');
                }
                if (! Schema::hasColumn('lms_assignment_submissions', 'ai_suggested_feedback')) {
                    $table->text('ai_suggested_feedback')->nullable()->after('ai_suggested_score');
                }
                if (! Schema::hasColumn('lms_assignment_submissions', 'ai_model_used')) {
                    $table->string('ai_model_used', 80)->nullable()->after('ai_suggested_feedback');
                }
                if (! Schema::hasColumn('lms_assignment_submissions', 'ai_graded_at')) {
                    $table->timestampTz('ai_graded_at')->nullable()->after('ai_model_used');
                }
            });
        }

        if (Schema::hasTable('system_settings')) {
            $now = now();
            $settings = [
                [
                    'key' => 'groq_ai_enabled',
                    'group' => 'academic',
                    'label' => 'Enable Groq AI Assessment & Grading Assist',
                    'value' => 'true',
                    'type' => 'boolean',
                    'description' => 'Enable Groq LLM evaluation for quiz short-answer partial credit, wrong-MCQ explanations, question generation, and assignment draft grading.',
                    'is_public' => false,
                ],
                [
                    'key' => 'groq_api_key',
                    'group' => 'academic',
                    'label' => 'Groq Cloud API Key',
                    'value' => '',
                    'type' => 'text',
                    'description' => 'API key from https://console.groq.com/keys (starts with gsk_...). Falls back to GROQ_API_KEY in .env when left blank.',
                    'is_public' => false,
                ],
                [
                    'key' => 'groq_model',
                    'group' => 'academic',
                    'label' => 'Groq Primary LLM Model',
                    'value' => 'llama-3.3-70b-versatile',
                    'type' => 'text',
                    'description' => 'Primary Groq production model used for rubric evaluation and quiz generation.',
                    'is_public' => false,
                ],
                [
                    'key' => 'groq_quiz_draft_mode',
                    'group' => 'academic',
                    'label' => 'Require Tutor Approval on AI-Marked Quiz Attempts',
                    'value' => 'true',
                    'type' => 'boolean',
                    'description' => 'When enabled, Groq AI marks and feedback are saved as draft recommendations awaiting tutor approval before finalizing into the gradebook.',
                    'is_public' => false,
                ],
            ];

            foreach ($settings as $row) {
                if (! DB::table('system_settings')->where('key', $row['key'])->exists()) {
                    DB::table('system_settings')->insert(array_merge($row, [
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]));
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lms_quiz_attempts')) {
            Schema::table('lms_quiz_attempts', function (Blueprint $table): void {
                if (Schema::hasColumn('lms_quiz_attempts', 'approved_by_user_id')) {
                    $table->dropConstrainedForeignId('approved_by_user_id');
                }
                $dropCols = array_filter(
                    ['ai_review_status', 'ai_suggested_score', 'ai_feedback_summary', 'ai_model_used', 'ai_graded_at', 'approved_at'],
                    static fn (string $col): bool => Schema::hasColumn('lms_quiz_attempts', $col)
                );
                if ($dropCols !== []) {
                    $table->dropColumn($dropCols);
                }
            });
        }

        if (Schema::hasTable('lms_assignment_submissions')) {
            Schema::table('lms_assignment_submissions', function (Blueprint $table): void {
                $dropCols = array_filter(
                    ['ai_suggested_score', 'ai_suggested_feedback', 'ai_model_used', 'ai_graded_at'],
                    static fn (string $col): bool => Schema::hasColumn('lms_assignment_submissions', $col)
                );
                if ($dropCols !== []) {
                    $table->dropColumn($dropCols);
                }
            });
        }

        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')
                ->whereIn('key', ['groq_ai_enabled', 'groq_api_key', 'groq_model', 'groq_quiz_draft_mode'])
                ->delete();
        }
    }
};
