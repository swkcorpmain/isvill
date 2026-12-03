<?php

namespace App\Http\Controllers;

use App\Models\CooperativeSetting;
use App\Models\DisbursementRequest;
use App\Models\DisbursementSchedule;
use App\Models\FundingTransaction;
use App\Models\PosTransaction;
use App\Models\SantriProfile;
use App\Models\WalletLedger;
use App\Services\DisbursementService;
use App\Services\WalletService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminKeuanganController extends Controller
{
    public function __construct(
        protected WalletService $walletService,
        protected DisbursementService $disbursementService
    ) {}

    public function dashboard(): View
    {
        $setting = CooperativeSetting::current();
        $totalSantriBalance = (int) SantriProfile::query()->sum('balance');
        $totalHeldBalance = (int) SantriProfile::query()->sum('held_balance');

        $approvedQueue = DisbursementRequest::query()
            ->with('santri', 'approver')
            ->where('status', DisbursementRequest::STATUS_APPROVED)
            ->latest()
            ->get();

        $disbursementHistory = DisbursementRequest::query()
            ->with('santri', 'processor')
            ->whereIn('status', [
                DisbursementRequest::STATUS_COMPLETED,
                DisbursementRequest::STATUS_PROCESSING,
                DisbursementRequest::STATUS_FAILED,
                DisbursementRequest::STATUS_REJECTED,
            ])
            ->latest()
            ->limit(20)
            ->get();

        $recentFundings = FundingTransaction::query()
            ->with('santri')
            ->latest()
            ->limit(15)
            ->get();

        $recentLedgers = WalletLedger::query()
            ->with('santri', 'creator')
            ->latest()
            ->limit(20)
            ->get();

        $schedules = DisbursementSchedule::query()->latest()->get();
        $santris = SantriProfile::query()->where('is_active', true)->orderBy('full_name')->get();
        $posRevenueToday = (int) PosTransaction::query()->whereDate('created_at', today())->sum('total_amount');

        return view('admin.dashboard', [
            'setting' => $setting,
            'totalSantriBalance' => $totalSantriBalance,
            'totalHeldBalance' => $totalHeldBalance,
            'approvedQueue' => $approvedQueue,
            'disbursementHistory' => $disbursementHistory,
            'recentFundings' => $recentFundings,
            'recentLedgers' => $recentLedgers,
            'schedules' => $schedules,
            'santris' => $santris,
            'posRevenueToday' => $posRevenueToday,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'foundation_name' => ['required', 'string', 'max:120'],
            'admin_fee_type' => ['required', 'in:fixed,percentage'],
            'admin_fee_value' => ['required', 'numeric', 'min:0'],
            'admin_fee_bearer' => ['required', 'in:sender,deduct_from_amount'],
            'disbursement_mode' => ['required', 'in:manual,flip_api'],
            'flip_environment' => ['required', 'in:sandbox,production'],
        ]);

        CooperativeSetting::current()->update($data);

        return back()->with('success', 'Pengaturan biaya admin dan mode penyaluran berhasil disimpan.');
    }

    public function allocateCommonPool(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'santri_id' => ['required', 'exists:santri_profiles,id'],
            'amount' => ['required', 'integer', 'min:1000'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $santri = SantriProfile::findOrFail($data['santri_id']);

        try {
            $this->walletService->allocateCommonPoolToSantri(
                $santri,
                (int) $data['amount'],
                Auth::user(),
                $data['note'] ?: 'Alokasi Donasi Umum'
            );
        } catch (DomainException $e) {
            return back()->withErrors(['allocation' => $e->getMessage()]);
        }

        return back()->with('success', "Dana donasi umum berhasil dialokasikan ke {$santri->full_name}.");
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'funding_source' => ['required', 'in:santri_balance,common_pool'],
            'amount_per_santri' => ['required', 'integer', 'min:5000'],
            'schedule_days' => ['nullable', 'string', 'max:100'],
        ]);

        $days = collect(explode(',', (string) ($data['schedule_days'] ?? '')))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($d) => $d >= 1 && $d <= 31)
            ->values()
            ->all();

        DisbursementSchedule::create([
            'title' => $data['title'],
            'funding_source' => $data['funding_source'],
            'amount_per_santri' => (int) $data['amount_per_santri'],
            'schedule_days' => $days,
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Jadwal penyaluran berkala berhasil dibuat.');
    }

    public function runSchedule(DisbursementSchedule $schedule): RedirectResponse
    {
        $summary = $this->disbursementService->runSchedule($schedule, Auth::user());

        return back()->with(
            'success',
            "Penyaluran '{$schedule->title}' dijalankan: {$summary['created']} pengajuan dibuat, "
            . "{$summary['skipped_insufficient_balance']} dilewati (saldo kurang), "
            . "{$summary['skipped_no_ewallet']} dilewati (belum isi e-wallet)."
        );
    }

    public function executeFlip(DisbursementRequest $disbursement): RedirectResponse
    {
        try {
            $result = $this->disbursementService->executeViaFlip($disbursement, Auth::user());
        } catch (DomainException $e) {
            return back()->withErrors(['disbursement' => $e->getMessage()]);
        }

        return back()->with('success', "Pencairan {$result->reference_code} diproses via Flip Business (status: {$result->status}).");
    }

    public function executeManual(Request $request, DisbursementRequest $disbursement): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store('disbursement-proofs', 'public')
            : null;

        try {
            $result = $this->disbursementService->executeManual(
                $disbursement,
                Auth::user(),
                $proofPath,
                $data['note'] ?? 'Transfer manual e-wallet'
            );
        } catch (DomainException $e) {
            return back()->withErrors(['disbursement' => $e->getMessage()]);
        }

        return back()->with('success', "Pencairan manual {$result->reference_code} selesai dicatat dan saldo santri terpotong.");
    }
}
