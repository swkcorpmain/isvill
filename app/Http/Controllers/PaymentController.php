<?php

namespace App\Http\Controllers;

use App\Models\DisbursementRequest;
use App\Models\FundingTransaction;
use App\Services\FlipGatewayService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        protected WalletService $walletService,
        protected FlipGatewayService $flipGateway
    ) {}

    public function checkout(string $referenceCode): View
    {
        $transaction = FundingTransaction::query()
            ->with('santri')
            ->where('reference_code', $referenceCode)
            ->firstOrFail();

        return view('payment.checkout', [
            'transaction' => $transaction,
            'isFlipLive' => $this->flipGateway->isLiveConfigured(),
        ]);
    }

    public function simulatePay(string $referenceCode): RedirectResponse
    {
        if ($this->flipGateway->isLiveConfigured() && app()->isProduction()) {
            abort(403, 'Simulasi pembayaran tidak tersedia di mode produksi.');
        }

        $transaction = FundingTransaction::query()
            ->where('reference_code', $referenceCode)
            ->firstOrFail();

        $this->walletService->markFundingPaid($transaction, [
            'simulated' => true,
            'paid_via' => $transaction->payment_channel,
        ]);

        return redirect()->route('payment.checkout', $referenceCode)
            ->with('success', 'Pembayaran berhasil diverifikasi dan saldo telah dikreditkan.');
    }

    public function flipWebhook(Request $request): JsonResponse
    {
        $rawData = $request->input('data');
        $payload = is_string($rawData) ? (json_decode($rawData, true) ?? []) : ($rawData ?? $request->all());
        $token = $request->input('token') ?? $request->header('X-Callback-Token');

        if (! $this->flipGateway->verifyValidationToken(is_string($token) ? $token : null)) {
            return response()->json(['message' => 'Invalid token'], 403);
        }

        // 1. Handle Flip Bill Payment (QRIS / VA incoming)
        $billLinkId = (string) ($payload['bill_link_id'] ?? $payload['link_id'] ?? '');
        $billStatus = strtoupper((string) ($payload['status'] ?? ''));
        if ($billLinkId !== '' && $billStatus === 'SUCCESSFUL') {
            $tx = FundingTransaction::query()->where('flip_bill_id', $billLinkId)->first();
            if ($tx) {
                $this->walletService->markFundingPaid($tx, $payload);
            }
        }

        // 2. Handle Flip Disbursement callback
        $disbId = (string) ($payload['id'] ?? '');
        if ($disbId !== '' && isset($payload['bank_code'])) {
            $disb = DisbursementRequest::query()->where('flip_disbursement_id', $disbId)->first();
            if ($disb && $disb->status === DisbursementRequest::STATUS_PROCESSING) {
                DB::transaction(function () use ($disb, $billStatus, $payload) {
                    $locked = DisbursementRequest::query()->whereKey($disb->id)->lockForUpdate()->first();
                    if (! $locked || $locked->status !== DisbursementRequest::STATUS_PROCESSING) {
                        return;
                    }

                    if ($billStatus === 'DONE') {
                        $this->walletService->finalizeDisbursementDebit($locked);
                        $locked->update([
                            'status' => DisbursementRequest::STATUS_COMPLETED,
                            'processed_at' => now(),
                        ]);
                    } elseif (in_array($billStatus, ['CANCELLED', 'FAILED'], true)) {
                        if ($locked->funding_source === DisbursementRequest::SOURCE_SANTRI) {
                            $this->walletService->releaseHold($locked->santri, $locked->amount);
                        }
                        $locked->update([
                            'status' => DisbursementRequest::STATUS_FAILED,
                            'rejection_or_failure_note' => $payload['reason'] ?? 'Gagal diproses Flip',
                        ]);
                    }
                });
            }
        }

        return response()->json(['ok' => true]);
    }
}
