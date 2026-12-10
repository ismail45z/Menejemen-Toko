@extends('layouts.app')

@section('title', 'Dashboard Toko Sembako')

@section('content')
<div class="space-y-5">
    {{-- Top Executive Header & Context Controls --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="text-[11px] font-semibold text-[#6e7977] tracking-wider uppercase flex items-center gap-1.5">
                <span>IKHTISAR TOKO • SHIFT 1 •</span>
                <span class="text-[#006c49]">● Terkoneksi Cloud</span>
            </div>
            <h1 class="font-display font-bold text-2xl lg:text-[26px] text-[#131b2e] mt-1">
                Selamat Datang, {{ explode(' ', auth()->user()->name)[0] === 'H.' ? 'Pak ' . (explode(' ', auth()->user()->name)[1] ?? auth()->user()->name) : auth()->user()->name }}!
            </h1>
            <p class="text-sm text-[#6e7977] mt-0.5">Laporan pergerakan komoditas sembako, kasbon pelanggan, & ritme kas hari ini.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <div class="inline-flex bg-[#eaedff] p-1 rounded-xl">
                @foreach (['hari' => 'Hari ini', '7hari' => '7 Hari', 'bulan' => 'Bulan ini'] as $k => $lbl)
                    <a href="{{ route('dashboard', ['periode' => $k]) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $periode === $k ? 'bg-white text-[#131b2e] shadow-xs' : 'text-[#3e4947] hover:text-[#131b2e]' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
            <a href="{{ route('purchases.index') }}" class="px-3.5 py-2 rounded-lg bg-[#eaedff] hover:bg-[#dce1ff] text-[#131b2e] text-xs font-semibold transition">
                Catat Barang Masuk
            </a>
            <a href="{{ route('pos.index') }}" class="px-4 py-2 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-xs font-semibold transition shadow-xs inline-flex items-center gap-1.5">
                <span>⚡ Buka Kasir Cepat</span>
                <span class="bg-white/20 px-1.5 py-0.5 rounded text-[10px]">F1</span>
            </a>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100">
            <div class="flex items-start justify-between">
                <span class="text-[11px] font-semibold text-[#6e7977] uppercase tracking-wide">Omzet Penjualan</span>
                <span class="w-8 h-8 rounded-lg bg-[#e6f4f1] text-[#005c55] flex items-center justify-center text-sm font-bold">Rp</span>
            </div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-3">{{ rupiah($omzet) }}</div>
            <div class="flex items-center justify-between mt-3 text-xs">
                <span class="text-[#00714d] font-semibold">↑ Aktif</span>
                <span class="text-[#6e7977]">{{ $jumlahTransaksi }} Transaksi</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100">
            <div class="flex items-start justify-between">
                <span class="text-[11px] font-semibold text-[#6e7977] uppercase tracking-wide">Estimasi Laba Bersih</span>
                <span class="w-8 h-8 rounded-lg bg-[#e6f4f1] text-[#005c55] flex items-center justify-center text-sm font-bold">%</span>
            </div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-3">{{ rupiah($labaBersih) }}</div>
            <div class="flex items-center justify-between mt-3 text-xs">
                <span class="bg-[rgba(108,248,187,0.4)] text-[#00714d] font-semibold px-2 py-0.5 rounded-full">Margin {{ $marginPersen }}%</span>
                <span class="text-[#6e7977]">Real-time HPP</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100">
            <div class="flex items-start justify-between">
                <span class="text-[11px] font-semibold text-[#6e7977] uppercase tracking-wide">Buku Kasbon / Piutang</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center text-sm font-bold">KB</span>
            </div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-3">{{ rupiah($totalPiutang) }}</div>
            <div class="flex items-center justify-between mt-3 text-xs">
                <span class="text-[#3e4947]">{{ $pelangganKasbonAktif }} Pelanggan Aktif</span>
                @if ($jatuhTempoCount > 0)
                    <span class="bg-red-100 text-red-700 font-semibold px-2 py-0.5 rounded-full">{{ $jatuhTempoCount }} Jatuh Tempo</span>
                @else
                    <span class="bg-emerald-100 text-emerald-700 font-semibold px-2 py-0.5 rounded-full">Aman</span>
                @endif
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100">
            <div class="flex items-start justify-between">
                <span class="text-[11px] font-semibold text-[#6e7977] uppercase tracking-wide">Valuasi Stok Gudang</span>
                <span class="w-8 h-8 rounded-lg bg-[#eaedff] text-[#005c55] flex items-center justify-center text-sm font-bold">SK</span>
            </div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-3">{{ rupiah($valuasiStok) }}</div>
            <div class="flex items-center justify-between mt-3 text-xs">
                <span class="text-[#3e4947]">{{ $totalSku }} SKU Terdata</span>
                <span class="text-[#00714d] font-semibold">Harga Modal</span>
            </div>
        </div>
    </div>

    {{-- Middle Grid: Stok Menipis & Tagihan Kasbon Kritis --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        {{-- Perhatian: Komoditas Menipis --}}
        <div class="xl:col-span-7 bg-white rounded-2xl p-5 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h2 class="font-display font-bold text-base text-[#131b2e] flex items-center gap-2">
                            <span class="text-amber-600">▲</span>
                            Perhatian: {{ $stokMenipis->count() }} Komoditas Menipis
                        </h2>
                        <p class="text-xs text-[#6e7977] mt-0.5">Stok di bawah batas minimum aman operasional.</p>
                    </div>
                    <a href="{{ route('purchases.index') }}" class="px-3.5 py-2 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-xs font-semibold shrink-0 transition">
                        Buat PO Supplier
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-[10px] font-semibold uppercase tracking-wider text-[#6e7977] border-b border-slate-100">
                                <th class="pb-2.5">Komoditas / Merek</th>
                                <th class="pb-2.5 text-center">Batas Min</th>
                                <th class="pb-2.5 text-center">Sisa Stok</th>
                                <th class="pb-2.5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($stokMenipis as $item)
                                @php
                                    $rasio = $item->stok_minimum > 0 ? round($item->stok / $item->stok_minimum * 100) : 0;
                                    $isKritis = $rasio <= 35;
                                @endphp
                                <tr>
                                    <td class="py-3 pr-3">
                                        <div class="font-semibold text-[#131b2e]">{{ $item->nama }}</div>
                                        <div class="text-[11px] text-[#6e7977]">{{ $item->lokasi ?? 'Gudang' }} • {{ ucfirst($item->satuan) }}</div>
                                    </td>
                                    <td class="py-3 text-center text-[#3e4947]">{{ qty($item->stok_minimum) }} {{ $item->satuan }}</td>
                                    <td class="py-3 text-center font-bold {{ $isKritis ? 'text-red-600' : 'text-amber-700' }}">
                                        {{ qty($item->stok) }} {{ $item->satuan }}
                                    </td>
                                    <td class="py-3 text-right">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold {{ $isKritis ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $isKritis ? 'Kritis (' . $rasio . '%)' : 'Menipis' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-[#6e7977]">Semua stok komoditas berada di atas batas aman.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-[#6e7977]">Supplier default: <strong class="text-[#131b2e]">{{ $defaultSupplier?->nama ?? '-' }}</strong></span>
                <a href="{{ route('products.index', ['status' => 'menipis']) }}" class="font-semibold text-[#005c55] hover:underline">Lihat semua stok menipis →</a>
            </div>
        </div>

        {{-- Tagihan Kasbon Kritis --}}
        <div class="xl:col-span-5 bg-white rounded-2xl p-5 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h2 class="font-display font-bold text-base text-[#131b2e]">Tagihan Kasbon Kritis</h2>
                        <p class="text-xs text-[#6e7977] mt-0.5">{{ $jatuhTempoCount }} pelanggan perlu konfirmasi penagihan.</p>
                    </div>
                    <a href="{{ route('kasbon.index') }}" class="text-xs font-semibold text-[#005c55] hover:underline">Lihat Semua ({{ $kasbonKritis->count() }})</a>
                </div>

                <div class="space-y-3">
                    @forelse ($kasbonKritis as $k)
                        @php
                            $telat = $k->jatuh_tempo && $k->jatuh_tempo->lt(today());
                            $hariIni = $k->jatuh_tempo && $k->jatuh_tempo->isToday();
                            $waPhone = preg_replace('/[^0-9]/', '', $k->customer?->telepon ?? '');
                            if (str_starts_with($waPhone, '0')) $waPhone = '62' . substr($waPhone, 1);
                            $waMsg = urlencode("Halo {$k->customer?->nama}, izin mengingatkan tagihan kasbon #{$k->nomor} sebesar " . rupiah($k->sisaTagihan()) . " di Toko Berkah Jaya Sembako. Terima kasih.");
                        @endphp
                        <div class="p-3 rounded-xl bg-[#f7f8ff] border border-slate-100 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-full {{ $telat ? 'bg-red-600' : ($hariIni ? 'bg-amber-600' : 'bg-[#005c55]') }} text-white text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $k->customer?->inisial() ?? 'PL' }}
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-[#131b2e] truncate">{{ $k->customer?->nama ?? 'Pelanggan' }}</div>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="text-xs font-bold {{ $telat ? 'text-red-600' : 'text-[#131b2e]' }}">{{ rupiah($k->sisaTagihan()) }}</span>
                                        <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded {{ $telat ? 'bg-red-100 text-red-700' : ($hariIni ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-700') }}">
                                            {{ $telat ? 'Telat ' . $k->jatuh_tempo->diffInDays(today()) . ' Hari' : ($hariIni ? 'Hari Ini' : ($k->jatuh_tempo?->format('d M') ?? '-')) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            @if ($waPhone)
                                <a href="https://wa.me/{{ $waPhone }}?text={{ $waMsg }}" target="_blank"
                                   class="px-2.5 py-1.5 rounded-lg bg-[#00714d] hover:bg-[#005c55] text-white text-[11px] font-semibold shrink-0 transition">
                                    Tagih WA
                                </a>
                            @else
                                <a href="{{ route('kasbon.index') }}" class="px-2.5 py-1.5 rounded-lg bg-[#eaedff] text-[#131b2e] text-[11px] font-semibold shrink-0">
                                    Rincian
                                </a>
                            @endif
                        </div>
                    @empty
                        <div class="py-6 text-center text-xs text-[#6e7977]">Tidak ada tagihan kasbon aktif.</div>
                    @endforelse
                </div>
            </div>

            <div class="mt-4 p-3 rounded-xl bg-amber-50/70 border border-amber-100 flex items-center justify-between text-xs">
                <span class="text-[#3e4947]">Batas Maksimal Kasbon Toko: <strong>{{ rupiah($plafonKasbon) }}</strong></span>
                <span class="font-bold text-amber-800">Terpakai {{ $persenPlafon }}%</span>
            </div>
        </div>
    </div>

    {{-- Bottom Grid: Tren Penjualan Mingguan & Produk Terlaris --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        {{-- Tren Penjualan Mingguan: Eceran vs Grosir --}}
        <div class="xl:col-span-7 bg-white rounded-2xl p-5 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-display font-bold text-base text-[#131b2e]">Tren Penjualan Mingguan: Eceran vs Grosir</h2>
                    <p class="text-xs text-[#6e7977] mt-0.5">Perbandingan volume transaksi langsung & pasokan warung langganan</p>
                </div>
                <div class="flex items-center gap-4 text-[11px] font-medium text-[#3e4947]">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-[#005c55]"></span> Grosir (Karungan/Dus)</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-[#6cf8bb]"></span> Eceran (Harian)</span>
                </div>
            </div>

            {{-- Bar Chart --}}
            <div class="h-48 flex items-end justify-between gap-2 sm:gap-4 px-2 pt-6">
                @foreach ($weekly as $day)
                    @php
                        $gH = max(8, (int) round(($day['grosir'] / $maxWeekly) * 140));
                        $eH = max(8, (int) round(($day['eceran'] / $maxWeekly) * 140));
                    @endphp
                    <div class="flex-1 flex flex-col items-center gap-2">
                        <div class="relative flex items-end gap-1 h-[145px]">
                            @if ($day['isToday'])
                                <span class="absolute -top-6 left-1/2 -translate-x-1/2 bg-[#005c55] text-white text-[10px] font-semibold px-2 py-0.5 rounded">Kini</span>
                            @endif
                            <div class="w-3.5 sm:w-5 rounded-t-md bg-[#005c55] transition-all" style="height: {{ $gH }}px" title="Grosir: {{ rupiah($day['grosir']) }}"></div>
                            <div class="w-3.5 sm:w-5 rounded-t-md bg-[#6cf8bb] transition-all" style="height: {{ $eH }}px" title="Eceran: {{ rupiah($day['eceran']) }}"></div>
                        </div>
                        <span class="text-[11px] {{ $day['isToday'] ? 'font-bold text-[#131b2e]' : 'text-[#6e7977]' }}">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-2 gap-3 mt-5">
                <div class="p-3.5 rounded-xl bg-[#f2f3ff]">
                    <div class="text-[11px] text-[#6e7977] font-medium">Porsi Penjualan Grosir</div>
                    <div class="font-display font-bold text-xl text-[#005c55] mt-0.5">{{ $porsiGrosir }}%</div>
                    <div class="text-[11px] text-[#6e7977]">Mitra warung & toko rumahan</div>
                </div>
                <div class="p-3.5 rounded-xl bg-[#f2f3ff]">
                    <div class="text-[11px] text-[#6e7977] font-medium">Porsi Penjualan Eceran</div>
                    <div class="font-display font-bold text-xl text-[#005c55] mt-0.5">{{ $porsiEceran }}%</div>
                    <div class="text-[11px] text-[#6e7977]">Warga sekitar & tunai/QRIS</div>
                </div>
            </div>
        </div>

        {{-- Produk Terlaris --}}
        <div class="xl:col-span-5 bg-white rounded-2xl p-5 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100 flex flex-col justify-between">
            <div>
                <h2 class="font-display font-bold text-base text-[#131b2e]">Produk Terlaris</h2>
                <p class="text-xs text-[#6e7977] mt-0.5 mb-4">Komoditas rotasi tercepat berdasarkan omzet</p>

                <div class="space-y-3">
                    @forelse ($produkTerlaris as $idx => $row)
                        <div class="flex items-center justify-between gap-3 py-1.5">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-lg bg-[#eaedff] text-[#005c55] text-xs font-bold flex items-center justify-center shrink-0">{{ $idx + 1 }}</span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-[#131b2e] truncate">{{ $row->product?->nama ?? '-' }}</div>
                                    <div class="text-[11px] text-[#6e7977]">{{ rupiah($row->product?->harga_jual ?? 0) }} / {{ $row->product?->satuan }}</div>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-xs font-bold text-[#131b2e]">{{ qty($row->total_qty) }} {{ $row->product?->satuan }}</div>
                                <div class="text-[11px] font-semibold text-[#00714d]">{{ rupiah($row->total_omzet) }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-[#6e7977]">Belum ada transaksi pada periode ini.</div>
                    @endforelse
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 text-center">
                <a href="{{ route('reports.index') }}" class="text-xs font-semibold text-[#005c55] hover:underline">Lihat Analisis Margin per Kategori Komoditas →</a>
            </div>
        </div>
    </div>

    {{-- Aksi Cepat Operasional --}}
    <div class="bg-white rounded-2xl p-5 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="font-display font-bold text-sm text-[#131b2e]">Aksi Cepat Operasional Kasir & Gudang</div>
            <div class="text-xs text-[#6e7977]">Penyesuaian cepat tanpa perlu masuk ke menu konfigurasi mendalam.</div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('products.index') }}" class="px-3.5 py-2 rounded-lg bg-[#f2f3ff] hover:bg-[#eaedff] text-xs font-semibold text-[#131b2e] transition">Ubah Harga Sembako</a>
            <a href="{{ route('stock-opname.index') }}" class="px-3.5 py-2 rounded-lg bg-[#e6f4f1] hover:bg-[#d1ece6] text-xs font-semibold text-[#005c55] transition">Stok Opname Harian</a>
            <a href="{{ route('reports.shift') }}" class="px-3.5 py-2 rounded-lg bg-[#f2f3ff] hover:bg-[#eaedff] text-xs font-semibold text-[#131b2e] transition">Cetak Laporan Shift</a>
        </div>
    </div>
</div>
@endsection
