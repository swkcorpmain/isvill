<?php

namespace App\Services;

use App\Models\DisbursementRequest;
use App\Models\FundingTransaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class FlipGatewayService
{
    public function isLiveConfigured(): bool
    {
        return ! empty(config('services.flip.api_key'));
    }

    protected function baseUrl(): string
    {
        return config('services.flip.sandbox', true)
            ? 'https://bigflip.id/big_sandbox_api'
            : 'https://bigflip.id/api';
    }

    /**
     * Create QRIS or VA payment bill via Flip PWF API (or built-in simulator if API key is unset).
     *
     * @return array{bill_id:string,bill_link:?string,payment_code:string,is_simulated:bool}
     */
    public function createPaymentBill(FundingTransaction $tx): array
    {
        if (! $this->isLiveConfigured()) {
            $billId = 'SIM-BILL-' . strtoupper(Str::random(10));
            $paymentCode = $tx->payment_channel === 'qris'
                ? '00020101021226610016ID.CO.FLIP.WWW01189360050300000879140214' . $tx->reference_code . '5204549953033605406' . $tx->total_paid_amount . '5802ID5914KOPERASI SANTRI6007JAKARTA6304ABCD'
                : '8808' . str_pad((string) random_int(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);

            return [
                'bill_id' => $billId,
                'bill_link' => route('payment.checkout', $tx->reference_code),
                'payment_code' => $paymentCode,
                'is_simulated' => true,
            ];
        }

        $bankMap = [
            'qris' => ['sender_bank' => 'qris', 'sender_bank_type' => 'wallet_account'],
            'va_bca' => ['sender_bank' => 'bca', 'sender_bank_type' => 'virtual_account'],
            'va_bni' => ['sender_bank' => 'bni', 'sender_bank_type' => 'virtual_account'],
            'va_bri' => ['sender_bank' => 'bri', 'sender_bank_type' => 'virtual_account'],
            'va_mandiri' => ['sender_bank' => 'mandiri', 'sender_bank_type' => 'virtual_account'],
        ];

        $channel = $bankMap[$tx->payment_channel] ?? $bankMap['qris'];

        $response = Http::withBasicAuth((string) config('services.flip.api_key'), '')
            ->asForm()
            ->post($this->baseUrl() . '/v2/pwf/bill', [
                'title' => 'Setoran Koperasi Santri ' . $tx->reference_code,
                'type' => 'SINGLE',
                'amount' => $tx->total_paid_amount,
                'step' => 3,
                'sender_name' => $tx->donor_name,
                'sender_email' => $tx->donor_email ?: 'donatur@koperasisantri.local',
                'sender_phone_number' => $tx->donor_phone ?: '081234567890',
                'sender_bank' => $channel['sender_bank'],
                'sender_bank_type' => $channel['sender_bank_type'],
                'redirect_url' => route('payment.checkout', $tx->reference_code),
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal membuat tagihan Flip: ' . $response->body());
        }

        $data = $response->json();

        return [
            'bill_id' => (string) ($data['link_id'] ?? $data['id'] ?? $tx->reference_code),
            'bill_link' => $data['link_url'] ?? $data['payment_url'] ?? null,
            'payment_code' => (string) ($data['bill_payment']['receiver_bank_account']['account_number']
                ?? $data['bill_payment']['qr_code']
                ?? $data['link_url']
                ?? ''),
            'is_simulated' => false,
        ];
    }

    /**
     * Trigger e-wallet disbursement via Flip Business API (or simulator when no API key is configured).
     *
     * @return array{disbursement_id:string,status:string,is_simulated:bool,raw:array}
     */
    public function createEwalletDisbursement(DisbursementRequest $request): array
    {
        $bankCode = match (strtoupper($request->ewallet_provider)) {
            'DANA' => 'dana',
            'GOPAY' => 'gopay',
            'SHOPEEPAY' => 'shopeepay',
            default => throw new RuntimeException('Provider e-wallet tidak didukung: ' . $request->ewallet_provider),
        };

        if (! $this->isLiveConfigured()) {
            return [
                'disbursement_id' => 'SIM-DISB-' . strtoupper(Str::random(10)),
                'status' => 'DONE',
                'is_simulated' => true,
                'raw' => [
                    'simulator' => true,
                    'bank_code' => $bankCode,
                    'account_number' => $request->ewallet_number,
                    'amount' => $request->amount,
                ],
            ];
        }

        $response = Http::withBasicAuth((string) config('services.flip.api_key'), '')
            ->withHeaders(['idempotency-key' => $request->reference_code])
            ->asForm()
            ->post($this->baseUrl() . '/v3/disbursement', [
                'account_number' => $request->ewallet_number,
                'bank_code' => $bankCode,
                'amount' => $request->amount,
                'remark' => 'Penyaluran Santri ' . $request->reference_code,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal kirim e-wallet via Flip: ' . $response->body());
        }

        $data = $response->json();

        return [
            'disbursement_id' => (string) ($data['id'] ?? $request->reference_code),
            'status' => (string) ($data['status'] ?? 'PENDING'),
            'is_simulated' => false,
            'raw' => $data,
        ];
    }

    public function verifyValidationToken(?string $token): bool
    {
        $expected = config('services.flip.validation_token');
        if (empty($expected)) {
            return true;
        }

        return hash_equals((string) $expected, (string) $token);
    }
}
