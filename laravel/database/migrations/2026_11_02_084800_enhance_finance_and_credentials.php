<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table): void {
            if (! Schema::hasColumn('student_profiles', 'temporary_password')) {
                $table->string('temporary_password', 100)->nullable()->after('status');
            }
        });

        Schema::table('finance_records', function (Blueprint $table): void {
            if (! Schema::hasColumn('finance_records', 'currency')) {
                $table->string('currency', 10)->default('USD')->after('invoice_number');
            }
            if (! Schema::hasColumn('finance_records', 'due_date')) {
                $table->date('due_date')->nullable()->after('currency');
            }
            if (! Schema::hasColumn('finance_records', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table): void {
            if (Schema::hasColumn('student_profiles', 'temporary_password')) {
                $table->dropColumn('temporary_password');
            }
        });

        Schema::table('finance_records', function (Blueprint $table): void {
            $table->dropColumn(['currency', 'due_date', 'notes']);
        });
    }
};
