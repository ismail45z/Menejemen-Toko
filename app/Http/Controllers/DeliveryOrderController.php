<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryOrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $query = DeliveryOrder::query()->with('customer')->latest();

        if ($status && $status !== 'semua') {
            $query->where('status', $status);
        }

        $orders = $query->get();
        $all = DeliveryOrder::query()->get();

        return view('orders.index', [
            'orders' => $orders,
            'statusFilter' => $status ?: 'semua',
            'counts' => [
                'semua' => $all->count(),
                'konfirmasi' => $all->where('status', 'konfirmasi')->count(),
                'disiapkan' => $all->where('status', 'disiapkan')->count(),
                'diantar' => $all->where('status', 'diantar')->count(),
                'selesai' => $all->where('status', 'selesai')->count(),
            ],
            'totalNilai' => (int) $all->sum('total'),
            'customers' => Customer::query()->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'alamat' => ['required', 'string', 'max:255'],
            'jarak' => ['nullable', 'string', 'max:32'],
            'sumber' => ['required', 'in:whatsapp,katalog_web'],
            'metode_bayar' => ['required', 'in:cod,qris,transfer,kasbon'],
            'total' => ['required', 'integer', 'min:0'],
            'items_text' => ['required', 'string'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $items = collect(preg_split('/[\r\n,]+/', $data['items_text']))
            ->map(fn ($s) => trim($s))
            ->filter()
            ->values()
            ->all();

        $prefix = $data['sumber'] === 'whatsapp' ? 'ORD-WA-' : 'ORD-WEB-';
        $seq = DeliveryOrder::query()->count() + 82;

        DeliveryOrder::create([
            'nomor' => $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
            'nama_pelanggan' => $data['nama_pelanggan'],
            'telepon' => $data['telepon'] ?? null,
            'alamat' => $data['alamat'],
            'jarak' => ($data['jarak'] ?? null) ?: '500m',
            'sumber' => $data['sumber'],
            'metode_bayar' => $data['metode_bayar'],
            'status' => 'konfirmasi',
            'total' => (int) $data['total'],
            'items_json' => $items,
            'catatan' => $data['catatan'] ?? null,
        ]);

        return back()->with('success', 'Order pesan antar baru berhasil dibuat.');
    }

    public function updateStatus(Request $request, DeliveryOrder $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:konfirmasi,disiapkan,diantar,selesai,batal'],
            'kurir' => ['nullable', 'string', 'max:80'],
        ]);

        $order->update([
            'status' => $data['status'],
            'kurir' => $data['kurir'] ?? $order->kurir,
        ]);

        return back()->with('success', 'Status pesanan #'.$order->nomor.' diperbarui.');
    }
}
