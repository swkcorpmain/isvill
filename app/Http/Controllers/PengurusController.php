<?php

namespace App\Http\Controllers;

use App\Models\DisbursementRequest;
use App\Models\FundingTransaction;
use App\Models\SantriProfile;
use App\Models\User;
use App\Services\DisbursementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class PengurusController extends Controller
{
    public function __construct(protected DisbursementService $disbursementService) {}

    public function dashboard(): View
    {
        $pendingApprovals = DisbursementRequest::query()
            ->with('santri', 'requester')
            ->where('status', DisbursementRequest::STATUS_PENDING)
            ->latest()
            ->get();

        $recentDecisions = DisbursementRequest::query()
            ->with('santri', 'approver')
            ->where('status', '!=', DisbursementRequest::STATUS_PENDING)
            ->latest()
            ->limit(15)
            ->get();

        $santris = SantriProfile::query()
            ->with('wali', 'user')
            ->orderBy('full_name')
            ->get();

        $waliUsers = User::query()
            ->where('role', User::ROLE_WALI_DONATUR)
            ->orderBy('name')
            ->get();

        $santriUsers = User::query()
            ->where('role', User::ROLE_SANTRI)
            ->orderBy('name')
            ->get();

        $fundingHistory = FundingTransaction::query()
            ->with('donor', 'santri')
            ->where('target_type', FundingTransaction::TARGET_SANTRI)
            ->where('status', FundingTransaction::STATUS_PAID)
            ->latest('paid_at')
            ->limit(30)
            ->get();

        return view('pengurus.dashboard', [
            'pendingApprovals' => $pendingApprovals,
            'recentDecisions' => $recentDecisions,
            'santris' => $santris,
            'waliUsers' => $waliUsers,
            'santriUsers' => $santriUsers,
            'fundingHistory' => $fundingHistory,
        ]);
    }

    public function disbursementHistory(): JsonResponse
    {
        $history = DisbursementRequest::query()
            ->with('santri', 'approver', 'processor', 'requester')
            ->where('status', '!=', DisbursementRequest::STATUS_PENDING)
            ->latest('processed_at')
            ->latest('approved_at')
            ->latest()
            ->limit(30)
            ->get();

        $html = view('pengurus.partials.disbursement-history', [
            'recentDecisions' => $history,
        ])->render();

        return response()->json([
            'html' => $html,
            'count' => $history->count(),
        ]);
    }

    public function storeSantri(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nis' => ['required', 'string', 'max:40', 'unique:santri_profiles,nis'],
            'full_name' => ['required', 'string', 'max:120'],
            'class_room' => ['nullable', 'string', 'max:80'],
            'card_barcode' => ['nullable', 'string', 'max:60', 'unique:santri_profiles,card_barcode'],
            'ewallet_provider' => ['nullable', 'in:DANA,GOPAY,SHOPEEPAY'],
            'ewallet_number' => ['nullable', 'string', 'max:30'],
            'ewallet_account_name' => ['nullable', 'string', 'max:100'],
            'wali_user_id' => ['nullable', 'exists:users,id'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);

        $data['card_barcode'] = $data['card_barcode'] ?: 'SNT-' . strtoupper(Str::random(8));

        SantriProfile::create($data);

        return back()->with('success', 'Data santri baru berhasil ditambahkan.');
    }

    public function updateSantri(Request $request, SantriProfile $santri): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'class_room' => ['nullable', 'string', 'max:80'],
            'ewallet_provider' => ['nullable', 'in:DANA,GOPAY,SHOPEEPAY'],
            'ewallet_number' => ['nullable', 'string', 'max:30'],
            'ewallet_account_name' => ['nullable', 'string', 'max:100'],
            'wali_user_id' => ['nullable', 'exists:users,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $santri->update($data);

        return back()->with('success', "Profil {$santri->full_name} berhasil diperbarui.");
    }

    public function approveDisbursement(DisbursementRequest $disbursement): RedirectResponse
    {
        try {
            $this->disbursementService->approve($disbursement, Auth::user());
        } catch (DomainException $e) {
            return back()->withErrors(['disbursement' => $e->getMessage()]);
        }

        return back()->with('success', "Pengajuan {$disbursement->reference_code} berhasil di-ACC dan diteruskan ke Admin Keuangan.");
    }

    public function rejectDisbursement(Request $request, DisbursementRequest $disbursement): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->disbursementService->reject($disbursement, Auth::user(), $data['note']);
        } catch (DomainException $e) {
            return back()->withErrors(['disbursement' => $e->getMessage()]);
        }

        return back()->with('success', "Pengajuan {$disbursement->reference_code} ditolak dan saldo santri dilepaskan.");
    }
}
