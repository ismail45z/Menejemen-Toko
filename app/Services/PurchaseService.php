<?php

namespace App\Services;

use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menangani pembelian barang dari supplier secara atomik:
 * - catat faktur & item pembelian
 * - tambah stok via StockService
 * - perbarui harga beli & tanggal kedaluwarsa produk + riwayat harga
 * - pelunasan utang dagang ke supplier
 */
class PurchaseService
{
    public function __construct(public StockService $stockService) {}

    /**
     * @param  array{
     *   supplier_id: int,
     *   tanggal?: string|null,
     *   jumlah_dibayar?: int,
     *   jatuh_tempo?: string|null,
     *   catatan?: string|null,
     *   items: list<array{product_id: int, qty: float|int, harga_beli: int, tgl_kedaluwarsa?: string|null}>
     * }  $data
     */
    public function create(array $data): Purchase
    {
        return DB::transaction(function () use ($data): Purchase {
            $prepared = [];
            $total = 0;

            foreach ($data['items'] as $row) {
                $qty = (float) $row['qty'];
                $hargaBeli = (int) $row['harga_beli'];
                if ($qty <= 0) {
                    continue;
                }
                $product = Product::query()->lockForUpdate()->findOrFail($row['product_id']);
                $subtotal = (int) round($qty * $hargaBeli);
                $total += $subtotal;

                $prepared[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'harga_beli' => $hargaBeli,
                    'subtotal' => $subtotal,
                    'tgl_kedaluwarsa' => $row['tgl_kedaluwarsa'] ?? null,
                ];
            }

            if ($prepared === []) {
                throw ValidationException::withMessages([
                    'items' => 'Minimal satu barang harus ditambahkan.',
                ]);
            }

            $dibayar = min($total, max(0, (int) ($data['jumlah_dibayar'] ?? $total)));
            $status = $dibayar >= $total ? 'lunas' : 'utang';

            $prefix = 'PO-'.now()->format('Ymd').'-';
            $last = Purchase::query()
                ->where('nomor', 'like', $prefix.'%')
                ->orderByDesc('nomor')
                ->value('nomor');
            $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            $purchase = Purchase::create([
                'nomor' => $prefix.str_pad((string) $seq, 2, '0', STR_PAD_LEFT),
                'supplier_id' => $data['supplier_id'],
                'user_id' => Auth::id(),
                'tanggal' => $data['tanggal'] ?? now(),
                'total' => $total,
                'jumlah_dibayar' => $dibayar,
                'jatuh_tempo' => $status === 'utang' ? ($data['jatuh_tempo'] ?? now()->addDays(14)->toDateString()) : null,
                'status' => $status,
                'catatan' => $data['catatan'] ?? null,
            ]);

            foreach ($prepared as $item) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product']->id,
                    'qty' => $item['qty'],
                    'harga_beli' => $item['harga_beli'],
                    'subtotal' => $item['subtotal'],
                    'tgl_kedaluwarsa' => $item['tgl_kedaluwarsa'],
                ]);

                if ($item['product']->harga_beli !== $item['harga_beli']) {
                    PriceHistory::create([
                        'product_id' => $item['product']->id,
                        'user_id' => Auth::id(),
                        'harga_lama' => $item['product']->harga_beli,
                        'harga_baru' => $item['harga_beli'],
                        'jenis' => 'beli',
                        'tanggal' => now(),
                    ]);
                }

                $updates = ['harga_beli' => $item['harga_beli']];
                if (! empty($item['tgl_kedaluwarsa'])) {
                    $updates['tgl_kedaluwarsa'] = $item['tgl_kedaluwarsa'];
                }
                $item['product']->update($updates);

                $this->stockService->masuk(
                    $item['product'],
                    $item['qty'],
                    'Pembelian #'.$purchase->nomor,
                    $purchase,
                );
            }

            return $purchase->load(['supplier', 'items.product']);
        });
    }

    public function bayarUtang(Purchase $purchase, int $jumlah): Purchase
    {
        return DB::transaction(function () use ($purchase, $jumlah): Purchase {
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            $sisa = $purchase->sisaUtang();
            $bayar = min($sisa, max(0, $jumlah));

            $baru = $purchase->jumlah_dibayar + $bayar;
            $purchase->update([
                'jumlah_dibayar' => $baru,
                'status' => $baru >= $purchase->total ? 'lunas' : 'utang',
            ]);

            return $purchase;
        });
    }
}
