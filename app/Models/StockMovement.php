<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['product_id', 'user_id', 'jenis', 'qty', 'stok_sebelum', 'stok_sesudah', 'referensi_type', 'referensi_id', 'keterangan', 'tanggal'])]
class StockMovement extends Model
{
    public const JENIS_MASUK = 'masuk';

    public const JENIS_KELUAR = 'keluar';

    public const JENIS_PENYESUAIAN = 'penyesuaian';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'float',
            'stok_sebelum' => 'float',
            'stok_sesudah' => 'float',
            'tanggal' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function referensi(): MorphTo
    {
        return $this->morphTo();
    }
}
