<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 120)->unique()->index();
            $table->string('group', 60)->index(); // identity, admissions, academic, finance, lab, policy
            $table->string('label', 180);
            $table->text('value')->nullable();
            $table->string('type', 30)->default('text'); // text, textarea, number, boolean, json, markdown
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};

