@extends('layouts.app')

@section('title', 'Pembelian & Supplier')

@section('content')
<div class="space-y-5" x-data="{ modalPo: false, modalSupplier: false, editSupplier: null, detailPo: null, payPo: null, bayarPo: 0, poItems: [{ product_id: '{{ $products->first()?->id }}', qty: 10, harga_beli: {{ $products->first()?->harga_beli ?? 0 }}, tgl_kedaluwarsa: '' }], poTotal() { return Math.round(this.poItems.reduce((s, r) => s + ((Number(r.qty) || 0) * (Number(r.harga_beli) || 0)), 0)); } }">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-semibold text-[#6e7977] uppercase">Operasional • Pembelian & Barang Masuk</div>
            <h1 class="font-display font-bold text-2xl text-[#131b2e] mt-1">Pembelian & Supplier</h1>
            <p class="text-sm text-[#6e7977] mt-0.5">Catat faktur barang masuk dari distributor, kelola data supplier, & pantau jadwal utang dagang.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="modalSupplier = true" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 hover:bg-[#f2f3ff] text-xs font-semibold text-[#131b2e]">
                + Tambah Supplier
            </button>
            <button type="button" @click="modalPo = true" class="px-4 py-2 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-xs font-semibold transition">
                + Catat Pembelian / PO Baru
            </button>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('purchases.index', ['tab' => 'faktur']) }}" class="px-4 py-2 rounded-xl text-xs font-semibold {{ $tab === 'faktur' ? 'bg-[#005c55] text-white' : 'bg-white text-[#3e4947] border border-slate-100' }}">
            Riwayat Faktur & Barang Masuk ({{ $purchases->total() }})
        </a>
        <a href="{{ route('purchases.index', ['tab' => 'utang']) }}" class="px-4 py-2 rounded-xl text-xs font-semibold {{ $tab === 'utang' ? 'bg-[#005c55] text-white' : 'bg-white text-[#3e4947] border border-slate-100' }}">
            Utang Dagang Supplier ({{ $utangCount }})
        </a>
        <a href="{{ route('purchases.index', ['tab' => 'supplier']) }}" class="px-4 py-2 rounded-xl text-xs font-semibold {{ $tab === 'supplier' ? 'bg-[#005c55] text-white' : 'bg-white text-[#3e4947] border border-slate-100' }}">
            Daftar Supplier ({{ $suppliers->count() }})
        </a>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Total Pembelian Bulan Ini</div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-1.5">{{ rupiah($totalBulanIni) }}</div>
            <div class="text-xs text-[#00714d] mt-1">{{ $fakturBulanIni }} Faktur masuk</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Utang Dagang ke Supplier</div>
            <div class="font-display font-bold text-2xl text-[#893a00] mt-1.5">{{ rupiah($totalUtang) }}</div>
            <div class="text-xs text-amber-700 mt-1">{{ $utangCount }} Faktur belum lunas</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Jatuh Tempo Minggu Ini</div>
            <div class="font-display font-bold text-2xl text-red-600 mt-1.5">{{ rupiah($jatuhTempoTotal) }}</div>
            <div class="text-xs text-red-600 mt-1">{{ $jatuhTempoCount }} Faktur perlu dibayar</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Supplier Paling Aktif</div>
            <div class="font-display font-bold text-base text-[#131b2e] mt-2 truncate">{{ $topSupplier?->nama ?? '-' }}</div>
            <div class="text-xs text-[#00714d] mt-1">{{ $topSupplier?->purchases_count ?? 0 }} PO tercatat</div>
        </div>
    </div>

    @if ($tab === 'supplier')
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#f7f8ff] text-[10px] font-semibold uppercase text-[#6e7977] border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">Nama Supplier</th>
                        <th class="px-4 py-3">Kontak & Telepon</th>
                        <th class="px-4 py-3">Alamat</th>
                        <th class="px-4 py-3 text-center">Jumlah PO</th>
                        <th class="px-4 py-3 text-right">Sisa Utang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($suppliers as $s)
                        <tr>
                            <td class="px-4 py-3.5 font-bold text-[#131b2e]">{{ $s->nama }}</td>
                            <td class="px-4 py-3.5">{{ $s->kontak_person ?? '-' }} • {{ $s->telepon ?? '-' }}</td>
                            <td class="px-4 py-3.5 text-[#6e7977]">{{ $s->alamat ?? '-' }}</td>
                            <td class="px-4 py-3.5 text-center font-semibold">{{ $s->purchases_count }}</td>
                            <td class="px-4 py-3.5 text-right font-bold {{ $s->sisaUtang() > 0 ? 'text-red-600' : 'text-[#00714d]' }}">
                                {{ rupiah($s->sisaUtang()) }}
                                <button type="button" @click="editSupplier = { nama: {{ Js::from($s->nama) }}, kontak_person: {{ Js::from($s->kontak_person ?? '') }}, telepon: {{ Js::from($s->telepon ?? '') }}, alamat: {{ Js::from($s->alamat ?? '') }}, url: '{{ route('suppliers.update', $s) }}' }"
                                        class="ml-2 px-2 py-1 rounded bg-[#eaedff] text-[#131b2e] text-[10px] font-semibold">Edit</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#f7f8ff] text-[10px] font-semibold uppercase text-[#6e7977] border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">No. Faktur & Tanggal</th>
                            <th class="px-4 py-3">Supplier</th>
                            <th class="px-4 py-3">Ringkasan Komoditas Masuk</th>
                            <th class="px-4 py-3 text-right">Total Tagihan</th>
                            <th class="px-4 py-3">Status & Jatuh Tempo</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($purchases as $po)
                            @php $sisa = $po->sisaUtang(); @endphp
                            <tr class="hover:bg-[#faf8ff]">
                                <td class="px-4 py-3.5">
                                    <div class="font-mono font-bold text-[#005c55]">#{{ $po->nomor }}</div>
                                    <div class="text-[11px] text-[#6e7977]">{{ $po->tanggal->format('d M Y') }}</div>
                                </td>
                                <td class="px-4 py-3.5 font-bold text-[#131b2e]">{{ $po->supplier?->nama }}</td>
                                <td class="px-4 py-3.5 text-[#3e4947]">
                                    @foreach ($po->items as $it)
                                        <div>{{ $it->product?->nama }} <strong class="text-[#005c55]">({{ qty($it->qty) }} {{ $it->product?->satuan }})</strong></div>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="font-bold text-[#131b2e]">{{ rupiah($po->total) }}</div>
                                    @if ($sisa > 0)
                                        <div class="text-[10px] text-red-600 font-semibold">Sisa: {{ rupiah($sisa) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($po->status === 'lunas')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800">● Lunas</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">● Tempo</span>
                                        <div class="text-[10px] text-[#6e7977] mt-1">JT: {{ $po->jatuh_tempo?->format('d M Y') ?? '-' }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    @if ($sisa > 0)
                                        <button type="button" @click="payPo = { nomor: '{{ $po->nomor }}', sisa: {{ $sisa }}, url: '{{ route('purchases.pay', $po) }}' }"
                                                class="px-3 py-1.5 rounded-lg bg-[#005c55] text-white text-[11px] font-semibold">Bayar</button>
                                    @else
                                        <span class="text-[11px] text-[#6e7977]">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-[#6e7977]">Belum ada faktur pembelian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-100">{{ $purchases->links() }}</div>
        </div>
    @endif

    {{-- Modal Catat Pembelian Baru --}}
    <div x-show="modalPo" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 overflow-y-auto">
        <form method="POST" action="{{ route('purchases.store') }}" class="bg-white rounded-2xl max-w-2xl w-full p-6 space-y-4 shadow-xl">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-display font-bold text-lg text-[#131b2e]">Catat Pembelian / Barang Masuk</h3>
                <button type="button" @click="modalPo = false" class="text-slate-400 text-lg">×</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div>
                    <label class="font-semibold text-[#3e4947]">Supplier *</label>
                    <select name="supplier_id" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Jumlah Dibayar (Rp)</label>
                    <div class="mt-1 flex gap-1">
                        <input type="number" name="jumlah_dibayar" x-model.number="bayarPo" min="0" placeholder="0 = Utang" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                        <button type="button" @click="bayarPo = poTotal()" class="px-2.5 py-2 rounded-lg bg-[#e6f4f1] text-[#005c55] font-semibold shrink-0">Lunas</button>
                    </div>
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Jatuh Tempo (bila utang)</label>
                    <input type="date" name="jatuh_tempo" value="{{ now()->addDays(14)->toDateString() }}" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-[#131b2e]">Daftar Barang Masuk (termasuk Tgl Expired opsional)</span>
                    <button type="button" @click="poItems.push({ product_id: '{{ $products->first()?->id }}', qty: 1, harga_beli: 0, tgl_kedaluwarsa: '' })" class="text-xs font-semibold text-[#005c55]">+ Tambah Baris</button>
                </div>
                <template x-for="(row, idx) in poItems" :key="idx">
                    <div class="grid grid-cols-12 gap-2 items-center text-xs">
                        <select :name="'items['+idx+'][product_id]'" x-model="row.product_id" class="col-span-4 px-2 py-2 rounded-lg border border-slate-200">
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->satuan }})</option>
                            @endforeach
                        </select>
                        <input type="number" step="0.1" min="0.1" :name="'items['+idx+'][qty]'" x-model="row.qty" placeholder="Qty" class="col-span-2 px-2 py-2 rounded-lg border border-slate-200">
                        <input type="number" min="0" :name="'items['+idx+'][harga_beli]'" x-model="row.harga_beli" placeholder="Harga Beli" class="col-span-2 px-2 py-2 rounded-lg border border-slate-200">
                        <input type="date" :name="'items['+idx+'][tgl_kedaluwarsa]'" x-model="row.tgl_kedaluwarsa" title="Tanggal Kedaluwarsa" class="col-span-3 px-2 py-2 rounded-lg border border-slate-200">
                        <button type="button" @click="poItems.splice(idx, 1)" x-show="poItems.length > 1" class="col-span-1 text-red-600 font-bold">×</button>
                    </div>
                </template>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                <div class="text-xs">
                    <span class="text-[#6e7977]">Estimasi Total Faktur:</span>
                    <strong class="font-display text-base text-[#005c55] ml-1" x-text="'Rp ' + poTotal().toLocaleString('id-ID')"></strong>
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="modalPo = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white text-xs font-semibold">Simpan & Tambah Stok</button>
                </div>
            </div>
        </form>
    </div>

    {{-- Modal Tambah Supplier --}}
    <div x-show="modalSupplier" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" action="{{ route('suppliers.store') }}" class="bg-white rounded-2xl max-w-sm w-full p-6 space-y-3 shadow-xl text-xs">
            @csrf
            <h3 class="font-display font-bold text-base text-[#131b2e]">Tambah Supplier Baru</h3>
            <input type="text" name="nama" required placeholder="Nama Distributor / Agen *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="kontak_person" placeholder="Nama Sales / Kontak Person" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="telepon" placeholder="No. Telepon / WA" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="alamat" placeholder="Alamat Gudang" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalSupplier = false" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan</button>
            </div>
        </form>
    </div>

    {{-- Modal Bayar Utang PO --}}
    <div x-show="payPo" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" :action="payPo?.url" class="bg-white rounded-2xl max-w-sm w-full p-6 space-y-4 shadow-xl text-xs">
            @csrf
            <h3 class="font-display font-bold text-base text-[#131b2e]">Bayar Utang Faktur #<span x-text="payPo?.nomor"></span></h3>
            <div>
                <label class="font-semibold text-[#3e4947]">Nominal Bayar (Rp)</label>
                <input type="number" name="jumlah" :value="payPo?.sisa" min="1" :max="payPo?.sisa" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200 font-bold">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="payPo = null" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Konfirmasi Bayar</button>
            </div>
        </form>
    </div>

    {{-- Modal Edit Supplier --}}
    <div x-show="editSupplier" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" :action="editSupplier?.url" class="bg-white rounded-2xl max-w-sm w-full p-6 space-y-3 shadow-xl text-xs">
            @csrf @method('PUT')
            <h3 class="font-display font-bold text-base text-[#131b2e]">Edit Data Supplier</h3>
            <input type="text" name="nama" :value="editSupplier?.nama" required placeholder="Nama Supplier *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="kontak_person" :value="editSupplier?.kontak_person" placeholder="Kontak Person" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="telepon" :value="editSupplier?.telepon" placeholder="Telepon / WA" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="alamat" :value="editSupplier?.alamat" placeholder="Alamat" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="editSupplier = null" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
