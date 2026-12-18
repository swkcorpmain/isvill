@extends('layouts.app')

@section('title', 'Portal Wali & Donatur')
@section('page_title', 'Portal Donatur & Wali Santri')
@section('page_subtitle', 'Kirim titipan santri atau donasi umum via QRIS & Virtual Account')

@section('content')
@if($anakAsuh->isNotEmpty())
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($anakAsuh as $anak)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full">NIS {{ $anak->nis }}</span>
                    <h3 class="text-base font-bold text-slate-900 mt-2">{{ $anak->full_name }}</h3>
                    <p class="text-xs text-slate-500">{{ $anak->class_room ?: 'Kelas belum diatur' }}</p>
                </div>
                <span class="text-xs text-slate-400 font-mono">{{ $anak->card_barcode }}</span>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-2 gap-2 text-xs">
                <div>
                    <span class="text-slate-500 block">Saldo Tersedia</span>
                    <span class="text-base font-bold text-emerald-700">Rp{{ number_format($anak->available_balance, 0, ',', '.') }}</span>
                </div>
                <div class="text-right">
                    <span class="text-slate-500 block">E-Wallet Tujuan</span>
                    <span class="font-semibold text-slate-800">{{ $anak->ewallet_provider ? $anak->ewallet_provider . ' (' . $anak->ewallet_number . ')' : 'Belum diatur' }}</span>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Form Kirim Uang -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900">Kirim Dana via QRIS / VA</h3>
        <p class="text-xs text-slate-500 mt-0.5">
            Biaya mengikuti acuan tarif ESPAY per channel ditambah markup {{ number_format($setting->platform_fee_percentage, 2, ',', '.') }}%.
            {{ $setting->admin_fee_bearer === 'sender' ? 'Biaya ditambahkan ke tagihan.' : 'Biaya dipotong dari nominal.' }}
        </p>

        <form action="{{ route('wali.funding.store') }}" method="POST" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Setoran</label>
                <select id="target-type" name="target_type" onchange="toggleSantriSelect()" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    <option value="santri_deposit" @selected(old('target_type') === 'santri_deposit')>Titipan Saldo Santri</option>
                    <option value="common_donation" @selected(old('target_type') === 'common_donation')>Donasi Umum Yayasan</option>
                </select>
            </div>

            <div id="santri-select-wrap">
                <label class="block text-sm font-medium text-slate-700 mb-1">Pilih Santri Penerima</label>
                <select name="santri_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    <option value="">-- Pilih Santri --</option>
                    @foreach($allSantris as $s)
                        <option value="{{ $s->id }}" @selected(old('santri_id') == $s->id)>{{ $s->full_name }} ({{ $s->nis }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nominal (Rp)</label>
                <input id="base-amount-input" type="number" name="base_amount" min="5000" step="1000" value="{{ old('base_amount', 100000) }}" oninput="recalcFee()" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Metode Pembayaran</label>
                <select name="payment_channel" onchange="recalcFee()" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    @foreach(\App\Models\FundingTransaction::CHANNELS as $key => $label)
                        <option value="{{ $key }}" @selected(old('payment_channel') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Catatan (Opsional)</label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Uang saku bulan ini" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-xs space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-slate-600">Biaya channel (acuan ESPAY)</span>
                    <span id="preview-gateway-fee" class="font-semibold">Rp0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Markup transaksi ({{ number_format($setting->platform_fee_percentage, 2, ',', '.') }}%)</span>
                    <span id="preview-platform-fee" class="font-semibold">Rp0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Total biaya</span>
                    <span id="preview-fee" class="font-semibold">Rp0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Masuk ke Saldo</span>
                    <span id="preview-net" class="font-semibold text-emerald-700">Rp0</span>
                </div>
                <div class="flex justify-between pt-1.5 border-t border-slate-200 text-sm font-bold">
                    <span>Total Bayar</span>
                    <span id="preview-total">Rp0</span>
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm transition cursor-pointer">
                Buat Tagihan QRIS / VA
            </button>
        </form>
    </div>

    <!-- Riwayat Setoran & Aktivitas Anak -->
    <div class="lg:col-span-7 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
            <h3 class="text-base font-bold text-slate-900 mb-4">Riwayat Kiriman Dana Anda</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 pr-3">Referensi</th>
                            <th class="py-2.5 pr-3">Tujuan</th>
                            <th class="py-2.5 pr-3">Total Bayar</th>
                            <th class="py-2.5 pr-3">Status</th>
                            <th class="py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($myFundings as $tx)
                            <tr>
                                <td class="py-2.5 pr-3 font-mono text-xs">{{ $tx->reference_code }}</td>
                                <td class="py-2.5 pr-3">{{ $tx->santri ? $tx->santri->full_name : 'Donasi Umum' }}</td>
                                <td class="py-2.5 pr-3 font-semibold">Rp{{ number_format($tx->total_paid_amount, 0, ',', '.') }}</td>
                                <td class="py-2.5 pr-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $tx->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ strtoupper($tx->status) }}
                                    </span>
                                </td>
                                <td class="py-2.5 text-right">
                                    <a href="{{ route('payment.checkout', $tx->reference_code) }}" class="text-emerald-700 font-semibold hover:underline text-xs">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400 text-xs">Belum ada transaksi pengiriman dana.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($anakDisbursements->isNotEmpty() || $anakPurchases->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-slate-900">Aktivitas Penyaluran & Belanja Anak Asuh</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <div class="border border-slate-100 rounded-xl p-3.5">
                    <h4 class="font-bold text-slate-700 mb-2">Penyaluran E-Wallet Terakhir</h4>
                    <div class="space-y-2">
                        @forelse($anakDisbursements as $d)
                            <div class="flex justify-between items-center border-b border-slate-100 pb-1.5">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $d->santri->full_name }}</p>
                                    <p class="text-slate-500">{{ $d->ewallet_provider }} • {{ strtoupper($d->status) }}</p>
                                </div>
                                <span class="font-bold">Rp{{ number_format($d->amount, 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <p class="text-slate-400">Belum ada pencairan.</p>
                        @endforelse
                    </div>
                </div>
                <div class="border border-slate-100 rounded-xl p-3.5">
                    <h4 class="font-bold text-slate-700 mb-2">Belanja Koperasi Terakhir</h4>
                    <div class="space-y-2">
                        @forelse($anakPurchases as $p)
                            <div class="flex justify-between items-center border-b border-slate-100 pb-1.5">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $p->santri->full_name }}</p>
                                    <p class="text-slate-500">{{ $p->created_at->format('d/m H:i') }} • {{ $p->items->count() }} item</p>
                                </div>
                                <span class="font-bold text-rose-700">-Rp{{ number_format($p->total_amount, 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <p class="text-slate-400">Belum ada belanja koperasi.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    const feeConfigurations = @json($feePreviewConfig);
    const platformFeePercentage = {{ (float) $setting->platform_fee_percentage }};
    const feeBearer = @json($setting->admin_fee_bearer);

    function formatRp(num) {
        return 'Rp' + Math.max(0, Math.round(num)).toLocaleString('id-ID');
    }

    function toggleSantriSelect() {
        const type = document.getElementById('target-type').value;
        document.getElementById('santri-select-wrap').style.display = type === 'santri_deposit' ? 'block' : 'none';
    }

    function recalcFee() {
        const base = parseInt(document.getElementById('base-amount-input').value || '0', 10);
        const selectedChannel = document.querySelector('[name="payment_channel"]').value;
        const feeCode = selectedChannel === 'qris' ? 'qris' : 'virtual_account';
        const channelFee = feeConfigurations[feeCode];
        const gatewayFee = channelFee.fixed_amount + Math.round(base * (channelFee.percentage_rate / 100));
        const platformFee = Math.round(base * (platformFeePercentage / 100));
        const fee = gatewayFee + platformFee;
        const net = feeBearer === 'deduct_from_amount' ? Math.max(0, base - fee) : base;
        const total = feeBearer === 'deduct_from_amount' ? base : base + fee;

        document.getElementById('preview-gateway-fee').textContent = formatRp(gatewayFee);
        document.getElementById('preview-platform-fee').textContent = formatRp(platformFee);
        document.getElementById('preview-fee').textContent = formatRp(fee);
        document.getElementById('preview-net').textContent = formatRp(net);
        document.getElementById('preview-total').textContent = formatRp(total);
    }

    toggleSantriSelect();
    recalcFee();
</script>
@endpush
