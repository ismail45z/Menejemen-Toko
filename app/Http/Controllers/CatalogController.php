<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Katalog Web Publik untuk pelanggan memesan sembako via WhatsApp / Order Online.
 */
class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()->with(['category', 'units'])->where('is_active', true);

        if ($q = $request->query('q')) {
            $query->where('nama', 'like', "%{$q}%");
        }

        return view('catalog.index', [
            'products' => $query->orderBy('nama')->get(),
            'settings' => StoreSetting::allAsMap(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:120'],
            'telepon' => ['required', 'string', 'max:32'],
            'alamat' => ['required', 'string', 'max:255'],
            'metode_bayar' => ['required', 'in:cod,qris,transfer'],
            'items_text' => ['required', 'string'],
            'total' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $items = collect(preg_split('/[\r\n,]+/', $data['items_text']))
            ->map(fn ($s) => trim($s))
            ->filter()
            ->values()
            ->all();

        $seq = DeliveryOrder::query()->count() + 100;
        $order = DeliveryOrder::create([
            'nomor' => 'ORD-WEB-'.$seq,
            'nama_pelanggan' => $data['nama_pelanggan'],
            'telepon' => $data['telepon'],
            'alamat' => $data['alamat'],
            'sumber' => 'katalog_web',
            'metode_bayar' => $data['metode_bayar'],
            'status' => 'konfirmasi',
            'total' => (int) $data['total'],
            'items_json' => $items,
            'catatan' => $data['catatan'] ?? null,
        ]);

        return back()->with('order_success', [
            'nomor' => $order->nomor,
            'nama' => $order->nama_pelanggan,
            'total' => rupiah($order->total),
            'items' => implode(', ', $items),
        ]);
    }
}
