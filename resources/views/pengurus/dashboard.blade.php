@extends('layouts.app')

@section('title', 'Pengurus Santri')
@section('page_title', 'Dashboard Pengurus Santri')
@section('page_subtitle', 'ACC pencairan e-wallet santri & kelola profil santri')

@section('content')
<!-- Antrean ACC Pencairan -->
<div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Status Pengajuan Pencairan</h3>
            <p class="text-xs text-slate-500">Kelola persetujuan dan lihat riwayat keputusan pencairan santri.</p>
        </div>
        <div class="flex items-center gap-1 rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Status pencairan">
            <button type="button" id="tab-pending" data-disbursement-tab="pending"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold bg-white text-emerald-800 shadow-sm cursor-pointer"
                role="tab" aria-selected="true" aria-controls="panel-pending">
                Menunggu ACC ({{ $pendingApprovals->count() }})
            </button>
            <button type="button" id="tab-history" data-disbursement-tab="history"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer"
                role="tab" aria-selected="false" aria-controls="panel-history">
                Riwayat Status ACC
            </button>
        </div>
    </div>

    <div id="panel-pending" data-disbursement-panel="pending" role="tabpanel" aria-labelledby="tab-pending">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 pr-3">Ref / Jenis</th>
                        <th class="py-2.5 pr-3">Santri</th>
                        <th class="py-2.5 pr-3">Tujuan E-Wallet</th>
                        <th class="py-2.5 pr-3">Nominal</th>
                        <th class="py-2.5 pr-3">Alasan</th>
                        <th class="py-2.5 text-right">Aksi ACC</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pendingApprovals as $req)
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="font-mono text-xs font-semibold">{{ $req->reference_code }}</div>
                                <div class="text-xs text-slate-500">{{ $req->request_type === 'scheduled' ? 'Terjadwal' : 'Di Luar Jadwal' }}</div>
                            </td>
                            <td class="py-3 pr-3">
                                <div class="font-semibold text-slate-900">{{ $req->santri->full_name }}</div>
                                <div class="text-xs text-slate-500">Saldo: Rp{{ number_format($req->santri->balance, 0, ',', '.') }}</div>
                            </td>
                            <td class="py-3 pr-3 text-xs">{{ $req->ewallet_provider }} • {{ $req->ewallet_number }}</td>
                            <td class="py-3 pr-3 font-bold text-emerald-700">Rp{{ number_format($req->amount, 0, ',', '.') }}</td>
                            <td class="py-3 pr-3 text-xs text-slate-600 max-w-xs">{{ $req->reason }}</td>
                            <td class="py-3 text-right">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <form action="{{ route('pengurus.disbursement.approve', $req) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold cursor-pointer">ACC Kirim</button>
                                    </form>
                                    <form action="{{ route('pengurus.disbursement.reject', $req) }}" method="POST" class="flex gap-1">
                                        @csrf
                                        <input type="text" name="note" value="Belum disetujui pengurus" required class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">Tolak</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-xs text-slate-400">Tidak ada pengajuan yang menunggu persetujuan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div id="panel-history" data-disbursement-panel="history" role="tabpanel" aria-labelledby="tab-history" class="hidden">
        <div id="disbursement-history-loading" class="py-8 text-center text-xs text-slate-400">Memuat riwayat status ACC...</div>
        <div id="disbursement-history-content"></div>
    </div>
</div>

<!-- Riwayat Pengisian Dana Wali -->
<div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Riwayat Pengisian Dana Wali Santri</h3>
            <p class="text-xs text-slate-500">Daftar setoran wali/donatur yang telah berhasil masuk ke saldo santri.</p>
        </div>
        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800">
            {{ $fundingHistory->count() }} transaksi
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2.5 pr-3">Tanggal / Referensi</th>
                    <th class="py-2.5 pr-3">Wali</th>
                    <th class="py-2.5 pr-3">Santri Penerima</th>
                    <th class="py-2.5 pr-3">Metode</th>
                    <th class="py-2.5 pr-3 text-right">Dana Masuk</th>
                    <th class="py-2.5 pr-3 text-right">Total Bayar</th>
                    <th class="py-2.5 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($fundingHistory as $tx)
                    <tr>
                        <td class="py-3 pr-3">
                            <div class="font-mono text-xs font-semibold">{{ $tx->reference_code }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $tx->paid_at ? $tx->paid_at->format('d/m/Y H:i') : $tx->created_at->format('d/m/Y H:i') }}
                            </div>
                        </td>
                        <td class="py-3 pr-3">
                            <div class="font-semibold text-slate-900">{{ $tx->donor_name ?: ($tx->donor->name ?? '-') }}</div>
                            @if($tx->notes)
                                <div class="text-xs text-slate-500 max-w-[180px] truncate" title="{{ $tx->notes }}">{{ $tx->notes }}</div>
                            @endif
                        </td>
                        <td class="py-3 pr-3">
                            <div class="font-semibold text-slate-900">{{ $tx->santri->full_name ?? '-' }}</div>
                            @if($tx->santri)
                                <div class="text-xs text-slate-500">NIS {{ $tx->santri->nis }}</div>
                            @endif
                        </td>
                        <td class="py-3 pr-3 text-xs text-slate-600">
                            {{ \App\Models\FundingTransaction::CHANNELS[$tx->payment_channel] ?? strtoupper($tx->payment_channel) }}
                        </td>
                        <td class="py-3 pr-3 text-right font-bold text-emerald-700">
                            Rp{{ number_format($tx->net_credited_amount, 0, ',', '.') }}
                        </td>
                        <td class="py-3 pr-3 text-right text-slate-700">
                            Rp{{ number_format($tx->total_paid_amount, 0, ',', '.') }}
                        </td>
                        <td class="py-3 text-right">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Berhasil</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-xs text-slate-400">
                            Belum ada riwayat pengisian dana dari wali santri.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Tambah Santri -->
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900 mb-4">Tambah Data Santri</h3>
        <form action="{{ route('pengurus.santri.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">NIS</label>
                <input type="text" name="nis" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Nama Lengkap Santri</label>
                <input type="text" name="full_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Kelas / Kamar</label>
                <input type="text" name="class_room" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Barcode Kartu (Opsional, auto jika kosong)</label>
                <input type="text" name="card_barcode" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">E-Wallet</label>
                    <select name="ewallet_provider" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="">-- Pilih --</option>
                        @foreach(\App\Models\SantriProfile::EWALLET_PROVIDERS as $prov)
                            <option value="{{ $prov }}">{{ $prov }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nomor E-Wallet</label>
                    <input type="text" name="ewallet_number" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tautkan Akun Wali</label>
                <select name="wali_user_id" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">-- Pilih Wali --</option>
                    @foreach($waliUsers as $w)
                        <option value="{{ $w->id }}">{{ $w->name }} ({{ $w->email }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tautkan Akun Santri</label>
                <select name="user_id" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">-- Pilih Akun Santri --</option>
                    @foreach($santriUsers as $su)
                        <option value="{{ $su->id }}">{{ $su->name }} ({{ $su->email }})</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer">
                Simpan Santri
            </button>
        </form>
    </div>

    <!-- Daftar Santri -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900 mb-4">Daftar Santri & Info E-Wallet</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Santri</th>
                        <th class="py-2 pr-3">Barcode Kartu</th>
                        <th class="py-2 pr-3">E-Wallet</th>
                        <th class="py-2 pr-3">Saldo Tersedia</th>
                        <th class="py-2">Wali</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($santris as $s)
                        <tr>
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-slate-900">{{ $s->full_name }}</div>
                                <div class="text-xs text-slate-500">NIS {{ $s->nis }} • {{ $s->class_room ?: '-' }}</div>
                            </td>
                            <td class="py-2.5 pr-3 font-mono text-xs">{{ $s->card_barcode }}</td>
                            <td class="py-2.5 pr-3 text-xs">{{ $s->ewallet_provider ? $s->ewallet_provider . ' (' . $s->ewallet_number . ')' : 'Belum diisi' }}</td>
                            <td class="py-2.5 pr-3 font-semibold text-emerald-700">Rp{{ number_format($s->available_balance, 0, ',', '.') }}</td>
                            <td class="py-2.5 text-xs text-slate-600">{{ $s->wali?->name ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@push('scripts')
<script>
    (function () {
        const tabs = document.querySelectorAll('[data-disbursement-tab]');
        const panels = document.querySelectorAll('[data-disbursement-panel]');
        const historyContent = document.getElementById('disbursement-history-content');
        const historyLoading = document.getElementById('disbursement-history-loading');
        let historyLoaded = false;

        async function loadHistory() {
            if (historyLoaded) return;

            historyLoading.classList.remove('hidden');
            try {
                const response = await fetch(@json(route('pengurus.disbursement.history')), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    throw new Error('Gagal memuat riwayat');
                }

                const data = await response.json();
                historyContent.innerHTML = data.html;
                historyLoaded = true;
            } catch (error) {
                historyContent.innerHTML = '<div class="py-6 text-center text-xs text-rose-600">Riwayat status ACC gagal dimuat. Silakan coba lagi.</div>';
            } finally {
                historyLoading.classList.add('hidden');
            }
        }

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const selected = tab.dataset.disbursementTab;

                tabs.forEach((item) => {
                    const active = item === tab;
                    item.setAttribute('aria-selected', active ? 'true' : 'false');
                    item.className = active
                        ? 'rounded-lg px-3 py-1.5 text-xs font-semibold bg-white text-emerald-800 shadow-sm cursor-pointer'
                        : 'rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer';
                });

                panels.forEach((panel) => {
                    panel.classList.toggle('hidden', panel.dataset.disbursementPanel !== selected);
                });

                if (selected === 'history') {
                    loadHistory();
                }
            });
        });
    })();
</script>
@endpush
@endsection
