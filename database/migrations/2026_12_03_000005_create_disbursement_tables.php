<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disbursement_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('funding_source', 30)->default('santri_balance'); // santri_balance | common_pool
            $table->unsignedBigInteger('amount_per_santri');
            $table->json('schedule_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('disbursement_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 60)->unique();
            $table->foreignId('santri_id')->constrained('santri_profiles')->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('disbursement_schedules')->nullOnDelete();
            $table->string('request_type', 20)->default('on_demand'); // scheduled | on_demand
            $table->string('funding_source', 30)->default('santri_balance'); // santri_balance | common_pool
            $table->string('ewallet_provider', 30); // DANA | GOPAY | SHOPEEPAY
            $table->string('ewallet_number', 30);
            $table->unsignedBigInteger('amount');
            $table->string('status', 30)->default('pending_approval')->index(); // pending_approval | approved | processing | completed | rejected | failed
            $table->string('execution_method', 20)->nullable(); // flip_api | manual
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->string('flip_disbursement_id', 100)->nullable()->unique();
            $table->string('manual_proof_path')->nullable();
            $table->string('reason')->nullable();
            $table->text('rejection_or_failure_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disbursement_requests');
        Schema::dropIfExists('disbursement_schedules');
    }
};
