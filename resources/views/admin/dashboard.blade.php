@extends('layouts.app')

@section('title', 'Admin Keuangan')
@section('page_title', 'Dashboard Admin Keuangan')
@section('page_subtitle', 'Kontrol biaya admin, kas donasi umum, penyaluran Flip & manual, serta laporan')

@section('content')
<!-- KPI Summary -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs text-slate-500">Kas Donasi Umum</p>
        <p class="text-2xl font-bold text-emerald-700 mt-1">Rp{{ number_format($setting->common_pool_balance, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs text-slate-500">Total Saldo Semua Santri</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">Rp{{ number_format($totalSantriBalance, 0, ',', '.') }}</p>
        <p class="text-xs text-amber-600 mt-0.5">Tertahan: Rp{{ number_format($totalHeldBalance, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs text-slate-500">Pendapatan Biaya Admin</p>
        <p class="text-2xl font-bold text-indigo-700 mt-1">Rp{{ number_format($setting->admin_fee_revenue, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <p class="text-xs text-slate-500">Omzet POS Koperasi Hari Ini</p>
        <p class="text-2xl font-bold text-teal-700 mt-1">Rp{{ number_format($posRevenueToday, 0, ',', '.') }}</p>
    </div>
</div>

<!-- Antrean Pencairan Siap Kirim (Sudah ACC Pengurus) -->
<div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Antrean Pencairan Siap Kirim ({{ $approvedQueue->count() }})</h3>
            <p class="text-xs text-slate-500">Sudah di-ACC Pengurus Santri. Eksekusi via Flip Business API atau Transfer Manual.</p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $setting->disbursement_mode === 'flip_api' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-800' }}">
            Mode Default: {{ $setting->disbursement_mode === 'flip_api' ? 'Flip Business API' : 'Kirim Manual' }}
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2.5 pr-3">Ref</th>
                    <th class="py-2.5 pr-3">Santri</th>
                    <th class="py-2.5 pr-3">E-Wallet Tujuan</th>
                    <th class="py-2.5 pr-3">Sumber</th>
                    <th class="py-2.5 pr-3">Nominal</th>
                    <th class="py-2.5 text-right">Eksekusi Kirim</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($approvedQueue as $item)
                    <tr>
                        <td class="py-3 pr-3 font-mono text-xs">{{ $item->reference_code }}</td>
                        <td class="py-3 pr-3">
                            <div class="font-semibold text-slate-900">{{ $item->santri->full_name }}</div>
                            <div class="text-xs text-slate-500">ACC: {{ $item->approver?->name ?? '-' }}</div>
                        </td>
                        <td class="py-3 pr-3 text-xs">{{ $item->ewallet_provider }} • {{ $item->ewallet_number }}</td>
                        <td class="py-3 pr-3 text-xs">{{ $item->funding_source === 'common_pool' ? 'Donasi Umum' : 'Saldo Santri' }}</td>
                        <td class="py-3 pr-3 font-bold text-emerald-700">Rp{{ number_format($item->amount, 0, ',', '.') }}</td>
                        <td class="py-3 text-right">
                            <div class="flex flex-wrap justify-end items-center gap-2">
                                <form action="{{ route('admin.disbursement.flip', $item) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer">
                                        Kirim via Flip
                                    </button>
                                </form>
                                <form action="{{ route('admin.disbursement.manual', $item) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="note" placeholder="Ref transfer" class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <input type="file" name="proof" class="w-36 text-[11px] text-slate-500">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold cursor-pointer">
                                        Selesai Manual
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-xs text-slate-400">Belum ada antrean siap kirim.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Pengaturan Biaya Admin & Mode Flip -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900 mb-4">Pengaturan Yayasan & Biaya Admin</h3>
        <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-3.5 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Nama Yayasan / Koperasi</label>
                <input type="text" name="foundation_name" value="{{ $setting->foundation_name }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tipe Biaya Admin</label>
                    <select name="admin_fee_type" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="fixed" @selected($setting->admin_fee_type === 'fixed')>Nominal Tetap (Rp)</option>
                        <option value="percentage" @selected($setting->admin_fee_type === 'percentage')>Persentase (%)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nilai Charge (Start Rp2.500)</label>
                    <input type="number" step="0.01" min="0" name="admin_fee_value" value="{{ $setting->admin_fee_value }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Penanggung Biaya Admin</label>
                <select name="admin_fee_bearer" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <option value="sender" @selected($setting->admin_fee_bearer === 'sender')>Ditambahkan ke tagihan Wali/Donatur</option>
                    <option value="deduct_from_amount" @selected($setting->admin_fee_bearer === 'deduct_from_amount')>Dipotong dari nominal masuk</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Metode Penyaluran</label>
                    <select name="disbursement_mode" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="manual" @selected($setting->disbursement_mode === 'manual')>Manual ke E-Wallet</option>
                        <option value="flip_api" @selected($setting->disbursement_mode === 'flip_api')>Flip Business API</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Environment Flip</label>
                    <select name="flip_environment" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="sandbox" @selected($setting->flip_environment === 'sandbox')>Sandbox</option>
                        <option value="production" @selected($setting->flip_environment === 'production')>Production</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer">
                Simpan Pengaturan
            </button>
        </form>
    </div>

    <!-- Alokasi Donasi Umum + Penyaluran Berkala -->
    <div class="lg:col-span-7 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
            <h3 class="text-base font-bold text-slate-900 mb-3">Alokasikan Kas Donasi Umum ke Santri</h3>
            <form action="{{ route('admin.pool.allocate') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                @csrf
                <select name="santri_id" required class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">-- Pilih Santri --</option>
                    @foreach($santris as $s)
                        <option value="{{ $s->id }}">{{ $s->full_name }} (Rp{{ number_format($s->balance, 0, ',', '.') }})</option>
                    @endforeach
                </select>
                <input type="number" name="amount" min="1000" step="1000" placeholder="Nominal (Rp)" required class="rounded-xl border border-slate-300 px-3 py-2">
                <button type="submit" class="py-2 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer">
                    Salurkan ke Dompet Santri
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-slate-900">Jadwal Penyaluran Berkala ke E-Wallet</h3>
            <p class="text-xs text-slate-500">Bisa dijalankan kapan saja. Santri dengan saldo kurang otomatis dilewati.</p>

            <form action="{{ route('admin.schedules.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 text-sm">
                @csrf
                <input type="text" name="title" placeholder="Nama jadwal (mis: Uang Saku)" required class="rounded-xl border border-slate-300 px-3 py-2">
                <select name="funding_source" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="santri_balance">Saldo Santri</option>
                    <option value="common_pool">Kas Donasi Umum</option>
                </select>
                <input type="number" name="amount_per_santri" min="5000" step="1000" placeholder="Nominal/santri" required class="rounded-xl border border-slate-300 px-3 py-2">
                <button type="submit" class="py-2 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold cursor-pointer">
                    + Buat Jadwal
                </button>
            </form>

            <div class="space-y-2">
                @forelse($schedules as $sch)
                    <div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $sch->title }}</div>
                            <div class="text-slate-500">
                                Sumber: {{ $sch->funding_source === 'common_pool' ? 'Kas Donasi Umum' : 'Saldo Santri' }} •
                                Nominal: Rp{{ number_format($sch->amount_per_santri, 0, ',', '.') }} •
                                Terakhir jalan: {{ $sch->last_run_at ? $sch->last_run_at->format('d M Y H:i') : 'Belum pernah' }}
                            </div>
                        </div>
                        <form action="{{ route('admin.schedules.run', $sch) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer">
                                Jalankan Sekarang
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada jadwal penyaluran.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Riwayat Mutasi Ledger Terbaru -->
<div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
    <h3 class="text-base font-bold text-slate-900 mb-3">Buku Besar Mutasi Keuangan (Ledger Terbaru)</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-xs sm:text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Waktu</th>
                    <th class="py-2 pr-3">Cakupan</th>
                    <th class="py-2 pr-3">Santri</th>
                    <th class="py-2 pr-3">Keterangan</th>
                    <th class="py-2 pr-3">Nominal</th>
                    <th class="py-2 text-right">Saldo Akhir</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($recentLedgers as $l)
                    <tr>
                        <td class="py-2 pr-3 text-xs text-slate-500">{{ $l->created_at->format('d/m H:i') }}</td>
                        <td class="py-2 pr-3 text-xs font-semibold">{{ $l->ledger_scope === 'common_pool' ? 'Kas Umum' : 'Dompet Santri' }}</td>
                        <td class="py-2 pr-3 text-xs">{{ $l->santri?->full_name ?? '-' }}</td>
                        <td class="py-2 pr-3 text-xs text-slate-700">{{ $l->description }}</td>
                        <td class="py-2 pr-3 font-semibold {{ $l->direction === 'credit' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $l->direction === 'credit' ? '+' : '-' }}Rp{{ number_format($l->amount, 0, ',', '.') }}
                        </td>
                        <td class="py-2 text-right font-semibold">Rp{{ number_format($l->balance_after, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-5 text-center text-xs text-slate-400">Belum ada mutasi tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
