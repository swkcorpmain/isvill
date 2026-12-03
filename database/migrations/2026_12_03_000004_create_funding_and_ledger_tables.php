<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funding_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 60)->unique();
            $table->foreignId('donor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('donor_name');
            $table->string('donor_email')->nullable();
            $table->string('donor_phone', 30)->nullable();
            $table->string('target_type', 30)->index(); // santri_deposit | common_donation
            $table->foreignId('santri_id')->nullable()->constrained('santri_profiles')->nullOnDelete();
            $table->string('payment_channel', 30); // qris | va_bca | va_bni | va_bri | va_mandiri
            $table->unsignedBigInteger('base_amount');
            $table->unsignedBigInteger('admin_fee');
            $table->unsignedBigInteger('net_credited_amount');
            $table->unsignedBigInteger('total_paid_amount');
            $table->string('admin_fee_bearer', 30);
            $table->string('status', 20)->default('pending')->index(); // pending | paid | expired | failed
            $table->string('flip_bill_id', 100)->nullable()->unique();
            $table->string('flip_bill_link')->nullable();
            $table->text('payment_code_or_qr')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('webhook_payload')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('wallet_ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('ledger_scope', 20)->index(); // santri | common_pool
            $table->foreignId('santri_id')->nullable()->constrained('santri_profiles')->cascadeOnDelete();
            $table->string('direction', 10); // credit | debit
            $table->string('category', 40)->index();
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('balance_before');
            $table->unsignedBigInteger('balance_after');
            $table->string('reference_type', 80)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_ledgers');
        Schema::dropIfExists('funding_transactions');
    }
};
