@extends('layouts.app')

@section('title', 'Laporan Keuangan & Laba Rugi')

@section('content')
<div class="space-y-5" x-data="{ modalExpense: false }">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-semibold text-[#6e7977] uppercase">Manajemen • Analisis & Pembukuan</div>
            <h1 class="font-display font-bold text-2xl text-[#131b2e] mt-1">Laporan Keuangan & Laba Rugi</h1>
            <p class="text-sm text-[#6e7977] mt-0.5">Pantau performa penjualan, margin laba bersih, pengeluaran operasional warung, dan perputaran stok.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 no-print">
            <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="month" name="bulan" value="{{ $bulan }}" onchange="this.form.submit()"
                       class="px-3 py-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold">
            </form>
            <a href="{{ route('reports.shift') }}" class="px-3.5 py-2 rounded-lg bg-[#eaedff] hover:bg-[#dce1ff] text-xs font-semibold text-[#131b2e]">Laporan Tutup Shift</a>
            <a href="{{ route('reports.export', ['bulan' => $bulan]) }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 hover:bg-[#f2f3ff] text-xs font-semibold text-[#131b2e]">Export CSV</a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-[#005c55] text-white text-xs font-semibold">Cetak PDF</button>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Total Omzet ({{ $bulanLabel }})</div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-1.5">{{ rupiah($omzet) }}</div>
            <div class="text-[11px] text-[#00714d] font-semibold mt-1">{{ $totalTrx }} Transaksi</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Harga Pokok Penjualan (HPP)</div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-1.5">{{ rupiah($hpp) }}</div>
            <div class="text-[11px] text-[#6e7977] mt-1">{{ $rasioHpp }}% dari omzet</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Laba Kotor (Gross Profit)</div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-1.5">{{ rupiah($labaKotor) }}</div>
            <div class="text-[11px] text-[#00714d] font-semibold mt-1">Margin {{ $marginKotor }}%</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Laba Bersih (Setelah Beban)</div>
            <div class="font-display font-bold text-2xl text-[#005c55] mt-1.5">{{ rupiah($labaBersih) }}</div>
            <div class="text-[11px] text-amber-700 font-semibold mt-1">Beban Ops: {{ rupiah($bebanOps) }}</div>
        </div>
    </div>

    {{-- Middle Grid: Tren 6 Bulan & Rincian Laba Rugi --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-7 bg-white rounded-2xl p-5 border border-slate-100 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="font-display font-bold text-base text-[#131b2e]">Tren Omzet vs Laba Bersih (6 Bulan Terakhir)</h2>
                    <p class="text-xs text-[#6e7977]">Perbandingan pendapatan kotor & profit bersih bulanan</p>
                </div>
                <div class="flex items-center gap-3 text-[11px]">
                    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-[#b5d6d1]"></span> Omzet</span>
                    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-[#005c55]"></span> Laba</span>
                </div>
            </div>
            <div class="h-48 flex items-end justify-between gap-4 px-2 pt-4">
                @foreach ($trend as $m)
                    @php
                        $oH = max(10, (int) round(($m['omzet'] / $maxTrend) * 145));
                        $lH = max(6, (int) round(($m['laba'] / $maxTrend) * 145));
                    @endphp
                    <div class="flex-1 flex flex-col items-center gap-2">
                        <div class="flex items-end gap-1 h-[150px]">
                            <div class="w-6 rounded-t-md bg-[#b5d6d1]" style="height: {{ $oH }}px" title="Omzet: {{ rupiah($m['omzet']) }}"></div>
                            <div class="w-4 rounded-t-md bg-[#005c55]" style="height: {{ $lH }}px" title="Laba: {{ rupiah($m['laba']) }}"></div>
                        </div>
                        <span class="text-xs text-[#6e7977] font-medium">{{ $m['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="xl:col-span-5 bg-white rounded-2xl p-5 border border-slate-100 shadow-xs space-y-2.5 text-xs">
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h2 class="font-display font-bold text-base text-[#131b2e]">Rincian Laba Rugi Sederhana</h2>
                    <p class="text-[11px] text-[#6e7977]">Periode {{ $bulanLabel }} • Dalam Rupiah (IDR)</p>
                </div>
                <span class="px-2 py-0.5 rounded bg-[#f2f3ff] text-[10px] font-semibold">Akuntansi Kas</span>
            </div>
            <div class="flex justify-between p-2.5 rounded-lg bg-[#f7f8ff]">
                <span>+ Pendapatan Penjualan (Tunai & QRIS)</span>
                <strong class="text-[#131b2e]">{{ rupiah($penjualanTunaiQris) }}</strong>
            </div>
            <div class="flex justify-between p-2.5 rounded-lg bg-[#f7f8ff]">
                <span>+ Pembayaran Kasbon Diterima</span>
                <strong class="text-[#131b2e]">{{ rupiah($penjualanKasbonLunas) }}</strong>
            </div>
            <div class="flex justify-between p-2.5 rounded-lg bg-red-50/60 text-red-700">
                <span>− HPP Barang Terjual</span>
                <strong>({{ rupiah($hpp) }})</strong>
            </div>
            <div class="flex justify-between p-2.5 rounded-lg bg-[#eaedff] font-bold text-[#131b2e]">
                <span>= Laba Kotor</span>
                <span>{{ rupiah($labaKotor) }}</span>
            </div>
            <div class="flex justify-between p-2.5 rounded-lg bg-red-50/60 text-red-700">
                <span>− Beban Operasional (Listrik, Gaji, dll)</span>
                <strong>({{ rupiah($bebanOps) }})</strong>
            </div>
            <div class="flex items-center justify-between p-3.5 rounded-xl bg-[#005c55] text-white">
                <div>
                    <div class="font-bold text-sm">= Laba Bersih Usaha</div>
                    <div class="text-[11px] text-emerald-100">Margin Bersih {{ $marginBersih }}%</div>
                </div>
                <div class="font-display font-extrabold text-xl">{{ rupiah($labaBersih) }}</div>
            </div>
        </div>
    </div>

    {{-- Bottom Grid: Top 5 Laba & Metode Pembayaran + Pengeluaran --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-7 bg-white rounded-2xl p-5 border border-slate-100 shadow-xs">
            <h2 class="font-display font-bold text-base text-[#131b2e] mb-3">Top 5 Komoditas Penyumbang Laba Tertinggi</h2>
            <table class="w-full text-left text-xs">
                <thead class="text-[10px] uppercase text-[#6e7977] border-b border-slate-100">
                    <tr>
                        <th class="pb-2">Komoditas</th>
                        <th class="pb-2 text-center">Qty Terjual</th>
                        <th class="pb-2 text-right">Kontribusi Laba</th>
                        <th class="pb-2 text-right">Margin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($topLaba as $row)
                        @php $mgn = $row->total_omzet > 0 ? round($row->total_laba / $row->total_omzet * 100, 1) : 0; @endphp
                        <tr>
                            <td class="py-3 font-bold text-[#131b2e]">{{ $row->product?->nama }}</td>
                            <td class="py-3 text-center">{{ qty($row->total_qty) }} {{ $row->product?->satuan }}</td>
                            <td class="py-3 text-right font-bold text-[#005c55]">{{ rupiah($row->total_laba) }}</td>
                            <td class="py-3 text-right"><span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-semibold">{{ $mgn }}%</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-[#6e7977]">Belum ada data penjualan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="xl:col-span-5 bg-white rounded-2xl p-5 border border-slate-100 shadow-xs space-y-4">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <h2 class="font-display font-bold text-base text-[#131b2e]">Metode Pembayaran</h2>
                    <span class="text-xs text-[#6e7977]">Total {{ $totalTrx }} Transaksi</span>
                </div>
                <div class="h-2.5 rounded-full overflow-hidden flex bg-slate-100">
                    <div class="bg-[#005c55]" style="width: {{ $persenTunai }}%"></div>
                    <div class="bg-[#0f766e]" style="width: {{ $persenQris }}%"></div>
                    <div class="bg-[#893a00]" style="width: {{ $persenKasbon }}%"></div>
                </div>
                <div class="grid grid-cols-3 gap-2 mt-3 text-xs">
                    <div class="p-2 rounded-lg bg-[#f7f8ff]"><div class="text-[#6e7977]">● Tunai</div><div class="font-bold">{{ $persenTunai }}%</div></div>
                    <div class="p-2 rounded-lg bg-[#f7f8ff]"><div class="text-[#6e7977]">● QRIS / TF</div><div class="font-bold">{{ $persenQris }}%</div></div>
                    <div class="p-2 rounded-lg bg-[#f7f8ff]"><div class="text-[#6e7977]">● Kasbon</div><div class="font-bold">{{ $persenKasbon }}%</div></div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="font-display font-bold text-sm text-[#131b2e]">Pengeluaran Operasional</h3>
                    <button type="button" @click="modalExpense = true" class="text-xs font-semibold text-[#005c55] hover:underline no-print">+ Catat Biaya</button>
                </div>
                <div class="space-y-2">
                    @forelse ($expenses as $exp)
                        <div class="p-2.5 rounded-xl bg-[#f7f8ff] flex items-center justify-between text-xs">
                            <div>
                                <div class="font-semibold text-[#131b2e]">{{ $exp->nama }}</div>
                                <div class="text-[10px] text-[#6e7977]">{{ $exp->tanggal->format('d M Y') }} • {{ ucfirst($exp->kategori) }}</div>
                            </div>
                            <span class="font-bold text-red-600">-{{ rupiah($exp->jumlah) }}</span>
                        </div>
                    @empty
                        <div class="text-xs text-[#6e7977]">Belum ada pengeluaran bulan ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Catat Pengeluaran --}}
    <div x-show="modalExpense" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 no-print">
        <form method="POST" action="{{ route('reports.expense') }}" class="bg-white rounded-2xl max-w-sm w-full p-6 space-y-3 shadow-xl text-xs">
            @csrf
            <h3 class="font-display font-bold text-base text-[#131b2e]">Catat Pengeluaran Operasional</h3>
            <input type="text" name="nama" required placeholder="Nama Pengeluaran (mis. Listrik PLN) *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <select name="kategori" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                <option value="gaji">Gaji Karyawan</option>
                <option value="listrik">Listrik & Air</option>
                <option value="sewa">Sewa Tempat</option>
                <option value="perlengkapan">Perlengkapan & Plastik</option>
                <option value="operasional">Operasional Lainnya</option>
            </select>
            <input type="number" name="jumlah" required min="1" placeholder="Nominal (Rp) *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="date" name="tanggal" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalExpense = false" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan Biaya</button>
            </div>
        </form>
    </div>
</div>
@endsection
