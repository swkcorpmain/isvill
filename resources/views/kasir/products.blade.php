@extends('layouts.app')

@section('title', 'Barang & Stok Koperasi')
@section('page_title', 'Master Barang & Stok Koperasi')
@section('page_subtitle', 'Kelola katalog produk barcode dan stok toko koperasi')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900 mb-4">Tambah Produk Baru</h3>
        <form action="{{ route('kasir.products.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Barcode / SKU</label>
                <input type="text" name="barcode" required placeholder="8991234567890" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Nama Barang</label>
                <input type="text" name="name" required placeholder="Buku Tulis Sidu 38" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Kategori</label>
                <input type="text" name="category" placeholder="Alat Tulis / Makanan / Kebersihan" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Harga (Rp)</label>
                    <input type="number" name="price" min="100" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Stok Awal</label>
                    <input type="number" name="stock" min="0" value="10" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Min. Stok</label>
                    <input type="number" name="min_stock" min="0" value="5" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer">
                Simpan Produk
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900 mb-4">Daftar Produk & Kontrol Stok</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Barcode</th>
                        <th class="py-2 pr-3">Nama Produk</th>
                        <th class="py-2 pr-3">Harga</th>
                        <th class="py-2 pr-3">Stok</th>
                        <th class="py-2 text-right">Tambah Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($products as $p)
                        <tr>
                            <td class="py-2.5 pr-3 font-mono text-xs">{{ $p->barcode }}</td>
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-slate-900">{{ $p->name }}</div>
                                <div class="text-xs text-slate-500">{{ $p->category ?: '-' }}</div>
                            </td>
                            <td class="py-2.5 pr-3 font-semibold">Rp{{ number_format($p->price, 0, ',', '.') }}</td>
                            <td class="py-2.5 pr-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $p->isLowStock() ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $p->stock }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right">
                                <form action="{{ route('kasir.products.stock', $p) }}" method="POST" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    <input type="hidden" name="type" value="in">
                                    <input type="number" name="quantity" min="1" value="10" class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                                        +Stok
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
