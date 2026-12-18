<?php

namespace Database\Seeders;

use App\Models\CooperativeSetting;
use App\Models\DisbursementSchedule;
use App\Models\Product;
use App\Models\SantriProfile;
use App\Models\User;
use App\Models\WalletLedger;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        CooperativeSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'foundation_name' => 'Pondok Pesantren Modern Islamic Village',
                'admin_fee_type' => CooperativeSetting::FEE_FIXED,
                'admin_fee_value' => 2500,
                'admin_fee_bearer' => CooperativeSetting::BEARER_SENDER,
                'disbursement_mode' => CooperativeSetting::DISBURSE_MANUAL,
                'flip_environment' => 'sandbox',
                'common_pool_balance' => 500000,
                'admin_fee_revenue' => 2500,
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@pesantren.test'],
            ['name' => 'Ustadz Farhan (Admin Keuangan)', 'password' => 'password', 'role' => User::ROLE_ADMIN_KEUANGAN, 'phone' => '0811111111']
        );

        $pengurus = User::updateOrCreate(
            ['email' => 'pengurus@pesantren.test'],
            ['name' => 'Ustadz Ridwan (Pengurus Santri)', 'password' => 'password', 'role' => User::ROLE_PENGURUS_SANTRI, 'phone' => '0812222222']
        );

        $kasir = User::updateOrCreate(
            ['email' => 'kasir@pesantren.test'],
            ['name' => 'Mas Budi (Kasir Koperasi)', 'password' => 'password', 'role' => User::ROLE_KASIR_KOPERASI, 'phone' => '0813333333']
        );

        $wali = User::updateOrCreate(
            ['email' => 'wali@pesantren.test'],
            ['name' => 'Bapak Hendra (Wali Santri)', 'password' => 'password', 'role' => User::ROLE_WALI_DONATUR, 'phone' => '0814444444']
        );

        $santriUser = User::updateOrCreate(
            ['email' => 'santri@pesantren.test'],
            ['name' => 'Ahmad Fauzan', 'password' => 'password', 'role' => User::ROLE_SANTRI, 'phone' => '0815555555']
        );

        $this->call(AdminWebsiteSeeder::class);

        $ahmad = SantriProfile::updateOrCreate(
            ['nis' => '2026001'],
            [
                'user_id' => $santriUser->id,
                'wali_user_id' => $wali->id,
                'full_name' => 'Ahmad Fauzan',
                'class_room' => 'XII IPA / Asrama Umar',
                'card_barcode' => 'SNT-2026001',
                'ewallet_provider' => 'DANA',
                'ewallet_number' => '081555555501',
                'ewallet_account_name' => 'Ahmad Fauzan',
                'balance' => 250000,
                'held_balance' => 0,
                'is_active' => true,
            ]
        );

        SantriProfile::updateOrCreate(
            ['nis' => '2026002'],
            [
                'wali_user_id' => $wali->id,
                'full_name' => 'Zaid Al-Kautsar',
                'class_room' => 'XI IPS / Asrama Ali',
                'card_barcode' => 'SNT-2026002',
                'ewallet_provider' => 'GOPAY',
                'ewallet_number' => '081555555502',
                'ewallet_account_name' => 'Zaid Al-Kautsar',
                'balance' => 120000,
                'held_balance' => 0,
                'is_active' => true,
            ]
        );

        SantriProfile::updateOrCreate(
            ['nis' => '2026003'],
            [
                'full_name' => 'Bilal Ramadhan',
                'class_room' => 'X / Asrama Abu Bakar',
                'card_barcode' => 'SNT-2026003',
                'ewallet_provider' => 'SHOPEEPAY',
                'ewallet_number' => '081555555503',
                'ewallet_account_name' => 'Bilal Ramadhan',
                'balance' => 15000,
                'held_balance' => 0,
                'is_active' => true,
            ]
        );

        if (WalletLedger::count() === 0) {
            WalletLedger::create([
                'ledger_scope' => WalletLedger::SCOPE_SANTRI,
                'santri_id' => $ahmad->id,
                'direction' => 'credit',
                'category' => 'topup_wali',
                'amount' => 250000,
                'balance_before' => 0,
                'balance_after' => 250000,
                'description' => 'Saldo awal setoran wali santri',
                'created_by' => $wali->id,
            ]);
        }

        DisbursementSchedule::firstOrCreate(
            ['title' => 'Uang Saku Pekanan Santri'],
            [
                'funding_source' => DisbursementSchedule::SOURCE_SANTRI,
                'amount_per_santri' => 50000,
                'schedule_days' => [1, 15],
                'is_active' => true,
                'created_by' => $admin->id,
            ]
        );

        $products = [
            ['barcode' => '8990001001', 'name' => 'Buku Tulis Sidu 38 Lbr', 'category' => 'Alat Tulis', 'price' => 4500, 'stock' => 40, 'min_stock' => 10],
            ['barcode' => '8990001002', 'name' => 'Pulpen Standard AE7', 'category' => 'Alat Tulis', 'price' => 2500, 'stock' => 60, 'min_stock' => 15],
            ['barcode' => '8990001003', 'name' => 'Sabun Mandi Lifebuoy', 'category' => 'Kebersihan', 'price' => 5000, 'stock' => 25, 'min_stock' => 5],
            ['barcode' => '8990001004', 'name' => 'Air Mineral Botol 600ml', 'category' => 'Minuman', 'price' => 3500, 'stock' => 50, 'min_stock' => 10],
            ['barcode' => '8990001005', 'name' => 'Roti Coklat Koperasi', 'category' => 'Makanan', 'price' => 6000, 'stock' => 20, 'min_stock' => 5],
        ];

        foreach ($products as $prod) {
            Product::updateOrCreate(['barcode' => $prod['barcode']], $prod);
        }
    }
}
