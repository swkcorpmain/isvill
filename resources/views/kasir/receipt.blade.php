@extends('layouts.app')

@section('title', 'Struk ' . $transaction->receipt_number)
@section('page_title', 'Struk Belanja Koperasi')

@section('content')
<div class="max-w-sm mx-auto space-y-4">
    <div class="thermal-receipt bg-white border border-slate-200 rounded-2xl p-5 shadow-sm font-mono text-xs text-slate-800 space-y-3">
        <div class="text-center border-b border-dashed border-slate-300 pb-3">
            <img src="{{ asset('images/logo-isvill.jpg') }}" alt="Logo {{ $setting->foundation_name }}" class="w-12 h-12 mx-auto mb-1.5 object-contain">
            <h3 class="text-sm font-bold uppercase">{{ $setting->foundation_name }}</h3>
            <p class="text-[11px] text-slate-500">Koperasi Pondok Pesantren</p>
            <p class="mt-1 font-semibold">{{ $transaction->receipt_number }}</p>
            <p class="text-[11px] text-slate-500">{{ $transaction->created_at->format('d/m/Y H:i:s') }}</p>
        </div>

        <div class="space-y-1 border-b border-dashed border-slate-300 pb-2 text-[11px]">
            <div class="flex justify-between">
                <span>Santri:</span>
                <span class="font-bold">{{ $transaction->santri->full_name }}</span>
            </div>
            <div class="flex justify-between">
                <span>NIS:</span>
                <span>{{ $transaction->santri->nis }}</span>
            </div>
            <div class="flex justify-between">
                <span>Kasir:</span>
                <span>{{ $transaction->cashier->name }}</span>
            </div>
        </div>

        <div class="space-y-1.5 border-b border-dashed border-slate-300 pb-2">
            @foreach($transaction->items as $item)
                <div>
                    <div class="font-semibold">{{ $item->product_name }}</div>
                    <div class="flex justify-between text-[11px] text-slate-600">
                        <span>{{ $item->quantity }} x Rp{{ number_format($item->unit_price, 0, ',', '.') }}</span>
                        <span class="font-semibold text-slate-900">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="space-y-1">
            <div class="flex justify-between text-sm font-bold">
                <span>TOTAL</span>
                <span>Rp{{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-[11px] text-slate-600">
                <span>Saldo Awal</span>
                <span>Rp{{ number_format($transaction->santri_balance_before, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-[11px] font-bold text-emerald-700">
                <span>Sisa Saldo</span>
                <span>Rp{{ number_format($transaction->santri_balance_after, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="text-center pt-2 border-t border-dashed border-slate-300 text-[11px] text-slate-500">
            Terima kasih — Barakallahu fiikum
        </div>
    </div>

    <div class="flex gap-2 print:hidden">
        <button type="button" onclick="window.print()" class="flex-1 py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm cursor-pointer">
            Cetak Struk
        </button>
        <a href="{{ route('kasir.pos') }}" class="flex-1 py-2.5 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold text-sm text-center">
            Transaksi Baru
        </a>
    </div>
</div>
@endsection
