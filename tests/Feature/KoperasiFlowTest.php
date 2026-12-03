<?php

namespace Tests\Feature;

use App\Models\CooperativeSetting;
use App\Models\DisbursementRequest;
use App\Models\DisbursementSchedule;
use App\Models\FundingTransaction;
use App\Models\Product;
use App\Models\SantriProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KoperasiFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_wali_topup_applies_default_2500_admin_fee_and_credits_idempotently(): void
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
        $response->assertRedirect(route('payment.checkout', $tx->reference_code));
        $this->assertSame(2500, $tx->admin_fee);
        $this->assertSame(102500, $tx->total_paid_amount);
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

        $wali = User::where('email', 'wali@pesantren.test')->firstOrFail();
        $this->actingAs($wali)
            ->get(route('kasir.pos'))
            ->assertForbidden();
    }

    public function test_admin_can_customize_admin_fee_settings(): void
    {
        $admin = User::where('email', 'admin@pesantren.test')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'foundation_name' => 'Koperasi Al-Hikmah Baru',
            'admin_fee_type' => 'percentage',
            'admin_fee_value' => 2.5,
            'admin_fee_bearer' => 'deduct_from_amount',
            'disbursement_mode' => 'flip_api',
            'flip_environment' => 'sandbox',
        ])->assertSessionHas('success');

        $setting = CooperativeSetting::current();
        $calc = $setting->calculateAdminFee(100000);
        $this->assertSame(2500, $calc['admin_fee']);
        $this->assertSame(97500, $calc['net_credited_amount']);
        $this->assertSame(100000, $calc['total_paid_amount']);
    }
}
