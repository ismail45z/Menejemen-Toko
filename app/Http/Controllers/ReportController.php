<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'ringkasan');
        $bulan = $request->query('bulan', now()->format('Y-m'));
        $start = \Carbon\Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        $salesQuery = Sale::query()->where('status', '!=', Sale::STATUS_VOID)->whereBetween('tanggal', [$start, $end]);
        $omzet = (int) (clone $salesQuery)->sum('total');
        $penjualanTunaiQris = (int) (clone $salesQuery)->whereIn('metode_bayar', ['tunai', 'qris', 'transfer'])->sum('total');
        $penjualanKasbonLunas = (int) (clone $salesQuery)->where('metode_bayar', 'kasbon')->sum('jumlah_dibayar');
        $diskonTotal = (int) (clone $salesQuery)->sum('diskon');

        $hpp = (int) SaleItem::query()
            ->whereHas('sale', fn ($q) => $q->where('status', '!=', Sale::STATUS_VOID)->whereBetween('tanggal', [$start, $end]))
            ->selectRaw('COALESCE(SUM(harga_beli * qty_dasar), 0) as total_hpp')
            ->value('total_hpp');

        $labaKotor = $omzet - $hpp - $diskonTotal;
        $bebanOps = (int) Expense::query()->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])->sum('jumlah');
        $labaBersih = $labaKotor - $bebanOps;

        $marginKotor = $omzet > 0 ? round($labaKotor / $omzet * 100, 1) : 0;
        $marginBersih = $omzet > 0 ? round($labaBersih / $omzet * 100, 1) : 0;
        $rasioHpp = $omzet > 0 ? round($hpp / $omzet * 100, 1) : 0;

        // Top 5 Komoditas Penyumbang Laba
        $topLaba = SaleItem::query()
            ->select(
                'product_id',
                DB::raw('SUM(qty_dasar) as total_qty'),
                DB::raw('SUM(subtotal) as total_omzet'),
                DB::raw('SUM(subtotal - (harga_beli * qty_dasar)) as total_laba')
            )
            ->whereHas('sale', fn ($q) => $q->whereBetween('tanggal', [$start, $end]))
            ->groupBy('product_id')
            ->orderByDesc('total_laba')
            ->with('product')
            ->limit(5)
            ->get();

        // Metode Pembayaran breakdown
        $totalTrx = max(1, (clone $salesQuery)->count());
        $tunaiCount = (clone $salesQuery)->where('metode_bayar', 'tunai')->count();
        $qrisCount = (clone $salesQuery)->whereIn('metode_bayar', ['qris', 'transfer'])->count();
        $kasbonCount = (clone $salesQuery)->where('metode_bayar', 'kasbon')->count();

        // Tren 6 bulan terakhir
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = (clone $start)->subMonths($i);
            $mStart = (clone $m)->startOfMonth();
            $mEnd = (clone $m)->endOfMonth();
            $mOmzet = (int) Sale::query()->whereBetween('tanggal', [$mStart, $mEnd])->sum('total');
            $mHpp = (int) SaleItem::query()
                ->whereHas('sale', fn ($q) => $q->whereBetween('tanggal', [$mStart, $mEnd]))
                ->selectRaw('COALESCE(SUM(harga_beli * qty_dasar), 0) as v')
                ->value('v');
            $mBeban = (int) Expense::query()->whereBetween('tanggal', [$mStart->toDateString(), $mEnd->toDateString()])->sum('jumlah');
            $trend[] = [
                'label' => $m->translatedFormat('M'),
                'omzet' => $mOmzet,
                'laba' => max(0, $mOmzet - $mHpp - $mBeban),
            ];
        }
        $maxTrend = max(1, collect($trend)->max('omzet'));

        $expenses = Expense::query()->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])->latest('tanggal')->get();
        $recentSales = (clone $salesQuery)->with(['customer', 'user', 'items'])->latest('tanggal')->limit(25)->get();

        return view('reports.index', [
            'tab' => $tab,
            'bulan' => $bulan,
            'bulanLabel' => $start->translatedFormat('F Y'),
            'omzet' => $omzet,
            'hpp' => $hpp,
            'labaKotor' => $labaKotor,
            'bebanOps' => $bebanOps,
            'labaBersih' => $labaBersih,
            'marginKotor' => $marginKotor,
            'marginBersih' => $marginBersih,
            'rasioHpp' => $rasioHpp,
            'penjualanTunaiQris' => $penjualanTunaiQris,
            'penjualanKasbonLunas' => $penjualanKasbonLunas,
            'topLaba' => $topLaba,
            'totalTrx' => (clone $salesQuery)->count(),
            'persenTunai' => round($tunaiCount / $totalTrx * 100),
            'persenQris' => round($qrisCount / $totalTrx * 100),
            'persenKasbon' => round($kasbonCount / $totalTrx * 100),
            'trend' => $trend,
            'maxTrend' => $maxTrend,
            'expenses' => $expenses,
            'recentSales' => $recentSales,
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:140'],
            'kategori' => ['required', 'in:gaji,listrik,sewa,perlengkapan,operasional'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        Expense::create([
            ...$data,
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'Pengeluaran operasional berhasil dicatat.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $bulan = $request->query('bulan', now()->format('Y-m'));
        $start = \Carbon\Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        $sales = Sale::query()->with(['customer', 'user'])->whereBetween('tanggal', [$start, $end])->latest('tanggal')->get();

        return response()->streamDownload(function () use ($sales): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nomor', 'Tanggal', 'Pelanggan', 'Kasir', 'Tipe', 'Metode', 'Total', 'Dibayar', 'Status']);
            foreach ($sales as $s) {
                fputcsv($out, [
                    $s->nomor,
                    $s->tanggal->format('Y-m-d H:i'),
                    $s->customer?->nama ?? 'Pelanggan Umum',
                    $s->user?->name ?? '-',
                    $s->tipe_harga,
                    $s->metode_bayar,
                    $s->total,
                    $s->jumlah_dibayar,
                    $s->status,
                ]);
            }
            fclose($out);
        }, "laporan-penjualan-{$bulan}.csv");
    }

    public function shiftReport(Request $request): View
    {
        $tanggal = $request->query('tanggal', now()->toDateString());
        $sales = Sale::query()
            ->with(['user', 'customer'])
            ->whereDate('tanggal', $tanggal)
            ->orderBy('tanggal')
            ->get();

        $aktif = $sales->where('status', '!=', Sale::STATUS_VOID);
        $voids = $sales->where('status', Sale::STATUS_VOID);

        return view('reports.shift', [
            'tanggal' => $tanggal,
            'sales' => $sales,
            'totalTunai' => (int) $aktif->where('metode_bayar', 'tunai')->sum('total'),
            'totalQris' => (int) $aktif->whereIn('metode_bayar', ['qris', 'transfer'])->sum('total'),
            'totalKasbon' => (int) $aktif->where('metode_bayar', 'kasbon')->sum(fn (Sale $s) => $s->sisaTagihan()),
            'totalOmzet' => (int) $aktif->sum('total'),
            'totalVoid' => (int) $voids->sum('total'),
            'jumlahVoid' => $voids->count(),
            'settings' => \App\Models\StoreSetting::allAsMap(),
        ]);
    }
}
