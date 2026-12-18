<?php

namespace Tests\Feature;

use App\Models\CooperativeSetting;
use App\Models\DisbursementRequest;
use App\Models\DisbursementSchedule;
use App\Models\FundingTransaction;
use App\Models\Product;
use App\Models\SantriProfile;
use App\Models\TransactionChannelFee;
use App\Models\User;
use App\Models\WalletLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KoperasiFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_wali_topup_applies_channel_fee_and_markup_and_credits_idempotently(): void
    {
        $wali = User::where('email', 'wali@pesantren.test')->firstOrFail();
        $santri = SantriProfile::where('nis', '2026001')->firstOrFail();
        $initialBalance = $santri->balance;

        $response = $this->actingAs($wali)->post(route('wali.funding.store'), [
            'target_type' => 'santri_deposit',
            'santri_id' => $santri->id,
            'base_amount' => 100000,
            'payment_channel' => 'qris',
        ]);

        $tx = FundingTransaction::latest('id')->firstOrFail();
        $setting = CooperativeSetting::current();
        $initialCollectedFees = $setting->admin_fee_revenue;
        $initialGatewayFeeExpense = $setting->gateway_fee_expense;
        $response->assertRedirect(route('payment.checkout', $tx->reference_code));
        $this->assertSame(1700, $tx->admin_fee);
        $this->assertSame(700, $tx->gateway_fee);
        $this->assertSame(1000, $tx->platform_fee);
        $this->assertSame(101700, $tx->total_paid_amount);
        $this->assertSame(100000, $tx->net_credited_amount);

        // Simulate Flip webhook twice to verify idempotency
        $webhookPayload = [
            'data' => json_encode([
                'bill_link_id' => $tx->flip_bill_id,
                'status' => 'SUCCESSFUL',
            ]),
        ];

        $this->postJson(route('webhooks.flip'), $webhookPayload)->assertOk();
        $this->postJson(route('webhooks.flip'), $webhookPayload)->assertOk();

        $setting->refresh();
        $this->assertSame($initialCollectedFees + 1700, $setting->admin_fee_revenue);
        $this->assertSame($initialGatewayFeeExpense + 700, $setting->gateway_fee_expense);

        $santri->refresh();
        $this->assertSame($initialBalance + 100000, $santri->balance);
    }

    public function test_santri_on_demand_disbursement_requires_pengurus_acc_and_executes_manual_or_flip(): void
    {
        $santriUser = User::where('email', 'santri@pesantren.test')->firstOrFail();
        $pengurus = User::where('email', 'pengurus@pesantren.test')->firstOrFail();
        $admin = User::where('email', 'admin@pesantren.test')->firstOrFail();
        $santri = $santriUser->santriProfile;

        // Request exceeding available balance must be rejected
        $this->actingAs($santriUser)
            ->post(route('santri.disbursement.request'), [
                'amount' => 9999999,
                'reason' => 'Terlalu besar',
            ])
            ->assertSessionHasErrors('amount');

        // Valid request holds balance
        $this->actingAs($santriUser)
            ->post(route('santri.disbursement.request'), [
                'amount' => 50000,
                'reason' => 'Beli kitab fiqih',
            ])
            ->assertSessionHas('success');

        $santri->refresh();
        $this->assertSame(50000, $santri->held_balance);
        $this->assertSame(200000, $santri->available_balance);

        $disb = DisbursementRequest::latest('id')->firstOrFail();
        $this->assertSame(DisbursementRequest::STATUS_PENDING, $disb->status);

        // Admin cannot execute before Pengurus ACC
        $this->actingAs($admin)
            ->post(route('admin.disbursement.manual', $disb))
            ->assertSessionHasErrors('disbursement');

        // Pengurus ACC
        $this->actingAs($pengurus)
            ->post(route('pengurus.disbursement.approve', $disb))
            ->assertSessionHas('success');

        // Admin executes manual transfer
        $this->actingAs($admin)
            ->post(route('admin.disbursement.manual', $disb), ['note' => 'TF DANA manual'])
            ->assertSessionHas('success');

        $disb->refresh();
        $santri->refresh();
        $this->assertSame(DisbursementRequest::STATUS_COMPLETED, $disb->status);
        $this->assertSame(200000, $santri->balance);
        $this->assertSame(0, $santri->held_balance);
    }

    public function test_scheduled_disbursement_skips_santri_with_insufficient_balance(): void
    {
        $admin = User::where('email', 'admin@pesantren.test')->firstOrFail();
        $schedule = DisbursementSchedule::firstOrFail(); // amount_per_santri = 50000
        // Seeded santris: Ahmad (250k), Zaid (120k), Bilal (15k -> insufficient!)

        $this->actingAs($admin)
            ->post(route('admin.schedules.run', $schedule))
            ->assertSessionHas('success');

        $this->assertSame(2, DisbursementRequest::where('schedule_id', $schedule->id)->count());
        $bilal = SantriProfile::where('nis', '2026003')->firstOrFail();
        $this->assertSame(15000, $bilal->balance);
        $this->assertSame(0, $bilal->held_balance);
    }

    public function test_kasir_pos_checkout_deducts_balance_and_stock_and_renders_receipt(): void
    {
        $kasir = User::where('email', 'kasir@pesantren.test')->firstOrFail();
        $santri = SantriProfile::where('nis', '2026001')->firstOrFail();
        $product = Product::where('barcode', '8990001001')->firstOrFail(); // price 4500, stock 40

        $response = $this->actingAs($kasir)->post(route('kasir.checkout'), [
            'santri_id' => $santri->id,
            'items' => json_encode([
                ['product_id' => $product->id, 'quantity' => 2],
            ]),
        ]);

        $response->assertRedirect();
        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Struk Belanja Koperasi')
            ->assertSee('Rp9.000');

        $santri->refresh();
        $product->refresh();
        $this->assertSame(250000 - 9000, $santri->balance);
        $this->assertSame(38, $product->stock);
    }

    public function test_role_based_access_prevents_cross_role_access(): void
    {
        $santriUser = User::where('email', 'santri@pesantren.test')->firstOrFail();
        $this->actingAs($santriUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
        $this->actingAs($santriUser)
            ->get(route('admin.ledger.export'))
            ->assertForbidden();

        $wali = User::where('email', 'wali@pesantren.test')->firstOrFail();
        $this->actingAs($wali)
            ->get(route('kasir.pos'))
            ->assertForbidden();
    }

    public function test_pengurus_dashboard_shows_paid_wali_funding_history(): void
    {
        $pengurus = User::where('email', 'pengurus@pesantren.test')->firstOrFail();
        $wali = User::where('email', 'wali@pesantren.test')->firstOrFail();
        $santri = SantriProfile::where('nis', '2026001')->firstOrFail();

        $this->actingAs($wali)->post(route('wali.funding.store'), [
            'target_type' => 'santri_deposit',
            'santri_id' => $santri->id,
            'base_amount' => 75000,
            'payment_channel' => 'va_bca',
            'notes' => 'Uang saku bulan ini',
        ]);

        $tx = FundingTransaction::latest('id')->firstOrFail();
        $tx->update([
            'status' => FundingTransaction::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $this->actingAs($pengurus)
            ->get(route('pengurus.dashboard'))
            ->assertOk()
            ->assertSee('Riwayat Pengisian Dana Wali Santri')
            ->assertSee($tx->reference_code)
            ->assertSee($wali->name)
            ->assertSee($santri->full_name)
            ->assertSee('Rp75.000');
    }

    public function test_pengurus_can_load_disbursement_acc_history_asynchronously(): void
    {
        $pengurus = User::where('email', 'pengurus@pesantren.test')->firstOrFail();

        $response = $this->actingAs($pengurus)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pengurus.disbursement.history'));

        $response->assertOk()
            ->assertJsonStructure(['html', 'count'])
            ->assertJsonFragment(['count' => 0]);
    }

    public function test_admin_website_can_customize_channel_fees_and_transaction_markup(): void
    {
        $adminWebsite = User::where('email', 'website@pesantren.test')->firstOrFail();
        $this->actingAs($adminWebsite)
            ->get(route('website.dashboard'))
            ->assertOk()
            ->assertSee('Parameter Biaya Transaksi')
            ->assertSee('QRIS');

        $channelFees = TransactionChannelFee::query()->get()->mapWithKeys(
            fn (TransactionChannelFee $fee) => [
                $fee->id => [
                    'fixed_amount' => $fee->fixed_amount,
                    'percentage_rate' => $fee->channel_code === 'qris' ? 1.25 : $fee->percentage_rate,
                ],
            ]
        )->all();

        $this->actingAs($adminWebsite)->put(route('website.fees.update'), [
            'platform_fee_percentage' => 2,
            'admin_fee_bearer' => 'deduct_from_amount',
            'channels' => $channelFees,
        ])->assertSessionHas('success');

        $calc = CooperativeSetting::current()->calculateAdminFee(100000, 'qris');
        $this->assertSame(1250, $calc['gateway_fee']);
        $this->assertSame(2000, $calc['platform_fee']);
        $this->assertSame(3250, $calc['admin_fee']);
        $this->assertSame(96750, $calc['net_credited_amount']);
        $this->assertSame(100000, $calc['total_paid_amount']);
    }

    public function test_admin_website_can_create_users_for_each_role_and_link_santri_account(): void
    {
        $adminWebsite = User::where('email', 'website@pesantren.test')->firstOrFail();
        $santri = SantriProfile::where('nis', '2026002')->firstOrFail();

        $this->actingAs($adminWebsite)
            ->get(route('website.users.index'))
            ->assertOk()
            ->assertSee('Buat User Baru');
        $this->actingAs($adminWebsite)
            ->get(route('website.roles'))
            ->assertOk()
            ->assertSee('Role Pengguna')
            ->assertSee('Admin Keuangan')
            ->assertSee('Kasir Koperasi');

        foreach (User::ROLES as $role => $roleLabel) {
            $email = "{$role}.baru@pesantren.test";
            $userData = [
                'name' => $role === User::ROLE_SANTRI ? $santri->full_name : "User {$roleLabel} Baru",
                'email' => $email,
                'role' => $role,
                'password' => 'secure-pass-123',
                'password_confirmation' => 'secure-pass-123',
            ];
            if ($role === User::ROLE_SANTRI) {
                $userData['santri_profile_id'] = $santri->id;
            }

            $this->actingAs($adminWebsite)
                ->post(route('website.users.store'), $userData)
                ->assertSessionHas('success');

            $createdUser = User::where('email', $email)->firstOrFail();
            $this->assertSame($role, $createdUser->role);
            $this->assertTrue(Hash::check('secure-pass-123', $createdUser->password));
        }

        $santriUser = User::where('email', User::ROLE_SANTRI.'.baru@pesantren.test')->firstOrFail();
        $santri->refresh();
        $this->assertSame($santriUser->id, $santri->user_id);
    }

    public function test_admin_website_can_assign_multiple_roles_to_non_santri_users(): void
    {
        $adminWebsite = User::where('email', 'website@pesantren.test')->firstOrFail();
        $this->actingAs($adminWebsite)
            ->put(route('website.users.roles.update', $adminWebsite), [
                'roles' => [User::ROLE_ADMIN_KEUANGAN],
            ])
            ->assertSessionHasErrors('roles');

        $user = User::create([
            'name' => 'User Multi Role',
            'email' => 'multi.role@pesantren.test',
            'password' => 'secure-pass-123',
            'role' => User::ROLE_WALI_DONATUR,
            'is_active' => true,
        ]);

        $this->actingAs($adminWebsite)
            ->get(route('website.user-roles'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertDontSee('santri@pesantren.test');

        $this->actingAs($adminWebsite)
            ->put(route('website.users.roles.update', $user), [
                'roles' => [User::ROLE_PENGURUS_SANTRI, User::ROLE_KASIR_KOPERASI],
            ])
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame(User::ROLE_PENGURUS_SANTRI, $user->role);
        $this->assertSame(
            [User::ROLE_PENGURUS_SANTRI, User::ROLE_KASIR_KOPERASI],
            $user->roleKeys()
        );
        $this->assertTrue($user->hasRole([User::ROLE_PENGURUS_SANTRI, User::ROLE_KASIR_KOPERASI]));
        $this->assertFalse($user->hasRole(User::ROLE_WALI_DONATUR));
        $this->assertSame('pengurus.dashboard', $user->dashboardRouteName());

        $this->actingAs($user)->get(route('pengurus.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('kasir.pos'))->assertOk();

        $this->actingAs($adminWebsite)
            ->put(route('website.users.roles.update', $user), [
                'roles' => [User::ROLE_SANTRI],
            ])
            ->assertSessionHasErrors('roles.0');

        $santriUser = User::where('email', 'santri@pesantren.test')->firstOrFail();
        $this->actingAs($adminWebsite)
            ->put(route('website.users.roles.update', $santriUser), [
                'roles' => [User::ROLE_KASIR_KOPERASI],
            ])
            ->assertForbidden();
    }

    public function test_non_website_admin_cannot_update_fee_parameters_or_create_users(): void
    {
        $financeAdmin = User::where('email', 'admin@pesantren.test')->firstOrFail();

        $this->actingAs($financeAdmin)
            ->get(route('website.dashboard'))
            ->assertForbidden();

        $this->actingAs($financeAdmin)
            ->get(route('website.users.index'))
            ->assertForbidden();

        $this->actingAs($financeAdmin)
            ->get(route('website.roles'))
            ->assertForbidden();

        $this->actingAs($financeAdmin)
            ->get(route('website.user-roles'))
            ->assertForbidden();

        $this->actingAs($financeAdmin)
            ->post(route('website.users.store'))
            ->assertForbidden();
    }

    public function test_admin_website_demo_account_is_shown_on_login_page_and_can_log_in(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Admin Website')
            ->assertSee('website@pesantren.test');

        $this->post(route('login.submit'), [
            'email' => 'website@pesantren.test',
            'password' => 'password',
        ])->assertRedirect(route('website.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_admin_ledger_defaults_to_the_last_three_calendar_days(): void
    {
        $admin = User::where('email', 'admin@pesantren.test')->firstOrFail();
        $santri = SantriProfile::where('nis', '2026001')->firstOrFail();

        $oldLedger = WalletLedger::create([
            'ledger_scope' => WalletLedger::SCOPE_SANTRI,
            'santri_id' => $santri->id,
            'direction' => 'credit',
            'category' => 'test',
            'amount' => 12345,
            'balance_before' => 0,
            'balance_after' => 12345,
            'description' => 'Ledger di luar rentang',
        ]);
        $oldLedger->created_at = now()->subDays(3)->subMinute();
        $oldLedger->save();

        $recentLedger = WalletLedger::create([
            'ledger_scope' => WalletLedger::SCOPE_SANTRI,
            'santri_id' => $santri->id,
            'direction' => 'credit',
            'category' => 'test',
            'amount' => 54321,
            'balance_before' => 0,
            'balance_after' => 54321,
            'description' => 'Ledger dalam rentang',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Buku Besar Keuangan')
            ->assertDontSee('Ledger dalam rentang');

        $this->actingAs($admin)
            ->get(route('admin.ledger'))
            ->assertOk()
            ->assertSee('Mutasi Keuangan')
            ->assertSee('Ledger dalam rentang')
            ->assertDontSee('Ledger di luar rentang');
    }

    public function test_admin_can_filter_each_ledger_column_asynchronously(): void
    {
        $admin = User::where('email', 'admin@pesantren.test')->firstOrFail();
        $santri = SantriProfile::where('nis', '2026001')->firstOrFail();

        WalletLedger::create([
            'ledger_scope' => WalletLedger::SCOPE_SANTRI,
            'santri_id' => $santri->id,
            'direction' => 'credit',
            'category' => 'test',
            'amount' => 1000,
            'balance_before' => 9000,
            'balance_after' => 10000,
            'description' => 'AJAX ledger match',
        ]);
        WalletLedger::create([
            'ledger_scope' => WalletLedger::SCOPE_COMMON_POOL,
            'santri_id' => null,
            'direction' => 'debit',
            'category' => 'test',
            'amount' => 1000,
            'balance_before' => 9000,
            'balance_after' => 10000,
            'description' => 'AJAX ledger mismatch',
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('admin.ledger.data', [
                'date' => today()->toDateString(),
                'scope' => 'santri',
                'santri' => 'Ahmad',
                'description' => 'AJAX ledger',
                'direction' => 'credit',
                'amount_min' => 900,
                'amount_max' => 1100,
                'balance_min' => 9000,
                'balance_max' => 11000,
            ]));

        $response->assertOk()->assertJsonStructure(['html']);
        $html = $response->json('html');
        $this->assertStringContainsString('AJAX ledger match', $html);
        $this->assertStringNotContainsString('AJAX ledger mismatch', $html);
    }

    public function test_ledger_page_shows_at_most_the_15_most_recent_matching_records(): void
    {
        $admin = User::where('email', 'admin@pesantren.test')->firstOrFail();
        $santri = SantriProfile::where('nis', '2026001')->firstOrFail();

        for ($number = 1; $number <= 16; $number++) {
            $ledger = WalletLedger::create([
                'ledger_scope' => WalletLedger::SCOPE_SANTRI,
                'santri_id' => $santri->id,
                'direction' => 'credit',
                'category' => 'test',
                'amount' => $number * 1000,
                'balance_before' => 0,
                'balance_after' => $number * 1000,
                'description' => "TOP15 item {$number}",
            ]);
            $ledger->created_at = now()->subSeconds(16 - $number);
            $ledger->save();
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.ledger'))
            ->assertOk()
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('Export Excel')
            ->assertSee('TOP15 item 16')
            ->assertDontSee('TOP15 item 1</td>');

        $this->assertSame(16, substr_count($response->getContent(), '<tr>'));
    }

    public function test_admin_can_export_filtered_ledger_as_an_excel_workbook(): void
    {
        $admin = User::where('email', 'admin@pesantren.test')->firstOrFail();
        $santri = SantriProfile::where('nis', '2026001')->firstOrFail();

        WalletLedger::create([
            'ledger_scope' => WalletLedger::SCOPE_SANTRI,
            'santri_id' => $santri->id,
            'direction' => 'credit',
            'category' => 'test',
            'amount' => 10000,
            'balance_before' => 0,
            'balance_after' => 10000,
            'description' => 'Excel export target',
        ]);
        WalletLedger::create([
            'ledger_scope' => WalletLedger::SCOPE_SANTRI,
            'santri_id' => $santri->id,
            'direction' => 'debit',
            'category' => 'test',
            'amount' => 5000,
            'balance_before' => 10000,
            'balance_after' => 5000,
            'description' => 'Excel export excluded',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.ledger.export', ['description' => 'Excel export target']))
            ->assertOk()
            ->assertDownload()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $filePath = $response->baseResponse->getFile()->getPathname();
        $workbook = new \ZipArchive;
        $this->assertTrue($workbook->open($filePath));
        $sheetContents = $workbook->getFromName('xl/worksheets/sheet1.xml');
        $sharedStrings = $workbook->getFromName('xl/sharedStrings.xml');
        $workbook->close();
        if (is_file($filePath)) {
            unlink($filePath);
        }

        $this->assertNotFalse($sheetContents);
        $this->assertNotFalse($sharedStrings);
        $this->assertStringContainsString('Excel export target', $sheetContents);
        $this->assertStringNotContainsString('Excel export excluded', $sheetContents);
    }
}
