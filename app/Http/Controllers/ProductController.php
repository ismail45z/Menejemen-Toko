<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()
            ->with(['category', 'units', 'priceHistories' => fn ($q) => $q->with('user')->latest('tanggal')->limit(15)])
            ->where('is_active', true);

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($request->query('status') === 'menipis') {
            $query->stokMenipis();
        } elseif ($request->query('status') === 'expired') {
            $query->whereNotNull('tgl_kedaluwarsa')->where('tgl_kedaluwarsa', '<=', now()->addDays(30));
        }

        $products = $query->orderBy('nama')->paginate(15)->withQueryString();
        $categories = Category::query()->withCount('products')->orderBy('nama')->get();

        $totalSku = Product::query()->where('is_active', true)->count();
        $stokMenipisCount = Product::query()->where('is_active', true)->stokMenipis()->count();
        $expiredCount = Product::query()->where('is_active', true)->whereNotNull('tgl_kedaluwarsa')->where('tgl_kedaluwarsa', '<=', now()->addDays(30))->count();
        $valuasiStok = (int) Product::query()->where('is_active', true)->selectRaw('COALESCE(SUM(stok * harga_beli), 0) as v')->value('v');

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'totalSku' => $totalSku,
            'stokMenipisCount' => $stokMenipisCount,
            'expiredCount' => $expiredCount,
            'valuasiStok' => $valuasiStok,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:160'],
            'foto' => ['nullable', 'image', 'max:2048'],
            'barcode' => ['nullable', 'string', 'max:64', 'unique:products,barcode'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'satuan' => ['required', 'string', 'max:32'],
            'harga_beli' => ['required', 'integer', 'min:0'],
            'harga_jual' => ['required', 'integer', 'min:0'],
            'stok' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'lokasi' => ['nullable', 'string', 'max:80'],
            'tgl_kedaluwarsa' => ['nullable', 'date'],
            'unit_nama' => ['nullable', 'string', 'max:60'],
            'unit_isi' => ['nullable', 'numeric', 'gt:0'],
            'unit_harga_eceran' => ['nullable', 'integer', 'min:0'],
            'unit_harga_grosir' => ['nullable', 'integer', 'min:0'],
            'unit_min_grosir' => ['nullable', 'numeric', 'min:0'],
        ]);

        $fotoPath = $this->uploadFoto($request);

        DB::transaction(function () use ($data, $fotoPath): void {
            $product = Product::create([
                'nama' => $data['nama'],
                'foto' => $fotoPath,
                'barcode' => ($data['barcode'] ?? null) ?: null,
                'category_id' => ($data['category_id'] ?? null) ?: null,
                'satuan' => $data['satuan'],
                'harga_beli' => $data['harga_beli'],
                'harga_jual' => $data['harga_jual'],
                'stok' => $data['stok'],
                'stok_minimum' => $data['stok_minimum'],
                'lokasi' => ($data['lokasi'] ?? null) ?: null,
                'tgl_kedaluwarsa' => ($data['tgl_kedaluwarsa'] ?? null) ?: null,
            ]);

            ProductUnit::create([
                'product_id' => $product->id,
                'nama_satuan' => ucfirst($data['satuan']).' (Eceran)',
                'isi_per_satuan' => 1,
                'harga_eceran' => $data['harga_jual'],
                'harga_grosir' => max(0, (int) round($data['harga_jual'] * 0.96)),
                'min_qty_grosir' => 10,
            ]);

            if (! empty($data['unit_nama']) && ! empty($data['unit_isi'])) {
                ProductUnit::create([
                    'product_id' => $product->id,
                    'nama_satuan' => $data['unit_nama'],
                    'isi_per_satuan' => $data['unit_isi'],
                    'harga_eceran' => (int) ($data['unit_harga_eceran'] ?? 0),
                    'harga_grosir' => (int) ($data['unit_harga_grosir'] ?? 0),
                    'min_qty_grosir' => (float) ($data['unit_min_grosir'] ?? 2),
                ]);
            }
        });

        return back()->with('success', 'Produk baru berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:160'],
            'foto' => ['nullable', 'image', 'max:2048'],
            'barcode' => ['nullable', 'string', 'max:64', 'unique:products,barcode,'.$product->id],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'satuan' => ['required', 'string', 'max:32'],
            'harga_beli' => ['required', 'integer', 'min:0'],
            'harga_jual' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'lokasi' => ['nullable', 'string', 'max:80'],
            'tgl_kedaluwarsa' => ['nullable', 'date'],
        ]);

        $fotoPath = $this->uploadFoto($request);

        DB::transaction(function () use ($product, $data, $fotoPath): void {
            if ($product->harga_jual !== (int) $data['harga_jual']) {
                PriceHistory::create([
                    'product_id' => $product->id,
                    'user_id' => Auth::id(),
                    'harga_lama' => $product->harga_jual,
                    'harga_baru' => (int) $data['harga_jual'],
                    'jenis' => 'jual',
                    'tanggal' => now(),
                ]);
            }

            if ($product->harga_beli !== (int) $data['harga_beli']) {
                PriceHistory::create([
                    'product_id' => $product->id,
                    'user_id' => Auth::id(),
                    'harga_lama' => $product->harga_beli,
                    'harga_baru' => (int) $data['harga_beli'],
                    'jenis' => 'beli',
                    'tanggal' => now(),
                ]);
            }

            $updates = collect($data)->except('foto')->all();
            if ($fotoPath) {
                $updates['foto'] = $fotoPath;
            }
            $product->update($updates);
        });

        return back()->with('success', 'Data produk '.$product->nama.' berhasil diperbarui.');
    }

    public function quickPrice(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'harga_jual' => ['required', 'integer', 'min:0'],
            'harga_beli' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($product, $data): void {
            if ($product->harga_jual !== (int) $data['harga_jual']) {
                PriceHistory::create([
                    'product_id' => $product->id,
                    'user_id' => Auth::id(),
                    'harga_lama' => $product->harga_jual,
                    'harga_baru' => (int) $data['harga_jual'],
                    'jenis' => 'jual',
                    'tanggal' => now(),
                ]);
            }

            $updates = ['harga_jual' => (int) $data['harga_jual']];
            if (isset($data['harga_beli'])) {
                if ($product->harga_beli !== (int) $data['harga_beli']) {
                    PriceHistory::create([
                        'product_id' => $product->id,
                        'user_id' => Auth::id(),
                        'harga_lama' => $product->harga_beli,
                        'harga_baru' => (int) $data['harga_beli'],
                        'jenis' => 'beli',
                        'tanggal' => now(),
                    ]);
                }
                $updates['harga_beli'] = (int) $data['harga_beli'];
            }
            $product->update($updates);
        });

        return back()->with('success', 'Harga '.$product->nama.' berhasil diperbarui.');
    }

    public function storeUnit(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'nama_satuan' => ['required', 'string', 'max:60'],
            'isi_per_satuan' => ['required', 'numeric', 'gt:0'],
            'harga_eceran' => ['required', 'integer', 'min:0'],
            'harga_grosir' => ['nullable', 'integer', 'min:0'],
            'min_qty_grosir' => ['nullable', 'numeric', 'min:0'],
        ]);

        $product->units()->create([
            'nama_satuan' => $data['nama_satuan'],
            'isi_per_satuan' => $data['isi_per_satuan'],
            'harga_eceran' => $data['harga_eceran'],
            'harga_grosir' => (int) ($data['harga_grosir'] ?? 0),
            'min_qty_grosir' => (float) ($data['min_qty_grosir'] ?? 0),
        ]);

        return back()->with('success', 'Satuan '.$data['nama_satuan'].' berhasil ditambahkan untuk '.$product->nama.'.');
    }

    public function destroyUnit(ProductUnit $unit): RedirectResponse
    {
        $unit->delete();

        return back()->with('success', 'Satuan berhasil dihapus.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->update(['is_active' => false]);

        return back()->with('success', 'Produk dinonaktifkan dari katalog.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(['nama' => ['required', 'string', 'max:80']]);
        Category::create($data);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    private function uploadFoto(Request $request): ?string
    {
        if (! $request->hasFile('foto')) {
            return null;
        }

        $file = $request->file('foto');
        $dir = public_path('uploads/products');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = Str::uuid().'.'.$file->getClientOriginalExtension();
        $file->move($dir, $name);

        return 'uploads/products/'.$name;
    }
}
