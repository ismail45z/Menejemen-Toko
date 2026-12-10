<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu untuk mengubah stok produk.
 * Setiap perubahan stok dicatat ke stock_movements dalam DB transaction.
 */
class StockService
{
    /**
     * Tambah stok (pembelian / stok masuk manual).
     */
    public function masuk(Product $product, float $qty, ?string $keterangan = null, ?Model $referensi = null): StockMovement
    {
        return $this->ubah($product, abs($qty), StockMovement::JENIS_MASUK, $keterangan, $referensi);
    }

    /**
     * Kurangi stok (penjualan / stok keluar manual).
     */
    public function keluar(Product $product, float $qty, ?string $keterangan = null, ?Model $referensi = null): StockMovement
    {
        return $this->ubah($product, -abs($qty), StockMovement::JENIS_KELUAR, $keterangan, $referensi);
    }

    /**
     * Stok opname: set stok ke jumlah fisik, selisihnya dicatat sebagai penyesuaian.
     */
    public function sesuaikan(Product $product, float $stokFisik, ?string $keterangan = null, ?Model $referensi = null): StockMovement
    {
        return DB::transaction(function () use ($product, $stokFisik, $keterangan, $referensi) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            return $this->ubah($product, $stokFisik - $product->stok, StockMovement::JENIS_PENYESUAIAN, $keterangan, $referensi);
        });
    }

    private function ubah(Product $product, float $delta, string $jenis, ?string $keterangan, ?Model $referensi): StockMovement
    {
        return DB::transaction(function () use ($product, $delta, $jenis, $keterangan, $referensi) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $sebelum = $product->stok;
            $sesudah = round($sebelum + $delta, 3);

            $product->update(['stok' => $sesudah]);

            return StockMovement::create([
                'product_id' => $product->id,
                'user_id' => Auth::id(),
                'jenis' => $jenis,
                'qty' => $delta,
                'stok_sebelum' => $sebelum,
                'stok_sesudah' => $sesudah,
                'referensi_type' => $referensi?->getMorphClass(),
                'referensi_id' => $referensi?->getKey(),
                'keterangan' => $keterangan,
                'tanggal' => now(),
            ]);
        });
    }
}
