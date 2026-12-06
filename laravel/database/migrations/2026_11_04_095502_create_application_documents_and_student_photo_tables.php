<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('application_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('document_type', 50); // transcript, national_id, passport_photo, other
            $table->string('original_name', 255);
            $table->string('file_path', 255);
            $table->bigInteger('file_size');
            $table->string('mime_type', 100);
            $table->string('disk', 40)->default('local');
            $table->timestamps();

            $table->index(['application_id', 'document_type']);
        });

        Schema::table('student_profiles', function (Blueprint $table): void {
            $table->string('photo_path', 255)->nullable()->after('program_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table): void {
            $table->dropColumn('photo_path');
        });

        Schema::dropIfExists('application_documents');
    }
};
