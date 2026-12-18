<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cooperative_settings', function (Blueprint $table) {
            $table->decimal('platform_fee_percentage', 8, 4)->default(1);
            $table->unsignedBigInteger('gateway_fee_expense')->default(0);
        });

        Schema::create('transaction_channel_fees', function (Blueprint $table) {
            $table->id();
            $table->string('channel_code', 50)->unique();
            $table->string('channel_name', 100);
            $table->string('category', 50);
            $table->unsignedBigInteger('fixed_amount')->default(0);
            $table->decimal('percentage_rate', 8, 4)->default(0);
            $table->string('published_rate', 150);
            $table->boolean('is_supported_by_gateway')->default(false);
            $table->timestamps();
        });

        $now = now();
        DB::table('transaction_channel_fees')->insert([
            ['channel_code' => 'virtual_account', 'channel_name' => 'Virtual Account (Bank)', 'category' => 'Virtual Account', 'fixed_amount' => 2000, 'percentage_rate' => 0, 'published_rate' => 'Rp2.000–Rp7.500 per transaksi', 'is_supported_by_gateway' => true, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'credit_card', 'channel_name' => 'Kartu Kredit', 'category' => 'Kartu Kredit', 'fixed_amount' => 3000, 'percentage_rate' => 2.5, 'published_rate' => '2,5% + Rp3.000 per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'qris', 'channel_name' => 'QRIS', 'category' => 'QRIS', 'fixed_amount' => 0, 'percentage_rate' => 0.7, 'published_rate' => '0,7% per transaksi', 'is_supported_by_gateway' => true, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'gopay', 'channel_name' => 'GoPay', 'category' => 'Uang Elektronik', 'fixed_amount' => 0, 'percentage_rate' => 2, 'published_rate' => '2% per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'dana', 'channel_name' => 'DANA', 'category' => 'Uang Elektronik', 'fixed_amount' => 0, 'percentage_rate' => 1.5, 'published_rate' => '1,5% per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'shopeepay', 'channel_name' => 'ShopeePay', 'category' => 'Uang Elektronik', 'fixed_amount' => 0, 'percentage_rate' => 2, 'published_rate' => '2% per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'ovo', 'channel_name' => 'OVO', 'category' => 'Uang Elektronik', 'fixed_amount' => 0, 'percentage_rate' => 1.5, 'published_rate' => '1,5% per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'linkaja', 'channel_name' => 'LinkAja', 'category' => 'Uang Elektronik', 'fixed_amount' => 0, 'percentage_rate' => 1.49, 'published_rate' => '1,49% per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'direct_debit_bri', 'channel_name' => 'BRI Direct Debit', 'category' => 'Direct Debit', 'fixed_amount' => 1000, 'percentage_rate' => 1.8, 'published_rate' => '1,8% + Rp1.000 per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'direct_debit_mandiri', 'channel_name' => 'Mandiri Direct Debit', 'category' => 'Direct Debit', 'fixed_amount' => 4500, 'percentage_rate' => 0, 'published_rate' => 'Rp4.500 per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'direct_debit_octocash', 'channel_name' => 'OCTOCash Direct Debit', 'category' => 'Direct Debit', 'fixed_amount' => 3000, 'percentage_rate' => 0, 'published_rate' => 'Rp3.000 per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'instant_debit_klikbca', 'channel_name' => 'KlikBCA', 'category' => 'Instant Debit', 'fixed_amount' => 1000, 'percentage_rate' => 0, 'published_rate' => 'Rp1.000 + Bank Fee per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'instant_debit_blubca', 'channel_name' => 'BluBCA', 'category' => 'Instant Debit', 'fixed_amount' => 2500, 'percentage_rate' => 0, 'published_rate' => 'Rp2.500 per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'instant_debit_brimo', 'channel_name' => 'BRImo', 'category' => 'Instant Debit', 'fixed_amount' => 3000, 'percentage_rate' => 0, 'published_rate' => 'Rp3.000 per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'instant_debit_jenius', 'channel_name' => 'Jenius', 'category' => 'Instant Debit', 'fixed_amount' => 0, 'percentage_rate' => 2, 'published_rate' => '2% per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'over_the_counter', 'channel_name' => 'Over the Counter', 'category' => 'Over the Counter', 'fixed_amount' => 5000, 'percentage_rate' => 0, 'published_rate' => 'Rp5.000 per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['channel_code' => 'paylater', 'channel_name' => 'Paylater', 'category' => 'Paylater', 'fixed_amount' => 0, 'percentage_rate' => 1.2, 'published_rate' => '1,2%–2,3% per transaksi', 'is_supported_by_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::table('funding_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('gateway_fee')->default(0);
            $table->unsignedBigInteger('platform_fee')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('funding_transactions', function (Blueprint $table) {
            $table->dropColumn(['gateway_fee', 'platform_fee']);
        });

        Schema::dropIfExists('transaction_channel_fees');

        Schema::table('cooperative_settings', function (Blueprint $table) {
            $table->dropColumn(['platform_fee_percentage', 'gateway_fee_expense']);
        });
    }
};
