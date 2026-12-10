<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DebtPayment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\DebtService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KasbonController extends Controller
{
    public function __construct(public DebtService $debtService) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'pelanggan');
        $filter = $request->query('filter', 'semua');
        $search = $request->query('q');

        $query = Sale::query()
            ->with(['customer', 'items.product', 'debtPayments'])
            ->where(function ($q) {
                $q->where('metode_bayar', 'kasbon')
                    ->orWhere('status', Sale::STATUS_KASBON);
            });

        if ($search) {
            $query->whereHas('customer', fn ($c) => $c->where('nama', 'like', "%{$search}%")->orWhere('telepon', 'like', "%{$search}%"));
        }

        if ($filter === 'belum_lunas') {
            $query->where('status', Sale::STATUS_KASBON);
        } elseif ($filter === 'jatuh_tempo') {
            $query->where('status', Sale::STATUS_KASBON)->whereDate('jatuh_tempo', today());
        } elseif ($filter === 'tertunggak') {
            $query->where('status', Sale::STATUS_KASBON)->whereDate('jatuh_tempo', '<', today());
        } elseif ($filter === 'lunas') {
            $query->where('status', Sale::STATUS_LUNAS);
        }

        $kasbonList = $query->orderByRaw("CASE WHEN status = 'kasbon' THEN 0 ELSE 1 END")
            ->orderBy('jatuh_tempo')
            ->paginate(12)
            ->withQueryString();

        $allAktif = Sale::query()->where('status', Sale::STATUS_KASBON)->get();
        $totalPiutang = (int) $allAktif->sum(fn (Sale $s) => $s->sisaTagihan());
        $tertunggakList = $allAktif->filter(fn (Sale $s) => $s->jatuh_tempo && $s->jatuh_tempo->lte(now()->endOfDay()));
        $totalTertunggak = (int) $tertunggakList->sum(fn (Sale $s) => $s->sisaTagihan());
        $pelunasanBulanIni = (int) DebtPayment::query()->where('tanggal', '>=', now()->startOfMonth())->sum('jumlah');
        $jumlahCicilanBulanIni = DebtPayment::query()->where('tanggal', '>=', now()->startOfMonth())->count();

        $utangSupplier = Purchase::query()
            ->with('supplier')
            ->where('status', 'utang')
            ->orderBy('jatuh_tempo')
            ->get();

        return view('kasbon.index', [
            'tab' => $tab,
            'filter' => $filter,
            'kasbonList' => $kasbonList,
            'totalPiutang' => $totalPiutang,
            'pelangganAktifCount' => $allAktif->pluck('customer_id')->filter()->unique()->count(),
            'totalTertunggak' => $totalTertunggak,
            'tertunggakCount' => $tertunggakList->count(),
            'pelunasanBulanIni' => $pelunasanBulanIni,
            'jumlahCicilanBulanIni' => $jumlahCicilanBulanIni,
            'utangSupplier' => $utangSupplier,
            'customers' => Customer::query()->orderBy('nama')->get(),
        ]);
    }

    public function pay(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'metode_bayar' => ['required', 'in:tunai,transfer,qris'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        $this->debtService->bayarCicilan($sale, (int) $data['jumlah'], $data['metode_bayar'], $data['catatan'] ?? null);

        return back()->with('success', 'Pembayaran cicilan kasbon #'.$sale->nomor.' berhasil dicatat.');
    }
}
