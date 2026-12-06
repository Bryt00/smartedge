<?php

declare(strict_types=1);

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_profiles') && ! Schema::hasColumn('student_profiles', 'admission_notified_at')) {
            Schema::table('student_profiles', function (Blueprint $table): void {
                $table->timestamp('admission_notified_at')->nullable()->after('conduct_accepted_at');
            });

            // Backfill already-admitted student profiles so existing approved students have unlocked letters
            DB::table('student_profiles')
                ->whereNull('admission_notified_at')
                ->update(['admission_notified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
        }

        if (Schema::hasTable('system_settings')) {
            $defaults = [
                [
                    'key' => 'index_number_format',
                    'group' => 'admissions',
                    'label' => 'Student Index Number Format',
                    'value' => 'program_hyphen',
                    'type' => 'text',
                    'description' => 'Pattern used to auto-generate unique student index numbers upon admission.',
                    'is_public' => false,
                ],
                [
                    'key' => 'admission_letter_template_meta',
                    'group' => 'admissions',
                    'label' => 'Uploaded Admission Letter Template Metadata',
                    'value' => '{}',
                    'type' => 'json',
                    'description' => 'Metadata for the admin-uploaded official admission letter template file.',
                    'is_public' => false,
                ],
                [
                    'key' => 'admission_letter_body_template',
                    'group' => 'admissions',
                    'label' => 'Official Admission Letter Body Template',
                    'value' => "Dear {{student_name}},\n\nOn behalf of the Academic Admissions Committee and Faculty of {{institution_name}}, we are delighted to extend this Formal Offer of Admission to you for the {{program_name}} practical training track ({{cohort}}).\n\nYour submitted dossier and academic prerequisites have been vetted and approved by the Office of the Registrar. You have been assigned official Student Index Number {{index_number}} under the {{study_schedule}} ({{delivery_mode}}) schedule.\n\nPlease download and retain this Official Admission Letter for campus clearance, workstation seat assignment, and bursary registration (Invoice: {{invoice_number}} · Tuition: {{currency}} {{tuition_amount}} · Due: {{due_date}}).",
                    'type' => 'textarea',
                    'description' => 'Customizable admission letter text supporting dynamic {{placeholders}}.',
                    'is_public' => false,
                ],
                [
                    'key' => 'admission_letter_registrar_signatory',
                    'group' => 'admissions',
                    'label' => 'Admission Letter Registrar Signatory',
                    'value' => 'Office of the Registrar',
                    'type' => 'text',
                    'description' => 'Left signatory title printed on official admission letters.',
                    'is_public' => false,
                ],
                [
                    'key' => 'admission_letter_director_signatory',
                    'group' => 'admissions',
                    'label' => 'Admission Letter Director Signatory',
                    'value' => 'Academic Director & Dean',
                    'type' => 'text',
                    'description' => 'Right signatory title printed on official admission letters.',
                    'is_public' => false,
                ],
            ];

            foreach ($defaults as $row) {
                $exists = DB::table('system_settings')->where('key', $row['key'])->exists();
                if (! $exists) {
                    DB::table('system_settings')->insert(array_merge($row, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }
            }

            Setting::clearCache();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_profiles') && Schema::hasColumn('student_profiles', 'admission_notified_at')) {
            Schema::table('student_profiles', function (Blueprint $table): void {
                $table->dropColumn('admission_notified_at');
            });
        }
    }
};
