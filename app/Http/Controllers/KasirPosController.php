<?php

namespace App\Http\Controllers;

use App\Models\CooperativeSetting;
use App\Models\PosTransaction;
use App\Models\Product;
use App\Models\SantriProfile;
use App\Models\StockMovement;
use App\Services\WalletService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KasirPosController extends Controller
{
    public function __construct(protected WalletService $walletService) {}

    public function pos(): View
    {
        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $santris = SantriProfile::query()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'nis', 'full_name', 'class_room', 'card_barcode', 'balance', 'held_balance']);

        $recentTransactions = PosTransaction::query()
            ->with('santri', 'cashier')
            ->latest()
            ->limit(10)
            ->get();

        return view('kasir.pos', [
            'products' => $products,
            'santris' => $santris,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    public function lookupSantri(Request $request): JsonResponse
    {
        $code = trim((string) $request->query('code', ''));
        $santri = SantriProfile::query()
            ->where('card_barcode', $code)
            ->orWhere('nis', $code)
            ->first();

        if (! $santri) {
            return response()->json(['message' => 'Kartu atau NIS santri tidak ditemukan.'], 404);
        }

        return response()->json([
            'id' => $santri->id,
            'nis' => $santri->nis,
            'full_name' => $santri->full_name,
            'class_room' => $santri->class_room,
            'card_barcode' => $santri->card_barcode,
            'balance' => $santri->balance,
            'held_balance' => $santri->held_balance,
            'available_balance' => $santri->available_balance,
        ]);
    }

    public function lookupProduct(Request $request): JsonResponse
    {
        $barcode = trim((string) $request->query('barcode', ''));
        $product = Product::query()
            ->where('is_active', true)
            ->where('barcode', $barcode)
            ->first();

        if (! $product) {
            return response()->json(['message' => 'Barcode produk tidak ditemukan.'], 404);
        }

        return response()->json($product);
    }

    public function checkout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'santri_id' => ['required', 'exists:santri_profiles,id'],
            'items' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $items = json_decode($data['items'], true);
        if (! is_array($items) || empty($items)) {
            return back()->withErrors(['checkout' => 'Keranjang belanja masih kosong.']);
        }

        $santri = SantriProfile::findOrFail($data['santri_id']);

        try {
            $posTx = $this->walletService->processPosCheckout(
                $santri,
                $items,
                Auth::user(),
                $data['notes'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withErrors(['checkout' => $e->getMessage()]);
        }

        return redirect()->route('kasir.receipt', $posTx)
            ->with('success', 'Transaksi koperasi berhasil! Struk siap dicetak.');
    }

    public function receipt(PosTransaction $transaction): View
    {
        $transaction->load('items', 'santri', 'cashier');

        return view('kasir.receipt', [
            'transaction' => $transaction,
            'setting' => CooperativeSetting::current(),
        ]);
    }

    public function products(): View
    {
        $products = Product::query()->orderBy('name')->get();
        $movements = StockMovement::query()->with('product', 'creator')->latest()->limit(20)->get();

        return view('kasir.products', [
            'products' => $products,
            'movements' => $movements,
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:60', 'unique:products,barcode'],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'price' => ['required', 'integer', 'min:100'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data) {
            $product = Product::create($data);

            if ($product->stock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'in',
                    'quantity' => $product->stock,
                    'stock_before' => 0,
                    'stock_after' => $product->stock,
                    'notes' => 'Stok awal produk baru',
                    'created_by' => Auth::id(),
                ]);
            }
        });

        return back()->with('success', 'Produk koperasi berhasil ditambahkan.');
    }

    public function adjustStock(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:in,adjustment'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        DB::transaction(function () use ($product, $data) {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $before = $locked->stock;
            $after = $data['type'] === 'in'
                ? $before + (int) $data['quantity']
                : (int) $data['quantity'];

            $locked->update(['stock' => $after]);

            StockMovement::create([
                'product_id' => $locked->id,
                'type' => $data['type'],
                'quantity' => (int) $data['quantity'],
                'stock_before' => $before,
                'stock_after' => $after,
                'notes' => $data['notes'] ?: ($data['type'] === 'in' ? 'Restok barang' : 'Penyesuaian stok'),
                'created_by' => Auth::id(),
            ]);
        });

        return back()->with('success', "Stok {$product->name} berhasil diperbarui.");
    }
}
