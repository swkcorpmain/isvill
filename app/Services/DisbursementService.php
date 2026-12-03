<?php

namespace App\Services;

use App\Models\CooperativeSetting;
use App\Models\DisbursementRequest;
use App\Models\DisbursementSchedule;
use App\Models\SantriProfile;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class DisbursementService
{
    public function __construct(
        protected WalletService $walletService,
        protected FlipGatewayService $flipGateway
    ) {}

    public function createOnDemandRequest(SantriProfile $santri, int $amount, User $actor, ?string $reason = null): DisbursementRequest
    {
        if (! $santri->hasEwalletConfigured()) {
            throw new DomainException('Nomor e-wallet santri belum diatur. Silakan lengkapi profil e-wallet terlebih dahulu.');
        }

        return DB::transaction(function () use ($santri, $amount, $actor, $reason) {
            $this->walletService->holdForDisbursement($santri, $amount);

            return DisbursementRequest::create([
                'reference_code' => 'DISB-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                'santri_id' => $santri->id,
                'request_type' => DisbursementRequest::TYPE_ON_DEMAND,
                'funding_source' => DisbursementRequest::SOURCE_SANTRI,
                'ewallet_provider' => $santri->ewallet_provider,
                'ewallet_number' => $santri->ewallet_number,
                'amount' => $amount,
                'status' => DisbursementRequest::STATUS_PENDING,
                'requested_by' => $actor->id,
                'reason' => $reason ?: 'Pengajuan pencairan di luar jadwal',
            ]);
        });
    }

    public function approve(DisbursementRequest $request, User $approver): DisbursementRequest
    {
        if ($request->status !== DisbursementRequest::STATUS_PENDING) {
            throw new DomainException('Hanya pengajuan berstatus menunggu ACC yang dapat disetujui.');
        }

        $request->update([
            'status' => DisbursementRequest::STATUS_APPROVED,
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        return $request->fresh();
    }

    public function reject(DisbursementRequest $request, User $actor, string $note): DisbursementRequest
    {
        if (! in_array($request->status, [DisbursementRequest::STATUS_PENDING, DisbursementRequest::STATUS_APPROVED], true)) {
            throw new DomainException('Pengajuan ini sudah diproses atau tidak dapat ditolak.');
        }

        return DB::transaction(function () use ($request, $actor, $note) {
            if ($request->funding_source === DisbursementRequest::SOURCE_SANTRI) {
                $this->walletService->releaseHold($request->santri, $request->amount);
            }

            $request->update([
                'status' => DisbursementRequest::STATUS_REJECTED,
                'processed_by' => $actor->id,
                'processed_at' => now(),
                'rejection_or_failure_note' => $note,
            ]);

            return $request->fresh();
        });
    }

    public function executeManual(DisbursementRequest $request, User $admin, ?string $proofPath = null, ?string $note = null): DisbursementRequest
    {
        if ($request->status !== DisbursementRequest::STATUS_APPROVED) {
            throw new DomainException('Pengajuan harus disetujui (ACC) oleh Pengurus Santri terlebih dahulu sebelum dikirim.');
        }

        return DB::transaction(function () use ($request, $admin, $proofPath, $note) {
            $locked = DisbursementRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== DisbursementRequest::STATUS_APPROVED) {
                throw new DomainException('Status pengajuan sudah berubah.');
            }

            $this->walletService->finalizeDisbursementDebit($locked, $admin);

            $locked->update([
                'status' => DisbursementRequest::STATUS_COMPLETED,
                'execution_method' => DisbursementRequest::METHOD_MANUAL,
                'processed_by' => $admin->id,
                'processed_at' => now(),
                'manual_proof_path' => $proofPath,
                'rejection_or_failure_note' => $note,
            ]);

            return $locked->fresh();
        });
    }

    public function executeViaFlip(DisbursementRequest $request, User $admin): DisbursementRequest
    {
        if ($request->status !== DisbursementRequest::STATUS_APPROVED) {
            throw new DomainException('Pengajuan harus disetujui (ACC) terlebih dahulu sebelum dikirim via Flip.');
        }

        try {
            $result = $this->flipGateway->createEwalletDisbursement($request);

            return DB::transaction(function () use ($request, $admin, $result) {
                $locked = DisbursementRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

                if ($result['status'] === 'DONE') {
                    $this->walletService->finalizeDisbursementDebit($locked, $admin);
                    $status = DisbursementRequest::STATUS_COMPLETED;
                } else {
                    $status = DisbursementRequest::STATUS_PROCESSING;
                }

                $locked->update([
                    'status' => $status,
                    'execution_method' => DisbursementRequest::METHOD_FLIP,
                    'flip_disbursement_id' => $result['disbursement_id'],
                    'processed_by' => $admin->id,
                    'processed_at' => now(),
                ]);

                return $locked->fresh();
            });
        } catch (Throwable $e) {
            if ($request->funding_source === DisbursementRequest::SOURCE_SANTRI) {
                $this->walletService->releaseHold($request->santri, $request->amount);
            }

            $request->update([
                'status' => DisbursementRequest::STATUS_FAILED,
                'execution_method' => DisbursementRequest::METHOD_FLIP,
                'processed_by' => $admin->id,
                'processed_at' => now(),
                'rejection_or_failure_note' => $e->getMessage(),
            ]);

            throw new DomainException('Eksekusi Flip gagal: ' . $e->getMessage());
        }
    }

    /**
     * Run a disbursement schedule for all active santri with configured e-wallets.
     * Santri with insufficient balance are skipped (never overdrawn).
     *
     * @return array{created:int,skipped_insufficient_balance:int,skipped_no_ewallet:int}
     */
    public function runSchedule(DisbursementSchedule $schedule, User $admin): array
    {
        $created = 0;
        $skippedBalance = 0;
        $skippedEwallet = 0;

        $santris = SantriProfile::query()->where('is_active', true)->orderBy('id')->get();
        $setting = CooperativeSetting::current();
        $remainingPool = $setting->common_pool_balance;

        foreach ($santris as $santri) {
            if (! $santri->hasEwalletConfigured()) {
                $skippedEwallet++;
                continue;
            }

            if ($schedule->funding_source === DisbursementSchedule::SOURCE_COMMON) {
                if ($remainingPool < $schedule->amount_per_santri) {
                    $skippedBalance++;
                    continue;
                }
                $remainingPool -= $schedule->amount_per_santri;
            } else {
                if ($santri->available_balance < $schedule->amount_per_santri) {
                    $skippedBalance++;
                    continue;
                }
            }

            DB::transaction(function () use ($santri, $schedule, $admin, &$created) {
                if ($schedule->funding_source === DisbursementSchedule::SOURCE_SANTRI) {
                    $this->walletService->holdForDisbursement($santri, $schedule->amount_per_santri);
                }

                DisbursementRequest::create([
                    'reference_code' => 'SCH-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                    'santri_id' => $santri->id,
                    'schedule_id' => $schedule->id,
                    'request_type' => DisbursementRequest::TYPE_SCHEDULED,
                    'funding_source' => $schedule->funding_source,
                    'ewallet_provider' => $santri->ewallet_provider,
                    'ewallet_number' => $santri->ewallet_number,
                    'amount' => $schedule->amount_per_santri,
                    'status' => DisbursementRequest::STATUS_PENDING,
                    'requested_by' => $admin->id,
                    'reason' => "Penyaluran berkala: {$schedule->title}",
                ]);

                $created++;
            });
        }

        $schedule->update(['last_run_at' => now()]);

        return [
            'created' => $created,
            'skipped_insufficient_balance' => $skippedBalance,
            'skipped_no_ewallet' => $skippedEwallet,
        ];
    }
}
