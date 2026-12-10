<?php

namespace App\Services;

use App\Models\DebtPayment;
use App\Models\Sale;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menangani cicilan & pelunasan kasbon pelanggan dalam DB transaction.
 */
class DebtService
{
    public function bayarCicilan(Sale $sale, int $jumlah, string $metode = 'tunai', ?string $catatan = null): DebtPayment
    {
        return DB::transaction(function () use ($sale, $jumlah, $metode, $catatan): DebtPayment {
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            $sisa = $sale->sisaTagihan();

            if ($sisa <= 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Kasbon ini sudah lunas.',
                ]);
            }

            if ($jumlah <= 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Nominal pembayaran harus lebih dari 0.',
                ]);
            }

            $dibayar = min($sisa, $jumlah);

            $payment = DebtPayment::create([
                'sale_id' => $sale->id,
                'user_id' => Auth::id(),
                'tanggal' => now(),
                'jumlah' => $dibayar,
                'metode_bayar' => $metode,
                'catatan' => $catatan,
            ]);

            $totalDibayar = $sale->jumlah_dibayar + $dibayar;
            $sale->update([
                'jumlah_dibayar' => $totalDibayar,
                'status' => $totalDibayar >= $sale->total ? Sale::STATUS_LUNAS : Sale::STATUS_KASBON,
            ]);

            return $payment;
        });
    }
}
