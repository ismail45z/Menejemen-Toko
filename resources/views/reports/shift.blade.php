@extends('layouts.app')

@section('title', 'Laporan Tutup Shift Kasir')

@section('content')
<div class="space-y-5 max-w-4xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <div>
            <h1 class="font-display font-bold text-2xl text-[#131b2e]">Laporan Tutup Shift Kasir</h1>
            <p class="text-xs text-[#6e7977]">Rekap uang tunai laci kasir, QRIS/Transfer, kasbon baru, dan transaksi batal (void).</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('reports.shift') }}">
                <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()" class="px-3 py-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold">
            </form>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-[#005c55] text-white text-xs font-semibold">🖨 Cetak Laporan Shift</button>
            <a href="{{ route('reports.index') }}" class="px-3 py-2 rounded-lg bg-[#eaedff] text-[#131b2e] text-xs font-semibold">← Laporan</a>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-xs space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <div class="font-display font-bold text-lg text-[#005c55]">{{ $settings['nama_toko'] ?? 'Toko Berkah Jaya Sembako' }}</div>
                <div class="text-xs text-[#6e7977]">Tanggal: {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }} • Dicetak oleh {{ auth()->user()->name }}</div>
            </div>
            <div class="text-right">
                <div class="text-[11px] text-[#6e7977]">Total Omzet Bersih</div>
                <div class="font-display font-extrabold text-xl text-[#005c55]">{{ rupiah($totalOmzet) }}</div>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-100">
                <div class="text-[#6e7977]">Uang Tunai di Laci</div>
                <div class="font-display font-bold text-lg text-[#00714d] mt-1">{{ rupiah($totalTunai) }}</div>
            </div>
            <div class="p-3.5 rounded-xl bg-[#f2f3ff]">
                <div class="text-[#6e7977]">QRIS / Transfer</div>
                <div class="font-display font-bold text-lg text-[#131b2e] mt-1">{{ rupiah($totalQris) }}</div>
            </div>
            <div class="p-3.5 rounded-xl bg-amber-50">
                <div class="text-[#6e7977]">Masuk Buku Kasbon</div>
                <div class="font-display font-bold text-lg text-[#893a00] mt-1">{{ rupiah($totalKasbon) }}</div>
            </div>
            <div class="p-3.5 rounded-xl bg-red-50">
                <div class="text-[#6e7977]">Transaksi Void ({{ $jumlahVoid }})</div>
                <div class="font-display font-bold text-lg text-red-700 mt-1">{{ rupiah($totalVoid) }}</div>
            </div>
        </div>

        <table class="w-full text-left text-xs">
            <thead class="bg-[#f7f8ff] text-[10px] font-semibold uppercase text-[#6e7977] border-b border-slate-100">
                <tr>
                    <th class="px-3 py-2.5">Jam & No. Struk</th>
                    <th class="px-3 py-2.5">Kasir</th>
                    <th class="px-3 py-2.5">Pelanggan</th>
                    <th class="px-3 py-2.5">Metode</th>
                    <th class="px-3 py-2.5 text-right">Total</th>
                    <th class="px-3 py-2.5 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($sales as $s)
                    <tr class="{{ $s->status === 'void' ? 'opacity-60 line-through' : '' }}">
                        <td class="px-3 py-2.5 font-mono">{{ $s->tanggal->format('H:i') }} • #{{ $s->nomor }}</td>
                        <td class="px-3 py-2.5">{{ $s->user?->name ?? '-' }}</td>
                        <td class="px-3 py-2.5">{{ $s->customer?->nama ?? 'Umum' }}</td>
                        <td class="px-3 py-2.5 uppercase">{{ $s->metode_bayar }}</td>
                        <td class="px-3 py-2.5 text-right font-bold">{{ rupiah($s->total) }}</td>
                        <td class="px-3 py-2.5 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $s->status === 'void' ? 'bg-red-100 text-red-700' : ($s->status === 'kasbon' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                {{ strtoupper($s->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-[#6e7977]">Belum ada transaksi pada tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
