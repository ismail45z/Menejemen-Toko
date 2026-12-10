<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StoreSetting;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $periode = $request->query('periode', 'hari');
        $start = match ($periode) {
            '7hari' => now()->subDays(6)->startOfDay(),
            'bulan' => now()->startOfMonth(),
            default => now()->startOfDay(),
        };

        $salesQuery = Sale::query()->where('status', '!=', Sale::STATUS_VOID)->where('tanggal', '>=', $start);
        $omzet = (int) (clone $salesQuery)->sum('total');
        $jumlahTransaksi = (clone $salesQuery)->count();

        $hpp = (int) SaleItem::query()
            ->whereHas('sale', fn ($q) => $q->where('status', '!=', Sale::STATUS_VOID)->where('tanggal', '>=', $start))
            ->selectRaw('COALESCE(SUM(harga_beli * qty_dasar), 0) as total_hpp')
            ->value('total_hpp');
        $diskonTotal = (int) (clone $salesQuery)->sum('diskon');
        $labaBersih = $omzet - $hpp - $diskonTotal;
        $marginPersen = $omzet > 0 ? round(($labaBersih / $omzet) * 100, 1) : 0;

        $kasbonAktif = Sale::query()
            ->with('customer')
            ->where('status', Sale::STATUS_KASBON)
            ->orderBy('jatuh_tempo')
            ->get();

        $totalPiutang = (int) $kasbonAktif->sum(fn (Sale $s) => $s->sisaTagihan());
        $pelangganKasbonAktif = $kasbonAktif->pluck('customer_id')->filter()->unique()->count();
        $jatuhTempoCount = $kasbonAktif->filter(fn (Sale $s) => $s->jatuh_tempo && $s->jatuh_tempo->lte(now()->endOfDay()))->count();

        $valuasiStok = (int) Product::query()
            ->selectRaw('COALESCE(SUM(stok * harga_beli), 0) as val')
            ->value('val');
        $totalSku = Product::query()->count();

        $stokMenipis = Product::query()
            ->with('category')
            ->stokMenipis()
            ->orderByRaw('(stok / NULLIF(stok_minimum, 0)) ASC')
            ->limit(6)
            ->get();

        // Tren Penjualan 7 Hari Terakhir: Grosir vs Eceran
        $hariIndo = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $weekly = [];
        $totalGrosirMinggu = 0;
        $totalEceranMinggu = 0;
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $grosir = (int) Sale::query()->whereDate('tanggal', $d)->where('tipe_harga', 'grosir')->sum('total');
            $eceran = (int) Sale::query()->whereDate('tanggal', $d)->where('tipe_harga', 'eceran')->sum('total');
            $totalGrosirMinggu += $grosir;
            $totalEceranMinggu += $eceran;
            $weekly[] = [
                'label' => $hariIndo[$d->dayOfWeek],
                'isToday' => $i === 0,
                'grosir' => $grosir,
                'eceran' => $eceran,
            ];
        }
        $maxWeekly = max(1, collect($weekly)->max(fn ($r) => max($r['grosir'], $r['eceran'])));
        $totalMinggu = max(1, $totalGrosirMinggu + $totalEceranMinggu);
        $porsiGrosir = round($totalGrosirMinggu / $totalMinggu * 100, 1);
        $porsiEceran = round($totalEceranMinggu / $totalMinggu * 100, 1);

        // Produk Terlaris
        $produkTerlaris = SaleItem::query()
            ->select('product_id', DB::raw('SUM(qty_dasar) as total_qty'), DB::raw('SUM(subtotal) as total_omzet'))
            ->whereHas('sale', fn ($q) => $q->where('tanggal', '>=', $start))
            ->groupBy('product_id')
            ->orderByDesc('total_omzet')
            ->with('product')
            ->limit(5)
            ->get();

        $plafonKasbon = (int) StoreSetting::getValue('plafon_kasbon', '10000000');
        $persenPlafon = $plafonKasbon > 0 ? min(100, round($totalPiutang / $plafonKasbon * 100, 1)) : 0;

        return view('dashboard', [
            'periode' => $periode,
            'omzet' => $omzet,
            'jumlahTransaksi' => $jumlahTransaksi,
            'labaBersih' => $labaBersih,
            'marginPersen' => $marginPersen,
            'totalPiutang' => $totalPiutang,
            'pelangganKasbonAktif' => $pelangganKasbonAktif,
            'jatuhTempoCount' => $jatuhTempoCount,
            'valuasiStok' => $valuasiStok,
            'totalSku' => $totalSku,
            'stokMenipis' => $stokMenipis,
            'kasbonKritis' => $kasbonAktif->take(4),
            'weekly' => $weekly,
            'maxWeekly' => $maxWeekly,
            'porsiGrosir' => $porsiGrosir,
            'porsiEceran' => $porsiEceran,
            'produkTerlaris' => $produkTerlaris,
            'plafonKasbon' => $plafonKasbon,
            'persenPlafon' => $persenPlafon,
            'defaultSupplier' => Supplier::query()->first(),
        ]);
    }
}
