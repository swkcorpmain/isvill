@extends('layouts.app')

@section('title', 'Dompet Santri')
@section('page_title', 'Dompet & Riwayat Santri')
@section('page_subtitle', $santri->full_name . ' • NIS ' . $santri->nis)

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs text-slate-500">Saldo Tersedia (Bisa Dipakai)</p>
        <p class="text-2xl font-bold text-emerald-700 mt-1">Rp{{ number_format($santri->available_balance, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs text-slate-500">Saldo Tertahan (Menunggu ACC/Kirim)</p>
        <p class="text-2xl font-bold text-amber-600 mt-1">Rp{{ number_format($santri->held_balance, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs text-slate-500">E-Wallet Terdaftar</p>
        <p class="text-lg font-bold text-slate-900 mt-1">{{ $santri->ewallet_provider ?: 'Belum Diatur' }}</p>
        <p class="text-xs text-slate-500">{{ $santri->ewallet_number ?: '-' }}</p>
    </div>
    <div class="bg-emerald-900 text-white rounded-2xl p-5 shadow-sm">
        <p class="text-xs text-emerald-200">Kode Barcode Kartu Koperasi</p>
        <p class="text-lg font-mono font-bold tracking-wider mt-1">{{ $santri->card_barcode }}</p>
        <p class="text-[11px] text-emerald-200 mt-1">Tunjukkan di kasir koperasi</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Pengaturan E-Wallet + Ajukan Pencairan Di Luar Jadwal -->
    <div class="lg:col-span-5 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
            <h3 class="text-base font-bold text-slate-900">Ajukan Pencairan ke E-Wallet (Di Luar Jadwal)</h3>
            <p class="text-xs text-slate-500 mt-0.5">Pengajuan akan diperiksa dan di-ACC oleh Pengurus Santri terlebih dahulu.</p>

            <form action="{{ route('santri.disbursement.request') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nominal Pencairan (Rp)</label>
                    <input type="number" name="amount" min="5000" max="{{ $santri->available_balance }}" value="{{ old('amount', 25000) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    <p class="text-xs text-slate-500 mt-1">Maksimal: Rp{{ number_format($santri->available_balance, 0, ',', '.') }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Keperluan / Alasan</label>
                    <input type="text" name="reason" value="{{ old('reason') }}" placeholder="Contoh: Beli kitab / kebutuhan mendadak" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <button type="submit" @disabled($santri->available_balance < 5000 || !$santri->hasEwalletConfigured()) class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:bg-slate-300 text-white font-semibold text-sm transition cursor-pointer">
                    Ajukan Pencairan Sekarang
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
            <h3 class="text-base font-bold text-slate-900">Nomor E-Wallet Pribadi</h3>
            <form action="{{ route('santri.ewallet.update') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Provider E-Wallet</label>
                    <select name="ewallet_provider" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        @foreach(\App\Models\SantriProfile::EWALLET_PROVIDERS as $prov)
                            <option value="{{ $prov }}" @selected($santri->ewallet_provider === $prov)>{{ $prov }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nomor HP E-Wallet</label>
                    <input type="text" name="ewallet_number" value="{{ old('ewallet_number', $santri->ewallet_number) }}" required placeholder="0812xxxxxxxx" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Pemilik Akun</label>
                    <input type="text" name="ewallet_account_name" value="{{ old('ewallet_account_name', $santri->ewallet_account_name ?? $santri->full_name) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <button type="submit" class="w-full py-2 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold text-sm transition cursor-pointer">
                    Simpan E-Wallet
                </button>
            </form>
        </div>
    </div>

    <!-- Riwayat Pencairan & Belanja Koperasi -->
    <div class="lg:col-span-7 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
            <h3 class="text-base font-bold text-slate-900 mb-3">Riwayat Pencairan ke E-Wallet</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2 pr-3">Kode</th>
                            <th class="py-2 pr-3">Jenis</th>
                            <th class="py-2 pr-3">Tujuan</th>
                            <th class="py-2 pr-3">Nominal</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($disbursements as $d)
                            <tr>
                                <td class="py-2.5 pr-3 font-mono text-xs">{{ $d->reference_code }}</td>
                                <td class="py-2.5 pr-3 text-xs">{{ $d->request_type === 'scheduled' ? 'Terjadwal' : 'Di Luar Jadwal' }}</td>
                                <td class="py-2.5 pr-3 text-xs">{{ $d->ewallet_provider }} ({{ $d->ewallet_number }})</td>
                                <td class="py-2.5 pr-3 font-semibold">Rp{{ number_format($d->amount, 0, ',', '.') }}</td>
                                <td class="py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold
                                        {{ $d->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($d->status === 'rejected' || $d->status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ strtoupper(str_replace('_', ' ', $d->status)) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-5 text-center text-xs text-slate-400">Belum ada riwayat pencairan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
            <h3 class="text-base font-bold text-slate-900 mb-3">Riwayat Belanja di Koperasi</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2 pr-3">No. Struk</th>
                            <th class="py-2 pr-3">Tanggal</th>
                            <th class="py-2 pr-3">Rincian Item</th>
                            <th class="py-2 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($purchases as $p)
                            <tr>
                                <td class="py-2.5 pr-3 font-mono text-xs">{{ $p->receipt_number }}</td>
                                <td class="py-2.5 pr-3 text-xs text-slate-500">{{ $p->created_at->format('d M Y H:i') }}</td>
                                <td class="py-2.5 pr-3 text-xs">
                                    @foreach($p->items as $item)
                                        <span class="inline-block bg-slate-100 rounded px-1.5 py-0.5 mr-1 mb-1">{{ $item->product_name }} x{{ $item->quantity }}</span>
                                    @endforeach
                                </td>
                                <td class="py-2.5 text-right font-semibold text-rose-700">-Rp{{ number_format($p->total_amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-5 text-center text-xs text-slate-400">Belum ada riwayat belanja di koperasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
