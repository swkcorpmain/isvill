<?php

namespace App\Services;

use App\Models\CooperativeSetting;
use App\Models\DisbursementRequest;
use App\Models\FundingTransaction;
use App\Models\PosTransaction;
use App\Models\PosTransactionItem;
use App\Models\Product;
use App\Models\SantriProfile;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\WalletLedger;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletService
{
    /**
     * Mark a QRIS/VA funding transaction as paid idempotently and credit the target balance.
     */
    public function markFundingPaid(FundingTransaction $transaction, array $webhookPayload = [], ?User $actor = null): FundingTransaction
    {
        return DB::transaction(function () use ($transaction, $webhookPayload, $actor) {
            /** @var FundingTransaction $tx */
            $tx = FundingTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($tx->status === FundingTransaction::STATUS_PAID) {
                return $tx;
            }

            $setting = CooperativeSetting::query()->lockForUpdate()->first() ?? CooperativeSetting::current();

            $tx->update([
                'status' => FundingTransaction::STATUS_PAID,
                'paid_at' => now(),
                'webhook_payload' => $webhookPayload ?: $tx->webhook_payload,
            ]);

            if ($tx->admin_fee > 0) {
                $setting->increment('admin_fee_revenue', $tx->admin_fee);
            }
            if ($tx->gateway_fee > 0) {
                $setting->increment('gateway_fee_expense', $tx->gateway_fee);
            }

            if ($tx->target_type === FundingTransaction::TARGET_SANTRI && $tx->santri_id) {
                /** @var SantriProfile $santri */
                $santri = SantriProfile::query()->whereKey($tx->santri_id)->lockForUpdate()->firstOrFail();
                $before = $santri->balance;
                $after = $before + $tx->net_credited_amount;
                $santri->update(['balance' => $after]);

                WalletLedger::create([
                    'ledger_scope' => WalletLedger::SCOPE_SANTRI,
                    'santri_id' => $santri->id,
                    'direction' => 'credit',
                    'category' => 'topup_wali',
                    'amount' => $tx->net_credited_amount,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'reference_type' => FundingTransaction::class,
                    'reference_id' => $tx->id,
                    'description' => "Setoran dari {$tx->donor_name} ({$tx->reference_code})",
                    'created_by' => $actor?->id ?? $tx->donor_user_id,
                ]);
            } else {
                $before = $setting->common_pool_balance;
                $after = $before + $tx->net_credited_amount;
                $setting->update(['common_pool_balance' => $after]);

                WalletLedger::create([
                    'ledger_scope' => WalletLedger::SCOPE_COMMON_POOL,
                    'santri_id' => null,
                    'direction' => 'credit',
                    'category' => 'donasi_masuk',
                    'amount' => $tx->net_credited_amount,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'reference_type' => FundingTransaction::class,
                    'reference_id' => $tx->id,
                    'description' => "Donasi umum dari {$tx->donor_name} ({$tx->reference_code})",
                    'created_by' => $actor?->id ?? $tx->donor_user_id,
                ]);
            }

            return $tx->fresh();
        });
    }

    /**
     * Allocate money from the common donation pool into a santri's personal wallet.
     */
    public function allocateCommonPoolToSantri(SantriProfile $santri, int $amount, User $actor, string $note = 'Alokasi Donasi Umum'): void
    {
        if ($amount <= 0) {
            throw new DomainException('Nominal alokasi harus lebih dari Rp0.');
        }

        DB::transaction(function () use ($santri, $amount, $actor, $note) {
            $setting = CooperativeSetting::query()->lockForUpdate()->firstOrFail();
            if ($setting->common_pool_balance < $amount) {
                throw new DomainException('Saldo Kas Donasi Umum tidak mencukupi.');
            }

            $lockedSantri = SantriProfile::query()->whereKey($santri->id)->lockForUpdate()->firstOrFail();

            $poolBefore = $setting->common_pool_balance;
            $poolAfter = $poolBefore - $amount;
            $setting->update(['common_pool_balance' => $poolAfter]);

            WalletLedger::create([
                'ledger_scope' => WalletLedger::SCOPE_COMMON_POOL,
                'santri_id' => $lockedSantri->id,
                'direction' => 'debit',
                'category' => 'alokasi_donasi_umum',
                'amount' => $amount,
                'balance_before' => $poolBefore,
                'balance_after' => $poolAfter,
                'reference_type' => SantriProfile::class,
                'reference_id' => $lockedSantri->id,
                'description' => "{$note} ke {$lockedSantri->full_name}",
                'created_by' => $actor->id,
            ]);

            $santriBefore = $lockedSantri->balance;
            $santriAfter = $santriBefore + $amount;
            $lockedSantri->update(['balance' => $santriAfter]);

            WalletLedger::create([
                'ledger_scope' => WalletLedger::SCOPE_SANTRI,
                'santri_id' => $lockedSantri->id,
                'direction' => 'credit',
                'category' => 'alokasi_donasi_umum',
                'amount' => $amount,
                'balance_before' => $santriBefore,
                'balance_after' => $santriAfter,
                'reference_type' => CooperativeSetting::class,
                'reference_id' => $setting->id,
                'description' => $note,
                'created_by' => $actor->id,
            ]);
        });
    }

    public function holdForDisbursement(SantriProfile $santri, int $amount): void
    {
        if ($amount <= 0) {
            throw new DomainException('Nominal pencairan harus lebih dari Rp0.');
        }

        DB::transaction(function () use ($santri, $amount) {
            $locked = SantriProfile::query()->whereKey($santri->id)->lockForUpdate()->firstOrFail();
            if ($locked->available_balance < $amount) {
                throw new DomainException('Saldo santri tidak mencukupi untuk pengajuan pencairan.');
            }

            $locked->increment('held_balance', $amount);
        });
    }

    public function releaseHold(SantriProfile $santri, int $amount): void
    {
        DB::transaction(function () use ($santri, $amount) {
            $locked = SantriProfile::query()->whereKey($santri->id)->lockForUpdate()->firstOrFail();
            $newHold = max(0, $locked->held_balance - $amount);
            $locked->update(['held_balance' => $newHold]);
        });
    }

    public function finalizeDisbursementDebit(DisbursementRequest $request, ?User $actor = null): void
    {
        DB::transaction(function () use ($request, $actor) {
            if ($request->funding_source === DisbursementRequest::SOURCE_COMMON) {
                $setting = CooperativeSetting::query()->lockForUpdate()->firstOrFail();
                if ($setting->common_pool_balance < $request->amount) {
                    throw new DomainException('Saldo Kas Donasi Umum tidak mencukupi untuk menyalurkan dana.');
                }

                $before = $setting->common_pool_balance;
                $after = $before - $request->amount;
                $setting->update(['common_pool_balance' => $after]);

                WalletLedger::create([
                    'ledger_scope' => WalletLedger::SCOPE_COMMON_POOL,
                    'santri_id' => $request->santri_id,
                    'direction' => 'debit',
                    'category' => 'pencairan_ewallet',
                    'amount' => $request->amount,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'reference_type' => DisbursementRequest::class,
                    'reference_id' => $request->id,
                    'description' => "Penyaluran {$request->ewallet_provider} ({$request->ewallet_number}) - {$request->reference_code}",
                    'created_by' => $actor?->id,
                ]);

                return;
            }

            $santri = SantriProfile::query()->whereKey($request->santri_id)->lockForUpdate()->firstOrFail();
            if ($santri->balance < $request->amount) {
                throw new DomainException('Saldo santri tidak mencukupi saat eksekusi pencairan.');
            }

            $before = $santri->balance;
            $after = $before - $request->amount;
            $newHold = max(0, $santri->held_balance - $request->amount);

            $santri->update([
                'balance' => $after,
                'held_balance' => $newHold,
            ]);

            WalletLedger::create([
                'ledger_scope' => WalletLedger::SCOPE_SANTRI,
                'santri_id' => $santri->id,
                'direction' => 'debit',
                'category' => 'pencairan_ewallet',
                'amount' => $request->amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'reference_type' => DisbursementRequest::class,
                'reference_id' => $request->id,
                'description' => "Pencairan ke {$request->ewallet_provider} {$request->ewallet_number} ({$request->reference_code})",
                'created_by' => $actor?->id,
            ]);
        });
    }

    /**
     * Process a cooperative POS checkout atomically: validate santri balance, validate stock, deduct both, create receipt.
     *
     * @param  array<int, array{product_id:int,quantity:int}>  $cartItems
     */
    public function processPosCheckout(SantriProfile $santri, array $cartItems, User $cashier, ?string $notes = null): PosTransaction
    {
        if (empty($cartItems)) {
            throw new DomainException('Keranjang belanja koperasi masih kosong.');
        }

        return DB::transaction(function () use ($santri, $cartItems, $cashier, $notes) {
            $lockedSantri = SantriProfile::query()->whereKey($santri->id)->lockForUpdate()->firstOrFail();
            if (! $lockedSantri->is_active) {
                throw new DomainException('Akun santri berstatus nonaktif.');
            }

            $aggregated = [];
            foreach ($cartItems as $row) {
                $productId = (int) ($row['product_id'] ?? 0);
                $qty = (int) ($row['quantity'] ?? 0);
                if ($productId <= 0 || $qty <= 0) {
                    throw new DomainException('Item atau jumlah barang tidak valid.');
                }
                $aggregated[$productId] = ($aggregated[$productId] ?? 0) + $qty;
            }

            $products = Product::query()
                ->whereIn('id', array_keys($aggregated))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalAmount = 0;
            $preparedItems = [];

            foreach ($aggregated as $productId => $qty) {
                /** @var Product|null $product */
                $product = $products->get($productId);
                if (! $product || ! $product->is_active) {
                    throw new DomainException('Barang tidak ditemukan atau nonaktif.');
                }
                if ($product->stock < $qty) {
                    throw new DomainException("Stok {$product->name} tidak cukup (tersisa {$product->stock}).");
                }

                $subtotal = $product->price * $qty;
                $totalAmount += $subtotal;
                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ];
            }

            if ($lockedSantri->available_balance < $totalAmount) {
                throw new DomainException('Saldo tersedia santri tidak cukup untuk transaksi ini.');
            }

            $before = $lockedSantri->balance;
            $after = $before - $totalAmount;
            $lockedSantri->update(['balance' => $after]);

            $receiptNumber = 'POS-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));

            $posTx = PosTransaction::create([
                'receipt_number' => $receiptNumber,
                'santri_id' => $lockedSantri->id,
                'cashier_id' => $cashier->id,
                'total_amount' => $totalAmount,
                'santri_balance_before' => $before,
                'santri_balance_after' => $after,
                'notes' => $notes,
            ]);

            foreach ($preparedItems as $item) {
                /** @var Product $product */
                $product = $item['product'];
                $qty = $item['quantity'];
                $stockBefore = $product->stock;
                $stockAfter = $stockBefore - $qty;

                $product->update(['stock' => $stockAfter]);

                PosTransactionItem::create([
                    'pos_transaction_id' => $posTx->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_barcode' => $product->barcode,
                    'unit_price' => $product->price,
                    'quantity' => $qty,
                    'subtotal' => $item['subtotal'],
                ]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'out',
                    'quantity' => $qty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'notes' => "Penjualan POS {$receiptNumber}",
                    'created_by' => $cashier->id,
                ]);
            }

            WalletLedger::create([
                'ledger_scope' => WalletLedger::SCOPE_SANTRI,
                'santri_id' => $lockedSantri->id,
                'direction' => 'debit',
                'category' => 'belanja_koperasi',
                'amount' => $totalAmount,
                'balance_before' => $before,
                'balance_after' => $after,
                'reference_type' => PosTransaction::class,
                'reference_id' => $posTx->id,
                'description' => "Belanja koperasi ({$receiptNumber})",
                'created_by' => $cashier->id,
            ]);

            return $posTx->load('items', 'santri', 'cashier');
        });
    }
}
