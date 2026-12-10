@extends('layouts.app')

@section('title', 'Stok Opname & Penyesuaian')

@section('content')
@php
    $opnameRows = $products->map(fn($p) => [
        'id' => $p->id,
        'nama' => $p->nama,
        'kategori' => $p->category?->nama ?? 'Umum',
        'lokasi' => $p->lokasi ?? 'Gudang',
        'satuan' => $p->satuan,
        'harga_beli' => (int) $p->harga_beli,
        'sistem' => (float) $p->stok,
        'fisik' => (float) $p->stok,
        'keterangan' => '',
    ])->values();
@endphp
<div class="space-y-5" x-data="opnameApp({{ Js::from($opnameRows) }})">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-semibold text-[#6e7977] uppercase">Operasional Toko › Inventaris Gudang › Stok Opname</div>
            <h1 class="font-display font-bold text-2xl text-[#131b2e] mt-1">Stok Opname & Penyesuaian Fisik Sembako</h1>
            <p class="text-sm text-[#6e7977] mt-0.5">Masukkan jumlah stok hasil hitung fisik. Selisih unit & nilai Rupiah dihitung otomatis sebelum disimpan.</p>
        </div>
        <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-lg bg-[#eaedff] text-[#131b2e] text-xs font-semibold self-start">← Kembali ke Produk</a>
    </div>

    {{-- Live Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Total Komoditas Dicek</div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-1" x-text="rows.length + ' SKU'"></div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Komoditas Ada Selisih</div>
            <div class="font-display font-bold text-2xl text-amber-700 mt-1" x-text="changedCount() + ' Item'"></div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Total Nilai Selisih Netto</div>
            <div class="font-display font-bold text-2xl mt-1"
                 :class="totalVarianceRp() < 0 ? 'text-red-600' : (totalVarianceRp() > 0 ? 'text-[#00714d]' : 'text-[#131b2e]')"
                 x-text="formatSignedRp(totalVarianceRp())"></div>
        </div>
    </div>

    <form method="POST" action="{{ route('stock-opname.store') }}" class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        @csrf
        <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="font-display font-bold text-sm text-[#131b2e]">Lembar Kerja Hitung Fisik</div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-xs font-semibold transition">
                ✓ Posting Penyesuaian (<span x-text="changedCount()"></span> Item Berubah)
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#f7f8ff] text-[10px] font-semibold uppercase tracking-wider text-[#6e7977] border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">Komoditas</th>
                        <th class="px-4 py-3 text-center">Stok Sistem</th>
                        <th class="px-4 py-3 text-center">Hitung Fisik Riil</th>
                        <th class="px-4 py-3 text-center">Selisih Fisik</th>
                        <th class="px-4 py-3 text-right">Nilai Selisih</th>
                        <th class="px-4 py-3">Keterangan / Alasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(row, i) in rows" :key="row.id">
                        <tr :class="diff(row) !== 0 ? 'bg-amber-50/30' : ''">
                            <td class="px-4 py-3">
                                <input type="hidden" :name="'items['+i+'][product_id]'" :value="row.id">
                                <div class="font-bold text-[#131b2e]" x-text="row.nama"></div>
                                <div class="text-[11px] text-[#6e7977]" x-text="row.kategori + ' • ' + row.lokasi"></div>
                            </td>
                            <td class="px-4 py-3 text-center font-semibold text-[#3e4947]" x-text="row.sistem + ' ' + row.satuan"></td>
                            <td class="px-4 py-3 text-center">
                                <input type="number" step="0.1" min="0" :name="'items['+i+'][stok_fisik]'" x-model.number="row.fisik"
                                       class="w-24 text-center px-2 py-1.5 rounded-lg border border-slate-200 font-bold text-[#131b2e] focus:outline-none focus:border-[#0f766e]">
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-1 rounded-full text-[11px] font-bold"
                                      :class="diff(row) < 0 ? 'bg-red-100 text-red-700' : (diff(row) > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-[#6e7977]')"
                                      x-text="(diff(row) > 0 ? '+' : '') + diff(row) + ' ' + row.satuan"></span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold"
                                :class="diff(row) < 0 ? 'text-red-600' : (diff(row) > 0 ? 'text-[#00714d]' : 'text-[#6e7977]')"
                                x-text="formatSignedRp(diff(row) * row.harga_beli)"></td>
                            <td class="px-4 py-3">
                                <input type="text" :name="'items['+i+'][keterangan]'" x-model="row.keterangan" placeholder="Mis. Susut timbangan / rusak"
                                       class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-[#0f766e]">
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </form>

    {{-- Riwayat Mutasi Terkini --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs">
        <h2 class="font-display font-bold text-base text-[#131b2e] mb-3">Riwayat Mutasi Terkini (Kartu Stok Toko)</h2>
        <div class="space-y-2.5">
            @foreach ($movements as $m)
                <div class="p-3 rounded-xl bg-[#f7f8ff] flex items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="font-bold text-[#131b2e]">{{ $m->product?->nama }} <span class="font-normal text-[#6e7977]">({{ $m->keterangan ?? ucfirst($m->jenis) }})</span></div>
                        <div class="text-[11px] text-[#6e7977] mt-0.5">{{ $m->tanggal->format('d M Y, H:i') }} • Oleh {{ $m->user?->name ?? 'Sistem' }} • {{ qty($m->stok_sebelum) }} → {{ qty($m->stok_sesudah) }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 {{ $m->qty >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                        {{ $m->qty >= 0 ? '+' : '' }}{{ qty($m->qty) }} {{ $m->product?->satuan }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script>
function opnameApp(rows) {
    return {
        rows,
        diff(row) {
            return Number(((Number(row.fisik) || 0) - row.sistem).toFixed(2));
        },
        changedCount() {
            return this.rows.filter(r => this.diff(r) !== 0).length;
        },
        totalVarianceRp() {
            return Math.round(this.rows.reduce((s, r) => s + (this.diff(r) * r.harga_beli), 0));
        },
        formatSignedRp(n) {
            if (n === 0) return 'Rp 0';
            return (n > 0 ? '+Rp ' : '-Rp ') + Math.abs(Math.round(n)).toLocaleString('id-ID');
        }
    };
}
</script>
@endpush
@endsection
