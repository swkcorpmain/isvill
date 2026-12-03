<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('santri_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('wali_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nis', 40)->unique();
            $table->string('full_name');
            $table->string('class_room', 80)->nullable();
            $table->string('card_barcode', 60)->unique();
            $table->string('ewallet_provider', 30)->nullable(); // DANA | GOPAY | SHOPEEPAY
            $table->string('ewallet_number', 30)->nullable();
            $table->string('ewallet_account_name')->nullable();
            $table->unsignedBigInteger('balance')->default(0);
            $table->unsignedBigInteger('held_balance')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('santri_profiles');
    }
};
