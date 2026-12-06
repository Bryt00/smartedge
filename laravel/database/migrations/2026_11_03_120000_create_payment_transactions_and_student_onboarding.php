<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', static function (Blueprint $table): void {
            if (! Schema::hasColumn('student_profiles', 'cohort')) {
                $table->string('cohort')->nullable()->after('program_name');
            }
            if (! Schema::hasColumn('student_profiles', 'conduct_accepted_at')) {
                $table->timestamp('conduct_accepted_at')->nullable()->after('temporary_password');
            }
        });

        Schema::create('payment_transactions', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('finance_record_id')->constrained('finance_records')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('student_profiles')->nullOnDelete();
            $table->string('transaction_reference')->unique();
            $table->string('external_reference')->nullable()->index();
            $table->string('phone_number', 40);
            $table->decimal('amount', 10, 2);
            $table->string('currency', 5)->default('USD');
            $table->string('channel', 30)->default('mtn_momo');
            $table->string('status', 30)->default('PENDING')->index(); // PENDING, SUCCESSFUL, FAILED
            $table->string('payer_message', 255)->nullable();
            $table->string('payee_note', 255)->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');

        Schema::table('student_profiles', static function (Blueprint $table): void {
            if (Schema::hasColumn('student_profiles', 'conduct_accepted_at')) {
                $table->dropColumn('conduct_accepted_at');
            }
            if (Schema::hasColumn('student_profiles', 'cohort')) {
                $table->dropColumn('cohort');
            }
        });
    }
};
