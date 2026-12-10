<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'telepon', 'alamat', 'tipe', 'is_member', 'poin', 'batas_kasbon'])]
class Customer extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_member' => 'boolean',
            'poin' => 'integer',
            'batas_kasbon' => 'integer',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Penjualan kasbon yang belum lunas.
     */
    public function kasbonAktif(): HasMany
    {
        return $this->hasMany(Sale::class)->where('status', Sale::STATUS_KASBON);
    }

    public function sisaKasbon(): int
    {
        return (int) $this->kasbonAktif()
            ->selectRaw('COALESCE(SUM(total - jumlah_dibayar), 0) as sisa')
            ->value('sisa');
    }

    public function inisial(): string
    {
        $words = preg_split('/\s+/', trim(preg_replace('/[^\pL\s]/u', '', $this->nama)));

        return mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).mb_substr($words[1] ?? '', 0, 1));
    }
}
