<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_settings')) {
            return;
        }

        $now = now();
        $rows = [
            [
                'key' => 'ai_provider',
                'group' => 'academic',
                'label' => 'Active AI Assessment Provider',
                'value' => 'gemini',
                'type' => 'text',
                'description' => 'Sole AI provider for short-answer marking, MCQ explanations, question generation, and assignment feedback (Google AI Studio / Gemini).',
                'is_public' => false,
            ],
            [
                'key' => 'gemini_ai_enabled',
                'group' => 'academic',
                'label' => 'Enable Google Gemini AI Assessment & Grading Assist',
                'value' => 'true',
                'type' => 'boolean',
                'description' => 'Enable Google Gemini LLM evaluation for quiz short-answer partial credit, wrong-MCQ explanations, question generation, and assignment draft grading.',
                'is_public' => false,
            ],
            [
                'key' => 'gemini_api_key',
                'group' => 'academic',
                'label' => 'Google Gemini API Key',
                'value' => '',
                'type' => 'text',
                'description' => 'API key from Google AI Studio (https://aistudio.google.com/apikey, starts with AIza...). Falls back to GEMINI_API_KEY in .env when left blank.',
                'is_public' => false,
            ],
            [
                'key' => 'gemini_model',
                'group' => 'academic',
                'label' => 'Google Gemini Primary Model',
                'value' => 'gemini-3.5-flash-lite',
                'type' => 'text',
                'description' => 'Primary Google Gemini model used for rubric evaluation and quiz generation.',
                'is_public' => false,
            ],
            [
                'key' => 'ai_quiz_draft_mode',
                'group' => 'academic',
                'label' => 'Require Tutor Approval on AI-Marked Quiz Attempts',
                'value' => 'true',
                'type' => 'boolean',
                'description' => 'When enabled, AI-assessed marks and rationales are saved as draft recommendations awaiting tutor approval before syncing to the gradebook.',
                'is_public' => false,
            ],
        ];

        foreach ($rows as $row) {
            if (! DB::table('system_settings')->where('key', $row['key'])->exists()) {
                DB::table('system_settings')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')
                ->whereIn('key', ['ai_provider', 'gemini_ai_enabled', 'gemini_api_key', 'gemini_model', 'ai_quiz_draft_mode'])
                ->delete();
        }
    }
};
