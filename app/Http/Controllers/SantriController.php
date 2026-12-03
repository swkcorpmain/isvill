<?php

namespace App\Http\Controllers;

use App\Models\DisbursementRequest;
use App\Models\PosTransaction;
use App\Models\SantriProfile;
use App\Services\DisbursementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SantriController extends Controller
{
    public function __construct(protected DisbursementService $disbursementService) {}

    public function dashboard(): View
    {
        $user = Auth::user();
        $santri = $user->santriProfile;

        if (! $santri) {
            return view('santri.unlinked', ['user' => $user]);
        }

        $disbursements = DisbursementRequest::query()
            ->where('santri_id', $santri->id)
            ->latest()
            ->limit(20)
            ->get();

        $purchases = PosTransaction::query()
            ->with('items', 'cashier')
            ->where('santri_id', $santri->id)
            ->latest()
            ->limit(20)
            ->get();

        $ledgers = $santri->ledgers()->latest()->limit(20)->get();

        return view('santri.dashboard', [
            'user' => $user,
            'santri' => $santri,
            'disbursements' => $disbursements,
            'purchases' => $purchases,
            'ledgers' => $ledgers,
        ]);
    }

    public function updateEwallet(Request $request): RedirectResponse
    {
        $santri = Auth::user()->santriProfile;
        if (! $santri) {
            abort(404, 'Profil santri belum terhubung.');
        }

        $data = $request->validate([
            'ewallet_provider' => ['required', 'in:DANA,GOPAY,SHOPEEPAY'],
            'ewallet_number' => ['required', 'string', 'min:9', 'max:20'],
            'ewallet_account_name' => ['nullable', 'string', 'max:100'],
        ]);

        $santri->update($data);

        return back()->with('success', 'Data nomor e-wallet santri berhasil diperbarui.');
    }

    public function requestDisbursement(Request $request): RedirectResponse
    {
        $santri = Auth::user()->santriProfile;
        if (! $santri) {
            abort(404, 'Profil santri belum terhubung.');
        }

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:5000'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->disbursementService->createOnDemandRequest(
                $santri,
                (int) $data['amount'],
                Auth::user(),
                $data['reason']
            );
        } catch (DomainException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Pengajuan pencairan di luar jadwal berhasil dikirim dan menunggu ACC Pengurus Santri.');
    }
}
