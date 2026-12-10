@extends('layouts.app')

@section('title', 'Produk & Stok')

@section('content')
<div class="space-y-5" x-data="{ modalTambah: false, modalKategori: false, quickPriceProduct: null, editProduct: null, unitProduct: null, historyProduct: null }">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="font-display font-bold text-2xl text-[#131b2e]">Katalog Produk & Inventori Stok</h1>
                <span class="bg-[rgba(108,248,187,0.4)] text-[#00714d] text-[11px] font-semibold px-2.5 py-0.5 rounded-full">Tier Harga Aktif</span>
            </div>
            <p class="text-sm text-[#6e7977] mt-0.5">Kelola SKU, foto produk, konversi multi-satuan, batas minimum stok, & riwayat perubahan harga.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('stock-opname.index') }}" class="px-3.5 py-2 rounded-lg bg-[#893a00] hover:bg-[#6e2e00] text-white text-xs font-semibold transition">Stok Opname Fisik</a>
            <button type="button" @click="modalKategori = true" class="px-3.5 py-2 rounded-lg bg-[#eaedff] hover:bg-[#dce1ff] text-[#131b2e] text-xs font-semibold transition">+ Kategori</button>
            <button type="button" @click="modalTambah = true" class="px-4 py-2 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-xs font-semibold transition shadow-xs">+ Tambah Produk</button>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Total Katalog Sembako</div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-1.5">{{ $totalSku }} <span class="text-xs font-normal text-[#6e7977]">SKU Aktif</span></div>
            <div class="text-[11px] text-[#00714d] font-medium mt-1">{{ $categories->count() }} Kategori Utama</div>
        </div>
        <a href="{{ route('products.index', ['status' => 'menipis']) }}" class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs hover:border-amber-300 transition">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Stok Menipis & Kritis</div>
            <div class="font-display font-bold text-2xl text-amber-700 mt-1.5">{{ $stokMenipisCount }} <span class="text-xs font-normal text-[#6e7977]">Item Restock</span></div>
            <div class="text-[11px] text-amber-700 font-medium mt-1">Di bawah batas minimum</div>
        </a>
        <a href="{{ route('products.index', ['status' => 'expired']) }}" class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs hover:border-red-300 transition">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Mendekati Expired</div>
            <div class="font-display font-bold text-2xl text-red-600 mt-1.5">{{ $expiredCount }} <span class="text-xs font-normal text-[#6e7977]">&lt; 30 Hari</span></div>
            <div class="text-[11px] text-red-600 font-medium mt-1">Prioritaskan etalase depan</div>
        </a>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Valuasi Stok Fisik</div>
            <div class="font-display font-bold text-2xl text-[#005c55] mt-1.5">{{ rupiah($valuasiStok) }}</div>
            <div class="text-[11px] text-[#6e7977] mt-1">Berdasarkan harga modal</div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('products.index') }}" class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex flex-wrap items-center gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama sembako, barcode, atau SKU..." class="flex-1 min-w-[220px] px-3.5 py-2 rounded-xl bg-[#f2f3ff] text-xs focus:outline-none">
        <select name="category_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl bg-[#f2f3ff] text-xs font-semibold text-[#131b2e]">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->nama }} ({{ $cat->products_count }})</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()" class="px-3 py-2 rounded-xl bg-[#f2f3ff] text-xs font-semibold text-[#131b2e]">
            <option value="">Semua Status Stok</option>
            <option value="menipis" @selected(request('status') === 'menipis')>Stok Menipis</option>
            <option value="expired" @selected(request('status') === 'expired')>Mendekati Expired</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white text-xs font-semibold">Cari</button>
    </form>

    {{-- Products Table --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#f7f8ff] text-[10px] font-semibold uppercase tracking-wider text-[#6e7977] border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">SKU & Produk</th>
                        <th class="px-4 py-3">Multi-Satuan & Konversi</th>
                        <th class="px-4 py-3 text-right">Modal / Jual</th>
                        <th class="px-4 py-3 text-center">Stok Gudang</th>
                        <th class="px-4 py-3 text-center">Expired</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $p)
                        @php
                            $nearExp = $p->tgl_kedaluwarsa && $p->tgl_kedaluwarsa->lte(now()->addDays(30));
                            $pData = [
                                'id' => $p->id,
                                'nama' => $p->nama,
                                'barcode' => $p->barcode ?? '',
                                'category_id' => $p->category_id,
                                'satuan' => $p->satuan,
                                'harga_beli' => $p->harga_beli,
                                'harga_jual' => $p->harga_jual,
                                'stok_minimum' => $p->stok_minimum,
                                'lokasi' => $p->lokasi ?? '',
                                'tgl_kedaluwarsa' => $p->tgl_kedaluwarsa?->format('Y-m-d') ?? '',
                                'update_url' => route('products.update', $p),
                                'price_url' => route('products.quick-price', $p),
                                'unit_url' => route('products.units.store', $p),
                                'units' => $p->units->map(fn($u) => [
                                    'id' => $u->id,
                                    'nama_satuan' => $u->nama_satuan,
                                    'isi_per_satuan' => $u->isi_per_satuan,
                                    'harga_eceran' => $u->harga_eceran,
                                    'harga_grosir' => $u->harga_grosir,
                                    'delete_url' => route('products.units.destroy', $u),
                                ])->values()->all(),
                                'history' => $p->priceHistories->map(fn($h) => [
                                    'tanggal' => $h->tanggal->format('d M Y H:i'),
                                    'jenis' => $h->jenis,
                                    'lama' => rupiah($h->harga_lama),
                                    'baru' => rupiah($h->harga_baru),
                                    'user' => $h->user?->name ?? 'Sistem',
                                ])->values()->all(),
                            ];
                        @endphp
                        <tr class="hover:bg-[#faf8ff]">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($p->foto)
                                        <img src="{{ asset($p->foto) }}" alt="" class="w-10 h-10 rounded-lg object-cover shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-[#e6f4f1] text-[#005c55] font-bold flex items-center justify-center shrink-0">{{ strtoupper(substr($p->nama, 0, 2)) }}</div>
                                    @endif
                                    <div>
                                        <div class="font-bold text-[#131b2e]">{{ $p->nama }}</div>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="font-mono text-[10px] text-[#005c55] font-semibold">{{ $p->barcode ?? 'NO-SKU' }}</span>
                                            <span class="bg-[#eaedff] text-[#3e4947] px-1.5 py-0.5 rounded text-[10px]">{{ $p->category?->nama ?? 'Umum' }}</span>
                                            <span class="text-[10px] text-[#00714d] font-semibold">Margin {{ $p->marginPersen() }}%</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                @forelse ($p->units as $u)
                                    <div class="text-[11px] bg-[#f2f3ff] px-2 py-0.5 rounded mb-1 inline-block mr-1">
                                        <strong>{{ $u->nama_satuan }}</strong> = {{ qty($u->isi_per_satuan) }} {{ $p->satuan }}
                                    </div>
                                @empty
                                    <span class="text-[#6e7977]">{{ $p->satuan }}</span>
                                @endforelse
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="font-bold text-[#131b2e]">{{ rupiah($p->harga_jual) }}</div>
                                <div class="text-[10px] text-[#6e7977]">Modal: {{ rupiah($p->harga_beli) }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <div class="font-bold {{ $p->isStokMenipis() ? 'text-red-600' : 'text-[#00714d]' }}">{{ qty($p->stok) }} {{ $p->satuan }}</div>
                                <div class="text-[10px] text-[#6e7977]">Min: {{ qty($p->stok_minimum) }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if ($p->tgl_kedaluwarsa)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $nearExp ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-[#3e4947]' }}">{{ $p->tgl_kedaluwarsa->format('d M Y') }}</span>
                                @else
                                    <span class="text-[11px] text-[#6e7977]">Non-Exp</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1">
                                <button type="button" @click="quickPriceProduct = {{ Js::from($pData) }}" class="px-2 py-1 rounded-lg bg-[#e6f4f1] text-[#005c55] text-[11px] font-semibold">Harga</button>
                                <button type="button" @click="unitProduct = {{ Js::from($pData) }}" class="px-2 py-1 rounded-lg bg-[#eaedff] text-[#131b2e] text-[11px] font-semibold">Satuan</button>
                                <button type="button" @click="editProduct = {{ Js::from($pData) }}" class="px-2 py-1 rounded-lg bg-slate-100 text-[#131b2e] text-[11px] font-semibold">Edit</button>
                                <button type="button" @click="historyProduct = {{ Js::from($pData) }}" class="px-2 py-1 rounded-lg bg-amber-50 text-amber-800 text-[11px] font-semibold">Riwayat</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-[#6e7977]">Tidak ada produk yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $products->links() }}</div>
    </div>

    {{-- Modal Tambah Produk (dengan Foto) --}}
    <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 overflow-y-auto">
        <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="bg-white rounded-2xl max-w-xl w-full p-6 space-y-4 shadow-xl text-xs">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-display font-bold text-lg text-[#131b2e]">Tambah Produk Sembako Baru</h3>
                <button type="button" @click="modalTambah = false" class="text-slate-400 text-lg">×</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="font-semibold text-[#3e4947]">Nama Produk *</label>
                    <input type="text" name="nama" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div class="sm:col-span-2">
                    <label class="font-semibold text-[#3e4947]">Foto Produk (Opsional, max 2MB)</label>
                    <input type="file" name="foto" accept="image/*" class="mt-1 w-full px-3 py-1.5 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Barcode / SKU</label>
                    <input type="text" name="barcode" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Kategori</label>
                    <select name="category_id" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Satuan Dasar *</label>
                    <input type="text" name="satuan" value="pcs" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Lokasi Rak</label>
                    <input type="text" name="lokasi" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Harga Beli *</label>
                    <input type="number" name="harga_beli" required min="0" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Harga Jual Eceran *</label>
                    <input type="number" name="harga_jual" required min="0" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Stok Awal *</label>
                    <input type="number" step="0.1" name="stok" value="0" required min="0" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Stok Minimum *</label>
                    <input type="number" step="0.1" name="stok_minimum" value="10" required min="0" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div class="sm:col-span-2">
                    <label class="font-semibold text-[#3e4947]">Tanggal Kedaluwarsa</label>
                    <input type="date" name="tgl_kedaluwarsa" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalTambah = false" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan Produk</button>
            </div>
        </form>
    </div>

    {{-- Modal Edit Produk Lengkap --}}
    <div x-show="editProduct" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 overflow-y-auto">
        <form method="POST" :action="editProduct?.update_url" enctype="multipart/form-data" class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-3 shadow-xl text-xs">
            @csrf @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-display font-bold text-base text-[#131b2e]">Edit Produk Lengkap</h3>
                <button type="button" @click="editProduct = null" class="text-slate-400 text-lg">×</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="font-semibold">Nama Produk *</label>
                    <input type="text" name="nama" :value="editProduct?.nama" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div class="sm:col-span-2">
                    <label class="font-semibold">Ganti Foto Produk (Opsional)</label>
                    <input type="file" name="foto" accept="image/*" class="mt-1 w-full px-3 py-1.5 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold">Barcode / SKU</label>
                    <input type="text" name="barcode" :value="editProduct?.barcode" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold">Kategori</label>
                    <select name="category_id" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" :selected="editProduct?.category_id == {{ $cat->id }}">{{ $cat->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="font-semibold">Satuan Dasar</label>
                    <input type="text" name="satuan" :value="editProduct?.satuan" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold">Lokasi Rak</label>
                    <input type="text" name="lokasi" :value="editProduct?.lokasi" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold">Harga Beli</label>
                    <input type="number" name="harga_beli" :value="editProduct?.harga_beli" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold">Harga Jual</label>
                    <input type="number" name="harga_jual" :value="editProduct?.harga_jual" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold">Stok Minimum</label>
                    <input type="number" step="0.1" name="stok_minimum" :value="editProduct?.stok_minimum" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold">Tanggal Expired</label>
                    <input type="date" name="tgl_kedaluwarsa" :value="editProduct?.tgl_kedaluwarsa" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="editProduct = null" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    {{-- Modal Kelola Multi-Satuan --}}
    <div x-show="unitProduct" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-xl text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="font-display font-bold text-base text-[#131b2e]">Kelola Multi-Satuan</h3>
                    <div class="text-[#005c55] font-semibold" x-text="unitProduct?.nama"></div>
                </div>
                <button type="button" @click="unitProduct = null" class="text-slate-400 text-lg">×</button>
            </div>
            <div class="space-y-2">
                <template x-for="u in (unitProduct?.units || [])" :key="u.id">
                    <div class="p-2.5 rounded-xl bg-[#f7f8ff] flex items-center justify-between">
                        <div>
                            <strong x-text="u.nama_satuan"></strong> (<span x-text="u.isi_per_satuan + ' ' + unitProduct?.satuan"></span>)
                            <div class="text-[11px] text-[#6e7977]" x-text="'Ecer: Rp ' + Number(u.harga_eceran).toLocaleString('id-ID') + ' • Grosir: Rp ' + Number(u.harga_grosir).toLocaleString('id-ID')"></div>
                        </div>
                        <form method="POST" :action="u.delete_url">
                            @csrf @method('DELETE')
                            <button class="text-red-600 font-semibold">Hapus</button>
                        </form>
                    </div>
                </template>
            </div>
            <form method="POST" :action="unitProduct?.unit_url" class="pt-3 border-t border-slate-100 grid grid-cols-2 gap-2">
                @csrf
                <input type="text" name="nama_satuan" required placeholder="Nama Satuan (mis. Dus 12)" class="px-3 py-2 rounded-lg border border-slate-200">
                <input type="number" step="0.1" name="isi_per_satuan" required placeholder="Isi per satuan dasar" class="px-3 py-2 rounded-lg border border-slate-200">
                <input type="number" name="harga_eceran" required placeholder="Harga Eceran (Rp)" class="px-3 py-2 rounded-lg border border-slate-200">
                <input type="number" name="harga_grosir" placeholder="Harga Grosir (Rp)" class="px-3 py-2 rounded-lg border border-slate-200">
                <input type="number" step="0.1" name="min_qty_grosir" placeholder="Min Qty Grosir (mis. 3)" class="px-3 py-2 rounded-lg border border-slate-200">
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#005c55] text-white font-semibold">+ Tambah Satuan</button>
            </form>
        </div>
    </div>

    {{-- Modal Riwayat Perubahan Harga --}}
    <div x-show="historyProduct" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="font-display font-bold text-base text-[#131b2e]">Riwayat Perubahan Harga</h3>
                    <div class="text-[#005c55] font-semibold" x-text="historyProduct?.nama"></div>
                </div>
                <button type="button" @click="historyProduct = null" class="text-slate-400 text-lg">×</button>
            </div>
            <div class="space-y-2 max-h-64 overflow-y-auto">
                <template x-if="(historyProduct?.history || []).length === 0">
                    <div class="py-6 text-center text-[#6e7977]">Belum ada riwayat perubahan harga.</div>
                </template>
                <template x-for="(h, i) in (historyProduct?.history || [])" :key="i">
                    <div class="p-2.5 rounded-xl bg-[#f7f8ff] flex items-center justify-between">
                        <div>
                            <div class="font-bold text-[#131b2e]" x-text="h.lama + ' → ' + h.baru"></div>
                            <div class="text-[10px] text-[#6e7977]" x-text="h.tanggal + ' • ' + h.user"></div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-[#eaedff] uppercase text-[10px] font-semibold" x-text="h.jenis"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Modal Update Harga Cepat --}}
    <div x-show="quickPriceProduct" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" :action="quickPriceProduct?.price_url" class="bg-white rounded-2xl max-w-sm w-full p-6 space-y-4 shadow-xl text-xs">
            @csrf @method('PATCH')
            <h3 class="font-display font-bold text-base text-[#131b2e]">Perubahan Harga Cepat</h3>
            <div class="font-semibold text-[#005c55]" x-text="quickPriceProduct?.nama"></div>
            <div class="space-y-3">
                <div>
                    <label class="font-semibold text-[#3e4947]">Harga Beli / Modal (Rp)</label>
                    <input type="number" name="harga_beli" :value="quickPriceProduct?.harga_beli" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Harga Jual Eceran Baru (Rp)</label>
                    <input type="number" name="harga_jual" :value="quickPriceProduct?.harga_jual" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="quickPriceProduct = null" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan Harga</button>
            </div>
        </form>
    </div>

    {{-- Modal Tambah Kategori --}}
    <div x-show="modalKategori" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" action="{{ route('categories.store') }}" class="bg-white rounded-2xl max-w-sm w-full p-6 space-y-4 shadow-xl text-xs">
            @csrf
            <h3 class="font-display font-bold text-base text-[#131b2e]">Tambah Kategori Baru</h3>
            <input type="text" name="nama" required placeholder="Contoh: Bumbu Dapur & Kecap" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <div class="flex justify-end gap-2">
                <button type="button" @click="modalKategori = false" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
