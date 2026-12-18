@extends('layouts.app')

@section('title', 'Admin Website')
@section('page_title', 'Parameter Biaya Transaksi')
@section('page_subtitle', 'Atur tarif channel dan markup yang digunakan untuk transaksi')

@section('content')
<section class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
    <div class="mb-4">
        <h3 class="text-base font-bold text-slate-900">Parameter Biaya Transaksi</h3>
        <p class="mt-1 text-xs text-slate-500">
            Tarif referensi ESPAY tidak termasuk PPN. Biaya tagihan dihitung sebagai biaya tetap + persentase channel + markup transaksi.
            Kanal dengan tarif rentang memakai batas bawah sebagai nilai awal; sesuaikan dengan tarif merchant yang berlaku.
        </p>
        <a href="https://espay.id/v2-biaya/" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-xs font-semibold text-emerald-700 hover:underline">
            Lihat halaman tarif ESPAY
        </a>
    </div>

    <form action="{{ route('website.fees.update') }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="platform-fee-percentage" class="block text-xs font-medium text-slate-600 mb-1">Markup transaksi tambahan (%)</label>
                <input id="platform-fee-percentage" type="number" name="platform_fee_percentage" min="0" max="100" step="0.01"
                    value="{{ old('platform_fee_percentage', $setting->platform_fee_percentage) }}" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <p class="mt-1 text-[11px] text-slate-500">Default 1%. Persentase ini ditambahkan pada nominal transaksi untuk semua channel.</p>
            </div>
            <div>
                <label for="admin-fee-bearer" class="block text-xs font-medium text-slate-600 mb-1">Penanggung biaya</label>
                <select id="admin-fee-bearer" name="admin_fee_bearer" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <option value="sender" @selected(old('admin_fee_bearer', $setting->admin_fee_bearer) === 'sender')>Ditambahkan ke tagihan pengirim</option>
                    <option value="deduct_from_amount" @selected(old('admin_fee_bearer', $setting->admin_fee_bearer) === 'deduct_from_amount')>Dipotong dari nominal transaksi</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 pr-3">Channel</th>
                        <th class="py-2.5 pr-3">Tarif ESPAY terpublikasi</th>
                        <th class="py-2.5 pr-3">Biaya tetap (Rp)</th>
                        <th class="py-2.5 pr-3">Persentase (%)</th>
                        <th class="py-2.5">Status aplikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($channelFees as $fee)
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="font-semibold text-slate-900">{{ $fee->channel_name }}</div>
                                <div class="text-xs text-slate-500">{{ $fee->category }}</div>
                            </td>
                            <td class="py-3 pr-3 text-xs text-slate-600">{{ $fee->published_rate }}</td>
                            <td class="py-3 pr-3">
                                <input type="number" name="channels[{{ $fee->id }}][fixed_amount]" min="0" max="100000000" step="1"
                                    value="{{ old('channels.'.$fee->id.'.fixed_amount', $fee->fixed_amount) }}" required
                                    class="w-36 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm"
                                    aria-label="Biaya tetap {{ $fee->channel_name }}">
                            </td>
                            <td class="py-3 pr-3">
                                <input type="number" name="channels[{{ $fee->id }}][percentage_rate]" min="0" max="100" step="0.01"
                                    value="{{ old('channels.'.$fee->id.'.percentage_rate', $fee->percentage_rate) }}" required
                                    class="w-28 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm"
                                    aria-label="Persentase {{ $fee->channel_name }}">
                            </td>
                            <td class="py-3">
                                @if($fee->is_supported_by_gateway)
                                    <span class="rounded-full bg-emerald-100 px-2 py-1 text-[11px] font-semibold text-emerald-800">Tersedia (Flip)</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600">Tarif saja; channel belum aktif</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
            Simpan Parameter Biaya
        </button>
    </form>
</section>
@endsection
