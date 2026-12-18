@extends('layouts.app')

@section('title', 'Pembayaran ' . $transaction->reference_code)
@section('page_title', 'Detail Pembayaran QRIS / VA')
@section('page_subtitle', 'Referensi: ' . $transaction->reference_code)

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-7 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
        <div>
            <p class="text-xs text-slate-500">Status Pembayaran</p>
            @if($transaction->status === 'paid')
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 mt-1">LUNAS / TERVERIFIKASI</span>
            @else
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 mt-1">MENUNGGU PEMBAYARAN</span>
            @endif
        </div>
        <div class="text-right">
            <p class="text-xs text-slate-500">Kanal Pembayaran</p>
            <p class="font-bold text-slate-900">{{ \App\Models\FundingTransaction::CHANNELS[$transaction->payment_channel] ?? strtoupper($transaction->payment_channel) }}</p>
        </div>
    </div>

    <div class="bg-slate-50 rounded-xl p-4 space-y-2 text-sm">
        <div class="flex justify-between">
            <span class="text-slate-600">Tujuan Dana</span>
            <span class="font-semibold text-slate-900">
                {{ $transaction->target_type === 'santri_deposit' ? 'Titipan Santri: ' . ($transaction->santri?->full_name ?? '-') : 'Donasi Umum Yayasan' }}
            </span>
        </div>
        <div class="flex justify-between">
            <span class="text-slate-600">Nominal Pokok</span>
            <span class="font-medium">Rp{{ number_format($transaction->base_amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-slate-600">Biaya channel (acuan ESPAY)</span>
            <span class="font-medium">Rp{{ number_format($transaction->gateway_fee, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-slate-600">Markup transaksi</span>
            <span class="font-medium">Rp{{ number_format($transaction->platform_fee, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-slate-600">Total biaya ({{ $transaction->admin_fee_bearer === 'sender' ? 'Ditanggung Pengirim' : 'Dipotong dari Nominal' }})</span>
            <span class="font-medium">Rp{{ number_format($transaction->admin_fee, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-slate-600">Saldo Masuk Bersih</span>
            <span class="font-semibold text-emerald-700">Rp{{ number_format($transaction->net_credited_amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between pt-2 border-t border-slate-200 text-base font-bold text-slate-900">
            <span>Total Harus Dibayar</span>
            <span>Rp{{ number_format($transaction->total_paid_amount, 0, ',', '.') }}</span>
        </div>
    </div>

    @if($transaction->status !== 'paid')
        <div class="border border-emerald-200 bg-emerald-50/50 rounded-xl p-4 sm:p-5 text-center space-y-3">
            @if($transaction->payment_channel === 'qris')
                <p class="text-sm font-semibold text-slate-800">Scan QRIS di bawah ini dengan aplikasi Bank / E-Wallet Anda</p>
                <div class="inline-block bg-white p-4 rounded-xl border border-slate-200 shadow-xs space-y-2">
                    <div class="text-xs font-bold tracking-wider uppercase text-slate-700">QRIS — {{ \App\Models\CooperativeSetting::foundationName() }}</div>
                    <div
                        id="qris-preview"
                        data-qris-value="{{ $transaction->payment_code_or_qr }}"
                        class="w-48 h-48 mx-auto bg-white rounded-lg flex flex-col items-center justify-center text-xs text-slate-500 p-2 break-all"
                    >
                        <span class="font-bold text-slate-800 mb-1">QRIS CODE</span>
                        <span class="text-[10px] leading-tight">{{ \Illuminate\Support\Str::limit($transaction->payment_code_or_qr, 60) }}</span>
                    </div>
                    <div class="text-[11px] font-mono text-slate-500">Ref: {{ $transaction->reference_code }}</div>
                    <a
                        id="qris-download-link"
                        download="qris-{{ $transaction->reference_code }}.png"
                        class="hidden inline-block text-xs font-semibold text-emerald-700 hover:underline"
                    >
                        Unduh Gambar QRIS
                    </a>
                </div>
            @else
                <p class="text-sm font-semibold text-slate-800">Nomor Virtual Account</p>
                <div class="text-2xl sm:text-3xl font-mono font-bold tracking-wider text-emerald-900 bg-white py-3 px-4 rounded-xl border border-emerald-200 select-all">
                    {{ $transaction->payment_code_or_qr }}
                </div>
            @endif

            @if(!$isFlipLive || !app()->isProduction())
                <div class="pt-3 border-t border-emerald-200/70">
                    <p class="text-xs text-slate-500 mb-2">Mode Sandbox/Lokal: klik tombol di bawah untuk mensimulasikan callback pembayaran sukses.</p>
                    <form action="{{ route('payment.simulate', $transaction->reference_code) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold cursor-pointer">
                            Simulasikan Pembayaran Berhasil
                        </button>
                    </form>
                </div>
            @endif
        </div>
    @else
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-900 text-center">
            Pembayaran lunas pada {{ $transaction->paid_at?->format('d M Y H:i') }}. Dana sebesar <strong>Rp{{ number_format($transaction->net_credited_amount, 0, ',', '.') }}</strong> telah masuk.
        </div>
    @endif

    <div class="flex justify-between items-center pt-2">
        <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="text-sm font-semibold text-emerald-700 hover:underline">← Kembali ke Dashboard</a>
    </div>
</div>
@endsection
