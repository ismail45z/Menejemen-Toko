<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nomor', 'customer_id', 'user_id', 'tanggal', 'tipe_harga', 'subtotal', 'diskon', 'total', 'metode_bayar', 'jumlah_dibayar', 'kembalian', 'jatuh_tempo', 'status', 'catatan', 'voided_at', 'void_reason', 'voided_by'])]
class Sale extends Model
{
    public const STATUS_LUNAS = 'lunas';

    public const STATUS_KASBON = 'kasbon';

    public const STATUS_VOID = 'void';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'jatuh_tempo' => 'date',
            'voided_at' => 'datetime',
            'subtotal' => 'integer',
            'diskon' => 'integer',
            'total' => 'integer',
            'jumlah_dibayar' => 'integer',
            'kembalian' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function debtPayments(): HasMany
    {
        return $this->hasMany(DebtPayment::class);
    }

    public function sisaTagihan(): int
    {
        return max(0, $this->total - $this->jumlah_dibayar);
    }

    public function laba(): int
    {
        return (int) $this->items->sum(fn (SaleItem $item) => $item->subtotal - ($item->harga_beli * $item->qty_dasar)) - $this->diskon;
    }
}
