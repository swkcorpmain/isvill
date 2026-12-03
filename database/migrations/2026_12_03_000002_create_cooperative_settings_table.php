<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cooperative_settings', function (Blueprint $table) {
            $table->id();
            $table->string('foundation_name')->default('Koperasi Pondok Pesantren');
            $table->string('admin_fee_type', 20)->default('fixed'); // fixed | percentage
            $table->decimal('admin_fee_value', 12, 2)->default(2500);
            $table->string('admin_fee_bearer', 30)->default('sender'); // sender | deduct_from_amount
            $table->string('disbursement_mode', 20)->default('manual'); // manual | flip_api
            $table->string('flip_environment', 20)->default('sandbox'); // sandbox | production
            $table->unsignedBigInteger('common_pool_balance')->default(0);
            $table->unsignedBigInteger('admin_fee_revenue')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cooperative_settings');
    }
};
