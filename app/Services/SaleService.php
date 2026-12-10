<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menangani transaksi penjualan (POS) & void secara atomik dalam DB transaction:
 * - validasi stok (mengikuti pengaturan izinkan_stok_minus)
 * - otorisasi PIN supervisor untuk diskon > 5% (bagi non-admin) & void transaksi
 * - hitung harga eceran/grosir + konversi multi-satuan
 * - kurangi/kembalikan stok lewat StockService
 */
class SaleService
{
    public function __construct(public StockService $stockService) {}

    /**
     * @param  array{
     *   customer_id?: int|null,
     *   tipe_harga?: string,
     *   diskon?: int,
     *   supervisor_pin?: string|null,
     *   metode_bayar: string,
     *   jumlah_dibayar?: int,
     *   jatuh_tempo?: string|null,
     *   catatan?: string|null,
     *   items: list<array{product_id: int, unit_id?: int|null, qty: float|int, harga?: int|null}>
     * }  $data
     */
    public function create(array $data): Sale
    {
        return DB::transaction(function () use ($data): Sale {
            $tipeHarga = $data['tipe_harga'] ?? 'eceran';
            $diskon = max(0, (int) ($data['diskon'] ?? 0));
            $metode = $data['metode_bayar'];
            $customer = ! empty($data['customer_id']) ? Customer::query()->find($data['customer_id']) : null;
            $allowNegativeStock = StoreSetting::getValue('izinkan_stok_minus', '0') === '1';

            if ($metode === 'kasbon' && ! $customer) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Pelanggan wajib dipilih untuk transaksi kasbon.',
                ]);
            }

            $preparedItems = [];
            $subtotal = 0;

            foreach ($data['items'] as $row) {
                $product = Product::query()->lockForUpdate()->findOrFail($row['product_id']);
                $unit = ! empty($row['unit_id']) ? ProductUnit::query()->where('product_id', $product->id)->find($row['unit_id']) : null;
                $qty = (float) $row['qty'];

                if ($qty <= 0) {
                    continue;
                }

                $isiPerSatuan = $unit ? $unit->isi_per_satuan : 1.0;
                $qtyDasar = round($qty * $isiPerSatuan, 3);

                if (! $allowNegativeStock && $product->stok < $qtyDasar) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->nama} tidak mencukupi (tersedia ".qty($product->stok)." {$product->satuan}, dibutuhkan ".qty($qtyDasar)." {$product->satuan}).",
                    ]);
                }

                $harga = isset($row['harga']) && (int) $row['harga'] > 0
                    ? (int) $row['harga']
                    : ($unit ? $unit->hargaUntuk($qty, $tipeHarga === 'grosir') : $product->harga_jual);

                $lineSubtotal = (int) round($qty * $harga);
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'product' => $product,
                    'unit' => $unit,
                    'qty' => $qty,
                    'qty_dasar' => $qtyDasar,
                    'harga' => $harga,
                    'harga_beli' => $product->harga_beli,
                    'subtotal' => $lineSubtotal,
                ];
            }

            if ($preparedItems === []) {
                throw ValidationException::withMessages([
                    'items' => 'Keranjang belanja masih kosong.',
                ]);
            }

            // Otorisasi PIN Supervisor bila kasir memberi diskon > 5%
            $user = Auth::user();
            if ($diskon > 0 && $subtotal > 0 && ($diskon / $subtotal) > 0.05 && $user && ! $user->isAdmin()) {
                $pin = (string) ($data['supervisor_pin'] ?? '');
                if (! $this->verifySupervisorPin($pin)) {
                    throw ValidationException::withMessages([
                        'supervisor_pin' => 'Diskon di atas 5% memerlukan PIN Supervisor/Admin yang valid.',
                    ]);
                }
            }

            $total = max(0, $subtotal - $diskon);
            $jumlahDibayar = $metode === 'kasbon'
                ? max(0, (int) ($data['jumlah_dibayar'] ?? 0))
                : max($total, (int) ($data['jumlah_dibayar'] ?? $total));

            $isKasbon = $metode === 'kasbon' || $jumlahDibayar < $total;
            $kembalian = $isKasbon ? 0 : max(0, $jumlahDibayar - $total);

            if ($isKasbon && $customer && $customer->batas_kasbon > 0) {
                $sisaBaru = $customer->sisaKasbon() + ($total - $jumlahDibayar);
                if ($sisaBaru > $customer->batas_kasbon) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Melebihi batas kasbon pelanggan ('.rupiah($customer->batas_kasbon).').',
                    ]);
                }
            }

            $sale = Sale::create([
                'nomor' => $this->generateNomor(),
                'customer_id' => $customer?->id,
                'user_id' => Auth::id(),
                'tanggal' => now(),
                'tipe_harga' => $tipeHarga,
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total' => $total,
                'metode_bayar' => $metode,
                'jumlah_dibayar' => min($jumlahDibayar, $total),
                'kembalian' => $kembalian,
                'jatuh_tempo' => $isKasbon ? ($data['jatuh_tempo'] ?? now()->addDays(7)->toDateString()) : null,
                'status' => $isKasbon ? Sale::STATUS_KASBON : Sale::STATUS_LUNAS,
                'catatan' => $data['catatan'] ?? null,
            ]);

            foreach ($preparedItems as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product']->id,
                    'unit_id' => $item['unit']?->id,
                    'qty' => $item['qty'],
                    'qty_dasar' => $item['qty_dasar'],
                    'harga' => $item['harga'],
                    'harga_beli' => $item['harga_beli'],
                    'subtotal' => $item['subtotal'],
                ]);

                $this->stockService->keluar(
                    $item['product'],
                    $item['qty_dasar'],
                    'Penjualan POS #'.$sale->nomor,
                    $sale,
                );
            }

            if ($customer && ! $isKasbon && $total >= 10000) {
                $poinBaru = (int) floor($total / 10000);
                $customer->increment('poin', $poinBaru);
            }

            return $sale->load(['items.product', 'items.unit', 'customer', 'user']);
        });
    }

    /**
     * Void / batalkan transaksi dan kembalikan stok secara atomik.
     */
    public function void(Sale $sale, string $reason, ?string $supervisorPin = null): Sale
    {
        return DB::transaction(function () use ($sale, $reason, $supervisorPin): Sale {
            $sale = Sale::query()->with('items.product')->lockForUpdate()->findOrFail($sale->id);

            if ($sale->status === Sale::STATUS_VOID) {
                throw ValidationException::withMessages([
                    'sale' => 'Transaksi ini sudah dibatalkan sebelumnya.',
                ]);
            }

            $user = Auth::user();
            if ($user && ! $user->isAdmin() && ! $this->verifySupervisorPin((string) $supervisorPin)) {
                throw ValidationException::withMessages([
                    'supervisor_pin' => 'Pembatalan transaksi memerlukan PIN Supervisor/Admin yang valid.',
                ]);
            }

            foreach ($sale->items as $item) {
                if ($item->product) {
                    $this->stockService->masuk(
                        $item->product,
                        $item->qty_dasar > 0 ? $item->qty_dasar : $item->qty,
                        'Void/Retur Struk #'.$sale->nomor.' ('.$reason.')',
                        $sale,
                    );
                }
            }

            $sale->update([
                'status' => Sale::STATUS_VOID,
                'voided_at' => now(),
                'void_reason' => $reason,
                'voided_by' => Auth::id(),
            ]);

            return $sale;
        });
    }

    public function verifySupervisorPin(string $pin): bool
    {
        if ($pin === '') {
            return false;
        }

        $admins = User::query()->where('role', User::ROLE_ADMIN)->where('is_active', true)->get();
        foreach ($admins as $admin) {
            if ($admin->verifyPin($pin)) {
                return true;
            }
        }

        return false;
    }

    private function generateNomor(): string
    {
        $prefix = 'TRX-'.now()->format('Ymd').'-';
        $last = Sale::query()
            ->where('nomor', 'like', $prefix.'%')
            ->orderByDesc('nomor')
            ->value('nomor');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
