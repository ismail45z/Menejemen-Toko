<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'nama_satuan', 'isi_per_satuan', 'harga_eceran', 'harga_grosir', 'min_qty_grosir'])]
class ProductUnit extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'isi_per_satuan' => 'float',
            'harga_eceran' => 'integer',
            'harga_grosir' => 'integer',
            'min_qty_grosir' => 'float',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Harga per satuan ini, otomatis grosir bila qty memenuhi batas minimum grosir.
     */
    public function hargaUntuk(float $qty, bool $paksaGrosir = false): int
    {
        $grosir = $this->harga_grosir > 0 && ($paksaGrosir || ($this->min_qty_grosir > 0 && $qty >= $this->min_qty_grosir));

        return $grosir ? $this->harga_grosir : $this->harga_eceran;
    }
}
