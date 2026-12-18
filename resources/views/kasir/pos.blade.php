@extends('layouts.app')

@section('title', 'Kasir Koperasi (POS)')
@section('page_title', 'Kasir Koperasi (POS)')
@section('page_subtitle', 'Scan barcode kartu santri & barcode barang, potong saldo, cetak struk')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Kiri: Scan Kartu Santri + Katalog Barang -->
    <div class="lg:col-span-7 space-y-5">
        <!-- Pilih / Scan Kartu Santri -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900">1. Identifikasi Kartu Santri</h3>
                <button type="button" onclick="startCameraScanner('santri')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 cursor-pointer">
                    Scan Kamera
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="flex gap-2">
                    <input id="santri-barcode-input" type="text" placeholder="Scan barcode kartu / NIS lalu Enter" class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                    <button type="button" onclick="lookupSantriByCode()" class="px-3 py-2 rounded-xl bg-emerald-700 text-white text-xs font-semibold cursor-pointer">Cari</button>
                </div>
                <select id="santri-quick-select" onchange="selectSantriFromDropdown(this)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Atau pilih santri manual --</option>
                    @foreach($santris as $s)
                        <option value="{{ $s->id }}" data-name="{{ $s->full_name }}" data-nis="{{ $s->nis }}" data-barcode="{{ $s->card_barcode }}" data-available="{{ $s->available_balance }}">
                            {{ $s->full_name }} ({{ $s->card_barcode }}) - Rp{{ number_format($s->available_balance, 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="selected-santri-card" class="hidden rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p id="santri-name-label" class="font-bold text-emerald-950 text-sm"></p>
                    <p id="santri-meta-label" class="text-xs text-emerald-700"></p>
                </div>
                <div class="text-right">
                    <span class="text-xs text-emerald-700 block">Saldo Tersedia</span>
                    <span id="santri-balance-label" class="text-lg font-bold text-emerald-800"></span>
                </div>
            </div>
        </div>

        <!-- Camera Scanner Container (Hidden by default) -->
        <div id="camera-scanner-box" class="hidden bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2">
            <div class="flex justify-between items-center">
                <span id="camera-mode-label" class="text-xs font-bold text-slate-700">Kamera Scanner Aktif</span>
                <button type="button" onclick="stopCameraScanner()" class="text-xs text-rose-600 font-semibold cursor-pointer">Tutup Kamera</button>
            </div>
            <div id="qr-reader" class="w-full max-w-sm mx-auto"></div>
        </div>

        <!-- Scan Produk & Daftar Cepat -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900">2. Scan Barcode Barang / Pilih Produk</h3>
                <button type="button" onclick="startCameraScanner('product')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 cursor-pointer">
                    Scan Kamera Barang
                </button>
            </div>

            <div class="flex gap-2">
                <input id="product-barcode-input" type="text" placeholder="Scan barcode barang (USB Scanner) lalu Enter" class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500">
                <button type="button" onclick="lookupProductByCode()" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Tambah</button>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 max-h-80 overflow-y-auto pr-1">
                @foreach($products as $p)
                    <button type="button"
                        data-product="{{ json_encode(['id' => $p->id, 'name' => $p->name, 'barcode' => $p->barcode, 'price' => $p->price, 'stock' => $p->stock]) }}"
                        onclick="addToCart(JSON.parse(this.dataset.product))"
                        @disabled($p->stock <= 0)
                        class="text-left p-3 rounded-xl border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50/40 disabled:opacity-45 transition cursor-pointer">
                        <div class="text-[11px] font-mono text-slate-400 truncate">{{ $p->barcode }}</div>
                        <div class="font-semibold text-xs sm:text-sm text-slate-900 truncate mt-0.5">{{ $p->name }}</div>
                        <div class="flex justify-between items-center mt-2 text-xs">
                            <span class="font-bold text-emerald-700">Rp{{ number_format($p->price, 0, ',', '.') }}</span>
                            <span class="text-slate-500">Stok: {{ $p->stock }}</span>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Kanan: Keranjang & Checkout -->
    <div class="lg:col-span-5 space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm sticky top-20 space-y-4">
            <h3 class="text-base font-bold text-slate-900">Keranjang Belanja</h3>

            <div id="cart-items-list" class="space-y-2.5 max-h-72 overflow-y-auto">
                <p class="text-xs text-slate-400 py-6 text-center">Belum ada barang di keranjang.</p>
            </div>

            <div class="border-t border-slate-200 pt-3 space-y-2 text-sm">
                <div class="flex justify-between font-bold text-base">
                    <span>Total Belanja</span>
                    <span id="cart-total-label" class="text-emerald-700">Rp0</span>
                </div>
                <p id="balance-warning" class="hidden text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                    Saldo tersedia santri tidak mencukupi untuk total belanja ini!
                </p>
            </div>

            <form id="pos-checkout-form" action="{{ route('kasir.checkout') }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="santri_id" id="checkout-santri-id">
                <input type="hidden" name="items" id="checkout-items-json">
                <input type="text" name="notes" placeholder="Catatan kasir (opsional)" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <button id="checkout-submit-btn" type="submit" disabled class="w-full py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:bg-slate-300 text-white font-bold text-sm transition cursor-pointer">
                    Bayar Potong Saldo & Cetak Struk
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
            <h4 class="text-sm font-bold text-slate-900 mb-3">Transaksi Terakhir</h4>
            <div class="space-y-2 text-xs">
                @forelse($recentTransactions as $tx)
                    <div class="flex justify-between items-center border-b border-slate-100 pb-2">
                        <div>
                            <p class="font-semibold text-slate-800">{{ $tx->santri->full_name }}</p>
                            <p class="text-slate-500 font-mono">{{ $tx->receipt_number }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-slate-900">Rp{{ number_format($tx->total_amount, 0, ',', '.') }}</p>
                            <a href="{{ route('kasir.receipt', $tx) }}" class="text-emerald-700 font-semibold hover:underline">Lihat Struk</a>
                        </div>
                    </div>
                @empty
                    <p class="text-slate-400">Belum ada transaksi hari ini.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let selectedSantri = null;
    let cart = [];
    let html5QrScanner = null;
    let cameraMode = 'product';

    function formatRp(n) {
        return 'Rp' + Math.max(0, Math.round(n)).toLocaleString('id-ID');
    }

    function setSelectedSantri(s) {
        selectedSantri = s;
        document.getElementById('checkout-santri-id').value = s.id;
        document.getElementById('santri-name-label').textContent = s.full_name;
        document.getElementById('santri-meta-label').textContent = `NIS ${s.nis} • Kartu ${s.card_barcode}`;
        document.getElementById('santri-balance-label').textContent = formatRp(s.available_balance);
        document.getElementById('selected-santri-card').classList.remove('hidden');
        renderCart();
    }

    function selectSantriFromDropdown(el) {
        const opt = el.options[el.selectedIndex];
        if (!opt || !opt.value) return;
        setSelectedSantri({
            id: parseInt(opt.value, 10),
            full_name: opt.dataset.name,
            nis: opt.dataset.nis,
            card_barcode: opt.dataset.barcode,
            available_balance: parseInt(opt.dataset.available, 10)
        });
    }

    async function lookupSantriByCode(explicitCode) {
        const input = document.getElementById('santri-barcode-input');
        const code = (explicitCode || input.value || '').trim();
        if (!code) return;
        const res = await fetch(`{{ route('kasir.lookup.santri') }}?code=${encodeURIComponent(code)}`);
        if (!res.ok) {
            alert('Kartu atau NIS santri tidak ditemukan.');
            return;
        }
        const data = await res.json();
        setSelectedSantri(data);
        input.value = '';
    }

    async function lookupProductByCode(explicitBarcode) {
        const input = document.getElementById('product-barcode-input');
        const barcode = (explicitBarcode || input.value || '').trim();
        if (!barcode) return;
        const res = await fetch(`{{ route('kasir.lookup.product') }}?barcode=${encodeURIComponent(barcode)}`);
        if (!res.ok) {
            alert('Barcode barang tidak ditemukan.');
            return;
        }
        const prod = await res.json();
        addToCart(prod);
        input.value = '';
    }

    function addToCart(product) {
        if (product.stock <= 0) {
            alert('Stok barang habis.');
            return;
        }
        const existing = cart.find(item => item.product_id === product.id);
        if (existing) {
            if (existing.quantity + 1 > product.stock) {
                alert(`Stok ${product.name} hanya tersisa ${product.stock}.`);
                return;
            }
            existing.quantity += 1;
        } else {
            cart.push({
                product_id: product.id,
                name: product.name,
                price: product.price,
                stock: product.stock,
                quantity: 1
            });
        }
        renderCart();
    }

    function changeQty(productId, delta) {
        const item = cart.find(i => i.product_id === productId);
        if (!item) return;
        const nextQty = item.quantity + delta;
        if (nextQty <= 0) {
            cart = cart.filter(i => i.product_id !== productId);
        } else if (nextQty <= item.stock) {
            item.quantity = nextQty;
        }
        renderCart();
    }

    function renderCart() {
        const listEl = document.getElementById('cart-items-list');
        const totalEl = document.getElementById('cart-total-label');
        const warningEl = document.getElementById('balance-warning');
        const submitBtn = document.getElementById('checkout-submit-btn');

        if (cart.length === 0) {
            listEl.innerHTML = '<p class="text-xs text-slate-400 py-6 text-center">Belum ada barang di keranjang.</p>';
        } else {
            listEl.innerHTML = cart.map(item => `
                <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-slate-900 truncate">${item.name}</div>
                        <div class="text-slate-500">${formatRp(item.price)} x ${item.quantity}</div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="changeQty(${item.product_id}, -1)" class="w-6 h-6 rounded bg-white border border-slate-300 font-bold cursor-pointer">-</button>
                        <span class="w-5 text-center font-semibold">${item.quantity}</span>
                        <button type="button" onclick="changeQty(${item.product_id}, 1)" class="w-6 h-6 rounded bg-white border border-slate-300 font-bold cursor-pointer">+</button>
                    </div>
                    <div class="font-bold text-slate-900 w-20 text-right">${formatRp(item.price * item.quantity)}</div>
                </div>
            `).join('');
        }

        const total = cart.reduce((sum, i) => sum + (i.price * i.quantity), 0);
        totalEl.textContent = formatRp(total);
        document.getElementById('checkout-items-json').value = JSON.stringify(cart.map(i => ({
            product_id: i.product_id,
            quantity: i.quantity
        })));

        const insufficient = selectedSantri && total > selectedSantri.available_balance;
        warningEl.classList.toggle('hidden', !insufficient);
        submitBtn.disabled = !selectedSantri || cart.length === 0 || insufficient;
    }

    document.getElementById('santri-barcode-input').addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            lookupSantriByCode();
        }
    });

    document.getElementById('product-barcode-input').addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            lookupProductByCode();
        }
    });

    function startCameraScanner(mode) {
        cameraMode = mode;
        document.getElementById('camera-mode-label').textContent = mode === 'santri'
            ? 'Arahkan kamera ke Barcode Kartu Santri'
            : 'Arahkan kamera ke Barcode Produk';
        document.getElementById('camera-scanner-box').classList.remove('hidden');

        if (!window.Html5Qrcode) {
            const script = document.createElement('script');
            script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
            script.onload = initQrReader;
            document.body.appendChild(script);
        } else {
            initQrReader();
        }
    }

    function initQrReader() {
        stopCameraScanner(false);
        html5QrScanner = new Html5Qrcode('qr-reader');
        html5QrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 220, height: 140 } },
            (decodedText) => {
                if (cameraMode === 'santri') {
                    lookupSantriByCode(decodedText);
                } else {
                    lookupProductByCode(decodedText);
                }
                stopCameraScanner();
            },
            () => {}
        ).catch(() => {
            alert('Kamera tidak tersedia atau izin kamera ditolak. Gunakan input manual atau USB barcode scanner.');
            stopCameraScanner();
        });
    }

    function stopCameraScanner(hideBox = true) {
        if (html5QrScanner) {
            html5QrScanner.stop().catch(() => {});
            html5QrScanner = null;
        }
        if (hideBox) {
            document.getElementById('camera-scanner-box').classList.add('hidden');
        }
    }
</script>
@endpush
