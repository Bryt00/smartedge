<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table): void {
            if (! Schema::hasColumn('attendance_records', 'remarks')) {
                $table->string('remarks', 255)->nullable()->after('status');
            }
        });

        Schema::table('lesson_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('lesson_items', 'attachment_original_name')) {
                $table->string('attachment_original_name', 255)->nullable()->after('attachment_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lesson_items', function (Blueprint $table): void {
            if (Schema::hasColumn('lesson_items', 'attachment_original_name')) {
                $table->dropColumn('attachment_original_name');
            }
        });

        Schema::table('attendance_records', function (Blueprint $table): void {
            if (Schema::hasColumn('attendance_records', 'remarks')) {
                $table->dropColumn('remarks');
            }
        });
    }
};

