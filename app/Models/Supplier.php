<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'telepon', 'alamat', 'kontak_person'])]
class Supplier extends Model
{
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    /**
     * Total utang dagang yang belum dibayar ke supplier ini.
     */
    public function sisaUtang(): int
    {
        return (int) $this->purchases()
            ->where('status', 'utang')
            ->selectRaw('COALESCE(SUM(total - jumlah_dibayar), 0) as sisa')
            ->value('sisa');
    }
}
