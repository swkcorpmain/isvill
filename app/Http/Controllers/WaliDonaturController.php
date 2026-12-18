<?php

namespace App\Http\Controllers;

use App\Models\CooperativeSetting;
use App\Models\DisbursementRequest;
use App\Models\FundingTransaction;
use App\Models\PosTransaction;
use App\Models\SantriProfile;
use App\Models\TransactionChannelFee;
use App\Services\FlipGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WaliDonaturController extends Controller
{
    public function __construct(protected FlipGatewayService $flipGateway) {}

    public function dashboard(): View
    {
        $user = Auth::user();
        $setting = CooperativeSetting::current();

        $anakAsuh = SantriProfile::query()
            ->where('wali_user_id', $user->id)
            ->orderBy('full_name')
            ->get();

        $allSantris = SantriProfile::query()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get();

        $myFundings = FundingTransaction::query()
            ->with('santri')
            ->where('donor_user_id', $user->id)
            ->latest()
            ->limit(15)
            ->get();

        $anakIds = $anakAsuh->pluck('id');

        $anakDisbursements = $anakIds->isEmpty()
            ? collect()
            : DisbursementRequest::query()
                ->with('santri')
                ->whereIn('santri_id', $anakIds)
                ->latest()
                ->limit(10)
                ->get();

        $anakPurchases = $anakIds->isEmpty()
            ? collect()
            : PosTransaction::query()
                ->with('santri', 'items')
                ->whereIn('santri_id', $anakIds)
                ->latest()
                ->limit(10)
                ->get();

        return view('wali.dashboard', [
            'user' => $user,
            'setting' => $setting,
            'anakAsuh' => $anakAsuh,
            'allSantris' => $allSantris,
            'myFundings' => $myFundings,
            'anakDisbursements' => $anakDisbursements,
            'anakPurchases' => $anakPurchases,
            'feePreviewConfig' => TransactionChannelFee::query()
                ->whereIn('channel_code', ['qris', 'virtual_account'])
                ->get()
                ->keyBy('channel_code')
                ->map(fn (TransactionChannelFee $fee) => [
                    'fixed_amount' => $fee->fixed_amount,
                    'percentage_rate' => $fee->percentage_rate,
                ]),
        ]);
    }

    public function storeFunding(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'target_type' => ['required', 'in:santri_deposit,common_donation'],
            'santri_id' => ['nullable', 'required_if:target_type,santri_deposit', 'exists:santri_profiles,id'],
            'base_amount' => ['required', 'integer', 'min:5000', 'max:100000000'],
            'payment_channel' => ['required', 'in:qris,va_bca,va_bni,va_bri,va_mandiri'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $user = Auth::user();
        $setting = CooperativeSetting::current();
        $feeSummary = $setting->calculateAdminFee((int) $data['base_amount'], $data['payment_channel']);

        if ($feeSummary['net_credited_amount'] <= 0) {
            return back()->withErrors(['base_amount' => 'Nominal harus lebih besar daripada biaya admin.'])->withInput();
        }

        $tx = FundingTransaction::create([
            'reference_code' => 'TOPUP-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
            'donor_user_id' => $user->id,
            'donor_name' => $user->name,
            'donor_email' => $user->email,
            'donor_phone' => $user->phone,
            'target_type' => $data['target_type'],
            'santri_id' => $data['target_type'] === FundingTransaction::TARGET_SANTRI ? $data['santri_id'] : null,
            'payment_channel' => $data['payment_channel'],
            'base_amount' => $feeSummary['base_amount'],
            'admin_fee' => $feeSummary['admin_fee'],
            'gateway_fee' => $feeSummary['gateway_fee'],
            'platform_fee' => $feeSummary['platform_fee'],
            'net_credited_amount' => $feeSummary['net_credited_amount'],
            'total_paid_amount' => $feeSummary['total_paid_amount'],
            'admin_fee_bearer' => $feeSummary['admin_fee_bearer'],
            'status' => FundingTransaction::STATUS_PENDING,
            'notes' => $data['notes'] ?? null,
        ]);

        $bill = $this->flipGateway->createPaymentBill($tx);
        $tx->update([
            'flip_bill_id' => $bill['bill_id'],
            'flip_bill_link' => $bill['bill_link'],
            'payment_code_or_qr' => $bill['payment_code'],
        ]);

        return redirect()->route('payment.checkout', $tx->reference_code)
            ->with('success', 'Tagihan berhasil dibuat. Silakan selesaikan pembayaran.');
    }
}
