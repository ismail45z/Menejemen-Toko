<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StoreSetting;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(public SaleService $saleService) {}

    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['category', 'units'])
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();

        $categories = Category::query()->orderBy('nama')->get();
        $customers = Customer::query()->orderBy('nama')->get();

        $nextNomor = 'TRX-'.now()->format('Ymd').'-'.str_pad(
            (string) (Sale::query()->whereDate('tanggal', today())->count() + 1),
            4,
            '0',
            STR_PAD_LEFT
        );

        // Pre-fill dari Order Pesan Antar (?order_id=...)
        $prefillOrder = null;
        if ($orderId = $request->query('order_id')) {
            $order = DeliveryOrder::query()->find($orderId);
            if ($order) {
                $matchedItems = [];
                foreach (($order->items_json ?? []) as $line) {
                    $qty = 1;
                    if (preg_match('/[×x]\s*(\d+(?:[.,]\d+)?)/u', $line, $m)) {
                        $qty = (float) str_replace(',', '.', $m[1]);
                    }
                    $namePart = trim(preg_split('/[×x]/u', $line)[0] ?? $line);
                    $words = array_filter(explode(' ', strtolower($namePart)), fn ($w) => strlen($w) >= 3);
                    $found = $products->first(function ($p) use ($words) {
                        $hay = strtolower($p->nama);
                        foreach (array_slice($words, 0, 2) as $w) {
                            if (str_contains($hay, $w)) {
                                return true;
                            }
                        }

                        return false;
                    });
                    if ($found) {
                        $matchedItems[] = [
                            'product_id' => $found->id,
                            'unit_id' => $found->units->first()?->id,
                            'qty' => $qty,
                        ];
                    }
                }
                $prefillOrder = [
                    'nomor' => $order->nomor,
                    'customer_id' => $order->customer_id,
                    'metode' => $order->metode_bayar === 'kasbon' ? 'kasbon' : ($order->metode_bayar === 'qris' ? 'qris' : 'tunai'),
                    'items' => $matchedItems,
                ];
            }
        }

        $todaySales = Sale::query()
            ->with(['customer', 'user'])
            ->whereDate('tanggal', today())
            ->latest('tanggal')
            ->limit(10)
            ->get();

        return view('pos.index', [
            'products' => $products,
            'categories' => $categories,
            'customers' => $customers,
            'nextNomor' => $nextNomor,
            'settings' => StoreSetting::allAsMap(),
            'prefillOrder' => $prefillOrder,
            'todaySales' => $todaySales,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'tipe_harga' => ['required', 'in:eceran,grosir'],
            'diskon' => ['nullable', 'integer', 'min:0'],
            'supervisor_pin' => ['nullable', 'string', 'max:10'],
            'metode_bayar' => ['required', 'in:tunai,qris,transfer,kasbon'],
            'jumlah_dibayar' => ['nullable', 'integer', 'min:0'],
            'jatuh_tempo' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'integer', 'exists:product_units,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.harga' => ['nullable', 'integer', 'min:0'],
        ]);

        $sale = $this->saleService->create($validated);

        return response()->json([
            'message' => 'Transaksi #'.$sale->nomor.' berhasil disimpan.',
            'sale' => $sale,
            'receipt_url' => route('pos.receipt', $sale),
        ]);
    }

    public function void(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:200'],
            'supervisor_pin' => ['nullable', 'string', 'max:10'],
        ]);

        $this->saleService->void($sale, $data['reason'], $data['supervisor_pin'] ?? null);

        return back()->with('success', 'Transaksi #'.$sale->nomor.' berhasil dibatalkan (Void) & stok dikembalikan.');
    }

    public function receipt(Sale $sale): View
    {
        $sale->load(['items.product', 'items.unit', 'customer', 'user']);

        return view('pos.receipt', [
            'sale' => $sale,
            'settings' => StoreSetting::allAsMap(),
        ]);
    }
}
