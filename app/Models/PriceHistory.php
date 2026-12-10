<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'user_id', 'harga_lama', 'harga_baru', 'jenis', 'tanggal'])]
class PriceHistory extends Model
{
    protected $table = 'price_history';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga_lama' => 'integer',
            'harga_baru' => 'integer',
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
}
