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
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'personal_email')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('personal_email', 190)->nullable()->after('email');
            });
        }

        if (Schema::hasTable('student_profiles') && ! Schema::hasColumn('student_profiles', 'personal_email')) {
            Schema::table('student_profiles', function (Blueprint $table): void {
                $table->string('personal_email', 190)->nullable()->after('email');
            });
        }

        if (Schema::hasTable('staff_profiles') && ! Schema::hasColumn('staff_profiles', 'personal_email')) {
            Schema::table('staff_profiles', function (Blueprint $table): void {
                $table->string('personal_email', 190)->nullable()->after('email');
            });
        }

        if (Schema::hasTable('system_settings')) {
            $defaults = [
                [
                    'key' => 'institutional_student_email_domain',
                    'group' => 'identity',
                    'label' => 'Student Institutional Email Domain',
                    'value' => 'smartedgetech-academy.net',
                    'type' => 'text',
                    'description' => 'Domain appended to student index numbers ({indexnumber}@domain).',
                    'is_public' => false,
                ],
                [
                    'key' => 'institutional_staff_email_domain',
                    'group' => 'identity',
                    'label' => 'Staff Institutional Email Domain',
                    'value' => 'smartedgetech-academy.net',
                    'type' => 'text',
                    'description' => 'Domain appended to staff names ({firstname}.{lastname}@domain).',
                    'is_public' => false,
                ],
                [
                    'key' => 'mailbox_provisioning_driver',
                    'group' => 'identity',
                    'label' => 'Domain Mailbox Provisioning Driver',
                    'value' => 'none',
                    'type' => 'text',
                    'description' => 'Automatic mailbox host integration: none, cpanel, cloudflare, or webhook.',
                    'is_public' => false,
                ],
                [
                    'key' => 'mailbox_cpanel_host',
                    'group' => 'identity',
                    'label' => 'cPanel Hostname',
                    'value' => '',
                    'type' => 'text',
                    'description' => 'cPanel server hostname (e.g. mail.smartedgetech-academy.net) for UAPI mailbox creation.',
                    'is_public' => false,
                ],
                [
                    'key' => 'mailbox_cpanel_username',
                    'group' => 'identity',
                    'label' => 'cPanel Account Username',
                    'value' => '',
                    'type' => 'text',
                    'description' => 'cPanel username owning the domain.',
                    'is_public' => false,
                ],
                [
                    'key' => 'mailbox_cpanel_token',
                    'group' => 'identity',
                    'label' => 'cPanel UAPI Token',
                    'value' => '',
                    'type' => 'text',
                    'description' => 'cPanel API token with Email::add_pop privilege.',
                    'is_public' => false,
                ],
                [
                    'key' => 'mailbox_cloudflare_zone_id',
                    'group' => 'identity',
                    'label' => 'Cloudflare Zone ID',
                    'value' => '',
                    'type' => 'text',
                    'description' => 'Cloudflare Zone ID for automated Email Routing forwarding rules.',
                    'is_public' => false,
                ],
                [
                    'key' => 'mailbox_cloudflare_token',
                    'group' => 'identity',
                    'label' => 'Cloudflare Email Routing API Token',
                    'value' => '',
                    'type' => 'text',
                    'description' => 'Cloudflare API token with Zone Email Routing Rules Write permission.',
                    'is_public' => false,
                ],
                [
                    'key' => 'mailbox_webhook_url',
                    'group' => 'identity',
                    'label' => 'Mailbox Provisioning Webhook URL',
                    'value' => '',
                    'type' => 'text',
                    'description' => 'HTTPS endpoint for Google Workspace / Microsoft 365 / Mailcow provisioning automation.',
                    'is_public' => false,
                ],
            ];

            foreach ($defaults as $row) {
                if (! DB::table('system_settings')->where('key', $row['key'])->exists()) {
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
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'personal_email')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('personal_email');
            });
        }

        if (Schema::hasTable('student_profiles') && Schema::hasColumn('student_profiles', 'personal_email')) {
            Schema::table('student_profiles', function (Blueprint $table): void {
                $table->dropColumn('personal_email');
            });
        }

        if (Schema::hasTable('staff_profiles') && Schema::hasColumn('staff_profiles', 'personal_email')) {
            Schema::table('staff_profiles', function (Blueprint $table): void {
                $table->dropColumn('personal_email');
            });
        }
    }
};
