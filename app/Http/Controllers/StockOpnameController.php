<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    public function __construct(public StockService $stockService) {}

    public function index(Request $request): View
    {
        $query = Product::query()->with('category')->where('is_active', true);

        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('nama', 'like', "%{$search}%")->orWhere('barcode', 'like', "%{$search}%"));
        }
        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        $products = $query->orderBy('nama')->get();
        $categories = Category::query()->withCount('products')->orderBy('nama')->get();
        $movements = StockMovement::query()->with(['product', 'user'])->latest('tanggal')->limit(10)->get();

        return view('stock_opname.index', [
            'products' => $products,
            'categories' => $categories,
            'movements' => $movements,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.stok_fisik' => ['required', 'numeric', 'min:0'],
            'items.*.keterangan' => ['nullable', 'string', 'max:200'],
        ]);

        $adjusted = 0;
        foreach ($data['items'] as $row) {
            $product = Product::query()->find($row['product_id']);
            if (! $product) {
                continue;
            }
            $fisik = (float) $row['stok_fisik'];
            if (abs($fisik - $product->stok) > 0.0001) {
                $this->stockService->sesuaikan(
                    $product,
                    $fisik,
                    $row['keterangan'] ?: 'Penyesuaian Stok Opname'
                );
                $adjusted++;
            }
        }

        return back()->with('success', $adjusted > 0
            ? "{$adjusted} komoditas berhasil disesuaikan dan dicatat ke kartu stok."
            : 'Tidak ada selisih stok untuk disimpan.');
    }
}
