@extends('layouts.app')

@section('title', 'Buku Kasbon & Utang Piutang')

@section('content')
<div class="space-y-5" x-data="{ paySale: null, historySale: null }">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-semibold text-[#6e7977] uppercase">Buku Besar Warung • Kasbon Langganan</div>
            <h1 class="font-display font-bold text-2xl text-[#131b2e] mt-1">Buku Kasbon & Utang Piutang</h1>
            <p class="text-sm text-[#6e7977] mt-0.5">Pencatatan utang belanja langganan, pemantauan jatuh tempo, rekam cicilan bertahap, & penagihan WA.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pos.index') }}" class="px-4 py-2 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-xs font-semibold transition">
                + Catat Kasbon Baru (POS)
            </a>
        </div>
    </div>

    {{-- Tab Switcher --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('kasbon.index', ['tab' => 'pelanggan']) }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'pelanggan' ? 'bg-white text-[#005c55] shadow-xs border border-[#005c55]/20' : 'bg-[#f2f3ff] text-[#3e4947]' }}">
            Kasbon Pelanggan (Piutang Usaha) <span class="ml-1 bg-[#e6f4f1] text-[#005c55] px-1.5 py-0.5 rounded-full">{{ $pelangganAktifCount }}</span>
        </a>
        <a href="{{ route('kasbon.index', ['tab' => 'supplier']) }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'supplier' ? 'bg-white text-[#005c55] shadow-xs border border-[#005c55]/20' : 'bg-[#f2f3ff] text-[#3e4947]' }}">
            Hutang Dagang ke Supplier <span class="ml-1 bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded-full">{{ $utangSupplier->count() }} PO</span>
        </a>
    </div>

    {{-- 3 KPI Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Total Piutang Belum Lunas</div>
            <div class="font-display font-bold text-2xl text-[#005c55] mt-2">{{ rupiah($totalPiutang) }}</div>
            <div class="text-xs text-[#6e7977] mt-1">{{ $pelangganAktifCount }} Pelanggan Langganan Aktif</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Jatuh Tempo & Tertunggak</div>
            <div class="font-display font-bold text-2xl text-[#893a00] mt-2">{{ rupiah($totalTertunggak) }}</div>
            <div class="text-xs text-red-600 font-medium mt-1">{{ $tertunggakCount }} Tagihan perlu dihubungi</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Pelunasan Diterima Bulan Ini</div>
            <div class="font-display font-bold text-2xl text-[#00714d] mt-2">{{ rupiah($pelunasanBulanIni) }}</div>
            <div class="text-xs text-[#6e7977] mt-1">{{ $jumlahCicilanBulanIni }} transaksi pembayaran dibukukan</div>
        </div>
    </div>

    @if ($tab === 'pelanggan')
        {{-- Filter & Search --}}
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('kasbon.index') }}" class="flex items-center gap-2 flex-1 min-w-[220px]">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama langganan atau No WA..."
                       class="w-full px-3.5 py-2 rounded-xl bg-[#f2f3ff] text-xs focus:outline-none">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#005c55] text-white text-xs font-semibold">Cari</button>
            </form>
            <div class="flex flex-wrap gap-1.5 text-xs">
                @foreach (['semua' => 'Semua', 'belum_lunas' => 'Belum Lunas', 'jatuh_tempo' => 'Jatuh Tempo', 'tertunggak' => 'Tertunggak', 'lunas' => 'Lunas'] as $k => $lbl)
                    <a href="{{ route('kasbon.index', ['filter' => $k]) }}"
                       class="px-3 py-1.5 rounded-lg font-semibold {{ $filter === $k ? 'bg-[#005c55] text-white' : 'bg-[#f2f3ff] text-[#3e4947]' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Table Kasbon Pelanggan --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#f7f8ff] text-[10px] font-semibold uppercase tracking-wider text-[#6e7977] border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Pelanggan Langganan</th>
                            <th class="px-4 py-3 text-right">Total & Sisa Utang</th>
                            <th class="px-4 py-3">Transaksi & Komoditas</th>
                            <th class="px-4 py-3 text-center">Jatuh Tempo</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($kasbonList as $k)
                            @php
                                $sisa = $k->sisaTagihan();
                                $telat = $k->status === 'kasbon' && $k->jatuh_tempo && $k->jatuh_tempo->lt(today());
                                $hariIni = $k->status === 'kasbon' && $k->jatuh_tempo && $k->jatuh_tempo->isToday();
                                $waPhone = preg_replace('/[^0-9]/', '', $k->customer?->telepon ?? '');
                                if (str_starts_with($waPhone, '0')) $waPhone = '62' . substr($waPhone, 1);
                                $waMsg = urlencode("Assalamualaikum {$k->customer?->nama}, mengingatkan tagihan kasbon #{$k->nomor} sisa " . rupiah($sisa) . " di Toko Berkah Jaya Sembako. Terima kasih.");
                            @endphp
                            <tr class="hover:bg-[#faf8ff]">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-8 h-8 rounded-full bg-[#e6f4f1] text-[#005c55] font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ $k->customer?->inisial() ?? 'PL' }}
                                        </span>
                                        <div>
                                            <div class="font-bold text-[#131b2e]">{{ $k->customer?->nama ?? 'Pelanggan' }}</div>
                                            <div class="text-[11px] text-[#6e7977]">{{ $k->customer?->telepon ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="font-display font-bold text-sm {{ $sisa > 0 ? 'text-[#893a00]' : 'text-[#00714d]' }}">{{ rupiah($sisa) }}</div>
                                    <div class="text-[10px] text-[#6e7977]">Total: {{ rupiah($k->total) }} • Dibayar: {{ rupiah($k->jumlah_dibayar) }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-[#131b2e]">{{ $k->tanggal->format('d M Y') }} <span class="font-mono text-[10px] text-[#6e7977]">#{{ $k->nomor }}</span></div>
                                    <div class="text-[11px] text-[#6e7977] truncate max-w-[240px]">
                                        {{ $k->items->map(fn($i) => ($i->product?->nama ?? '') . ' × ' . qty($i->qty))->implode(', ') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <div class="font-semibold {{ $telat ? 'text-red-600' : 'text-[#131b2e]' }}">{{ $k->jatuh_tempo?->format('d M Y') ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if ($k->status === 'lunas')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800">Lunas</span>
                                    @elseif ($telat)
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-red-100 text-red-700">Telat {{ $k->jatuh_tempo->diffInDays(today()) }} Hari</span>
                                    @elseif ($hariIni)
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">Hari Ini</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700">Berjalan Lancar</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1">
                                    @php
                                        $histData = [
                                            'nomor' => $k->nomor,
                                            'nama' => $k->customer?->nama ?? 'Pelanggan',
                                            'payments' => $k->debtPayments->map(fn($dp) => [
                                                'tanggal' => $dp->tanggal->format('d M Y H:i'),
                                                'jumlah' => rupiah($dp->jumlah),
                                                'metode' => strtoupper($dp->metode_bayar),
                                                'catatan' => $dp->catatan ?? '-',
                                            ])->values()->all(),
                                        ];
                                    @endphp
                                    <button type="button" @click="historySale = {{ Js::from($histData) }}"
                                            class="px-2.5 py-1.5 rounded-lg bg-[#eaedff] text-[#131b2e] text-[11px] font-semibold">
                                        Riwayat ({{ $k->debtPayments->count() }})
                                    </button>
                                    @if ($sisa > 0)
                                        <button type="button"
                                                @click="paySale = { nomor: '{{ $k->nomor }}', nama: {{ Js::from($k->customer?->nama ?? 'Pelanggan') }}, sisa: {{ $sisa }}, url: '{{ route('kasbon.pay', $k) }}' }"
                                                class="px-3 py-1.5 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-[11px] font-semibold">
                                            Catat Bayar / Cicil
                                        </button>
                                        @if ($waPhone)
                                            <a href="https://wa.me/{{ $waPhone }}?text={{ $waMsg }}" target="_blank"
                                               class="inline-block px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-semibold">WA</a>
                                        @endif
                                    @else
                                        <a href="{{ route('pos.receipt', $k) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-[#f2f3ff] text-[#3e4947] text-[11px] font-semibold">Struk</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-[#6e7977]">Belum ada data kasbon.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-100">{{ $kasbonList->links() }}</div>
        </div>
    @else
        {{-- Tab Utang Dagang Supplier --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#f7f8ff] text-[10px] font-semibold uppercase text-[#6e7977] border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">No. Faktur</th>
                        <th class="px-4 py-3">Supplier</th>
                        <th class="px-4 py-3 text-right">Sisa Utang</th>
                        <th class="px-4 py-3 text-center">Jatuh Tempo</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($utangSupplier as $po)
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold text-[#005c55]">#{{ $po->nomor }}</td>
                            <td class="px-4 py-3 font-semibold text-[#131b2e]">{{ $po->supplier?->nama }}</td>
                            <td class="px-4 py-3 text-right font-bold text-red-600">{{ rupiah($po->sisaUtang()) }}</td>
                            <td class="px-4 py-3 text-center">{{ $po->jatuh_tempo?->format('d M Y') ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('purchases.index', ['tab' => 'utang']) }}" class="px-3 py-1.5 rounded-lg bg-[#005c55] text-white text-[11px] font-semibold">Bayar di Pembelian</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-[#6e7977]">Tidak ada utang dagang ke supplier.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- Modal Catat Cicilan --}}
    <div x-show="paySale" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" :action="paySale?.url" class="bg-white rounded-2xl max-w-sm w-full p-6 space-y-4 shadow-xl">
            @csrf
            <h3 class="font-display font-bold text-base text-[#131b2e]">Catat Pembayaran / Cicilan Kasbon</h3>
            <div class="p-3 rounded-xl bg-[#f2f3ff] text-xs space-y-0.5">
                <div class="font-bold text-[#131b2e]" x-text="paySale?.nama"></div>
                <div class="text-[#6e7977]">Sisa tagihan: <strong class="text-[#893a00]" x-text="'Rp ' + Number(paySale?.sisa || 0).toLocaleString('id-ID')"></strong></div>
            </div>
            <div class="space-y-3 text-xs">
                <div>
                    <label class="font-semibold text-[#3e4947]">Nominal Bayar (Rp) *</label>
                    <input type="number" name="jumlah" :value="paySale?.sisa" min="1" :max="paySale?.sisa" required
                           class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200 font-bold">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Metode Pembayaran</label>
                    <select name="metode_bayar" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                    </select>
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Catatan</label>
                    <input type="text" name="catatan" placeholder="Cicilan / Pelunasan" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="paySale = null" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white text-xs font-semibold">Simpan Pembayaran</button>
            </div>
        </form>
    </div>

    {{-- Modal Riwayat Cicilan Kasbon --}}
    <div x-show="historySale" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="font-display font-bold text-base text-[#131b2e]">Riwayat Cicilan #<span x-text="historySale?.nomor"></span></h3>
                    <div class="text-[#005c55] font-semibold" x-text="historySale?.nama"></div>
                </div>
                <button type="button" @click="historySale = null" class="text-slate-400 text-lg">×</button>
            </div>
            <div class="space-y-2 max-h-64 overflow-y-auto">
                <template x-if="(historySale?.payments || []).length === 0">
                    <div class="py-6 text-center text-[#6e7977]">Belum ada pembayaran cicilan untuk bon ini.</div>
                </template>
                <template x-for="(p, i) in (historySale?.payments || [])" :key="i">
                    <div class="p-3 rounded-xl bg-[#f7f8ff] flex items-center justify-between">
                        <div>
                            <div class="font-bold text-[#00714d]" x-text="p.jumlah"></div>
                            <div class="text-[10px] text-[#6e7977]" x-text="p.tanggal + ' • ' + p.catatan"></div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-[#eaedff] text-[10px] font-semibold" x-text="p.metode"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
