<?php

namespace Database\Seeders;

use App\Models\SantriProfile;
use App\Models\User;
use App\Models\WalletLedger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SantriDummySeeder extends Seeder
{
    public function run(): void
    {
        $firstNames = [
            'Ahmad', 'Muhammad', 'Abdul', 'Fajar', 'Rizky', 'Ilham', 'Hafiz', 'Zaki',
            'Bagus', 'Farhan', 'Fikri', 'Naufal', 'Rafi', 'Salman', 'Tariq', 'Umar',
            'Yusuf', 'Ibrahim', 'Ismail', 'Luqman', 'Aisyah', 'Fatimah', 'Khadijah',
            'Zahra', 'Nadia', 'Siti', 'Putri', 'Rahma', 'Salma', 'Hana',
        ];

        $lastNames = [
            'Fauzan', 'Hakim', 'Pratama', 'Saputra', 'Ramadhan', 'Hidayat', 'Mubarok',
            'Nugroho', 'Kurniawan', 'Wijaya', 'Santoso', 'Al-Farisi', 'Maulana',
            'Firmansyah', 'Setiawan', 'Aziz', 'Sholeh', 'Azzahra', 'Salsabila', 'Humaira',
        ];

        $classRooms = [
            'VII MTs / Asrama Abu Bakar',
            'VIII MTs / Asrama Umar',
            'IX MTs / Asrama Utsman',
            'X / Asrama Ali',
            'XI IPA / Asrama Umar',
            'XI IPS / Asrama Ali',
            'XII IPA / Asrama Khalid',
            'XII IPS / Asrama Bilal',
            'X Putri / Asrama Aisyah',
            'XI Putri / Asrama Khadijah',
        ];

        $providers = SantriProfile::EWALLET_PROVIDERS;
        $passwordHash = Hash::make('password');

        DB::transaction(function () use ($firstNames, $lastNames, $classRooms, $providers, $passwordHash): void {
            for ($i = 1; $i <= 100; $i++) {
                $num = 100 + $i; // 101 .. 200 -> NIS 2026101 .. 2026200
                $nis = '2026' . $num;
                $barcode = 'SNT-' . $nis;
                $fullName = $firstNames[($i - 1) % count($firstNames)]
                    . ' '
                    . $lastNames[intdiv($i - 1, count($firstNames)) % count($lastNames)]
                    . ' '
                    . $num;

                $email = "santri{$num}@pesantren.test";
                $phone = '0815600' . str_pad((string) $num, 5, '0', STR_PAD_LEFT);
                $balance = ((($i * 7) % 98) + 2) * 5000; // Rp10.000 - Rp495.000

                $user = User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $fullName,
                        'password' => $passwordHash,
                        'role' => User::ROLE_SANTRI,
                        'phone' => $phone,
                        'is_active' => true,
                    ]
                );

                $santri = SantriProfile::updateOrCreate(
                    ['nis' => $nis],
                    [
                        'user_id' => $user->id,
                        'full_name' => $fullName,
                        'class_room' => $classRooms[($i - 1) % count($classRooms)],
                        'card_barcode' => $barcode,
                        'ewallet_provider' => $providers[($i - 1) % count($providers)],
                        'ewallet_number' => $phone,
                        'ewallet_account_name' => $fullName,
                        'balance' => $balance,
                        'held_balance' => 0,
                        'is_active' => true,
                    ]
                );

                if ($santri->wasRecentlyCreated) {
                    WalletLedger::create([
                        'ledger_scope' => WalletLedger::SCOPE_SANTRI,
                        'santri_id' => $santri->id,
                        'direction' => 'credit',
                        'category' => 'topup_wali',
                        'amount' => $balance,
                        'balance_before' => 0,
                        'balance_after' => $balance,
                        'description' => 'Saldo awal data dummy santri',
                        'created_by' => $user->id,
                    ]);
                }
            }
        });
    }
}
