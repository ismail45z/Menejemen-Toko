<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(public PurchaseService $purchaseService) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'faktur');
        $search = $request->query('q');
        $status = $request->query('status');

        $query = Purchase::query()->with(['supplier', 'items.product', 'user']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('nama', 'like', "%{$search}%"));
            });
        }
        if ($tab === 'utang' || $status === 'utang') {
            $query->where('status', 'utang');
        } elseif ($status === 'lunas') {
            $query->where('status', 'lunas');
        }

        $purchases = $query->latest('tanggal')->paginate(12)->withQueryString();
        $suppliers = Supplier::query()->withCount('purchases')->orderBy('nama')->get();
        $products = Product::query()->where('is_active', true)->orderBy('nama')->get();

        $totalBulanIni = (int) Purchase::query()->where('tanggal', '>=', now()->startOfMonth())->sum('total');
        $fakturBulanIni = Purchase::query()->where('tanggal', '>=', now()->startOfMonth())->count();
        $utangAktif = Purchase::query()->where('status', 'utang')->get();
        $totalUtang = (int) $utangAktif->sum(fn (Purchase $p) => $p->sisaUtang());
        $jatuhTempoMinggu = $utangAktif->filter(fn (Purchase $p) => $p->jatuh_tempo && $p->jatuh_tempo->lte(now()->addDays(7)));

        $topSupplier = Supplier::query()->withCount('purchases')->orderByDesc('purchases_count')->first();

        return view('purchases.index', [
            'tab' => $tab,
            'purchases' => $purchases,
            'suppliers' => $suppliers,
            'products' => $products,
            'totalBulanIni' => $totalBulanIni,
            'fakturBulanIni' => $fakturBulanIni,
            'totalUtang' => $totalUtang,
            'utangCount' => $utangAktif->count(),
            'jatuhTempoTotal' => (int) $jatuhTempoMinggu->sum(fn (Purchase $p) => $p->sisaUtang()),
            'jatuhTempoCount' => $jatuhTempoMinggu->count(),
            'topSupplier' => $topSupplier,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'tanggal' => ['nullable', 'date'],
            'jumlah_dibayar' => ['nullable', 'integer', 'min:0'],
            'jatuh_tempo' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.harga_beli' => ['required', 'integer', 'min:0'],
            'items.*.tgl_kedaluwarsa' => ['nullable', 'date'],
        ]);

        $purchase = $this->purchaseService->create($data);

        return back()->with('success', 'Faktur pembelian #'.$purchase->nomor.' berhasil dicatat & stok bertambah.');
    }

    public function pay(Request $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $this->purchaseService->bayarUtang($purchase, (int) $data['jumlah']);

        return back()->with('success', 'Pembayaran utang faktur #'.$purchase->nomor.' berhasil dicatat.');
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'kontak_person' => ['nullable', 'string', 'max:80'],
        ]);

        Supplier::create($data);

        return back()->with('success', 'Supplier baru berhasil ditambahkan.');
    }

    public function updateSupplier(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'kontak_person' => ['nullable', 'string', 'max:80'],
        ]);

        $supplier->update($data);

        return back()->with('success', 'Data supplier '.$supplier->nama.' berhasil diperbarui.');
    }
}
