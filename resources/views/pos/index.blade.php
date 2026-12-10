@extends('layouts.app')

@section('title', 'Kasir POS')

@section('content')
@php
    $posProducts = $products->map(function ($p) {
        return [
            'id' => $p->id,
            'nama' => $p->nama,
            'foto' => $p->foto ? asset($p->foto) : null,
            'barcode' => $p->barcode ?? '',
            'category_id' => $p->category_id,
            'category_nama' => $p->category?->nama ?? 'Umum',
            'satuan' => $p->satuan,
            'stok' => (float) $p->stok,
            'stok_minimum' => (float) $p->stok_minimum,
            'harga_jual' => (int) $p->harga_jual,
            'units' => $p->units->map(fn ($u) => [
                'id' => $u->id,
                'nama_satuan' => $u->nama_satuan,
                'isi_per_satuan' => (float) $u->isi_per_satuan,
                'harga_eceran' => (int) $u->harga_eceran,
                'harga_grosir' => (int) $u->harga_grosir,
                'min_qty_grosir' => (float) $u->min_qty_grosir,
            ])->values()->all(),
        ];
    })->values();
@endphp

<div x-data="posApp({
        products: {{ Js::from($posProducts) }},
        prefillOrder: {{ Js::from($prefillOrder) }},
        isAdmin: {{ auth()->user()->isAdmin() ? 'true' : 'false' }},
        storeUrl: '{{ route('pos.store') }}',
        csrf: '{{ csrf_token() }}'
     })"
     @keydown.window="handleShortcut($event)"
     class="space-y-4">

    @if ($prefillOrder)
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-2.5 rounded-xl text-xs flex items-center justify-between">
            <span>Keranjang diisi otomatis dari pesanan pesan antar <strong>#{{ $prefillOrder['nomor'] }}</strong>. Periksa kuantitas sebelum bayar.</span>
            <a href="{{ route('pos.index') }}" class="font-semibold underline">Reset</a>
        </div>
    @endif

    {{-- Top Info Bar --}}
    <div class="bg-white rounded-2xl p-4 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-5">
            <div>
                <div class="text-[10px] font-semibold uppercase tracking-wider text-[#6e7977]">No. Transaksi</div>
                <div class="font-mono font-bold text-sm text-[#131b2e]">#{{ $nextNomor }}</div>
            </div>
            <div>
                <div class="text-[10px] font-semibold uppercase tracking-wider text-[#6e7977]">Kasir Bertugas</div>
                <div class="text-sm font-semibold text-[#131b2e]">{{ auth()->user()->name }} <span class="text-xs text-[#6e7977] font-normal">({{ auth()->user()->shift ?? auth()->user()->roleLabel() }})</span></div>
            </div>
            <div class="inline-flex bg-[#f2f3ff] p-1 rounded-lg">
                <button type="button" @click="setTipeHarga('eceran')"
                        :class="tipeHarga === 'eceran' ? 'bg-[#005c55] text-white shadow-xs' : 'text-[#3e4947]'"
                        class="px-3 py-1.5 rounded-md text-xs font-semibold transition">Eceran</button>
                <button type="button" @click="setTipeHarga('grosir')"
                        :class="tipeHarga === 'grosir' ? 'bg-[#005c55] text-white shadow-xs' : 'text-[#3e4947]'"
                        class="px-3 py-1.5 rounded-md text-xs font-semibold transition">Grosir</button>
            </div>
            <button type="button" @click="modalHeld = true" x-show="heldCarts.length > 0" x-cloak
                    class="px-3 py-1.5 rounded-lg bg-amber-100 text-amber-800 text-xs font-semibold">
                ⏸ Ditahan (<span x-text="heldCarts.length"></span>)
            </button>
            <button type="button" @click="modalHistory = true"
                    class="px-3 py-1.5 rounded-lg bg-[#eaedff] hover:bg-[#dce1ff] text-[#131b2e] text-xs font-semibold">
                Riwayat Hari Ini ({{ $todaySales->count() }})
            </button>
        </div>

        <div class="flex items-center gap-2 min-w-[230px]">
            <label class="text-[11px] font-semibold text-[#6e7977] shrink-0">Pelanggan [F3]:</label>
            <select x-model="customerId" x-ref="customerSelect"
                    class="w-full text-xs font-semibold text-[#131b2e] bg-[#f2f3ff] border border-slate-200 rounded-lg px-2.5 py-2 focus:outline-none focus:border-[#0f766e]">
                <option value="">Pelanggan Umum (Walk-in)</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}">{{ $c->nama }} ({{ ucfirst($c->tipe) }})</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Main 2-Column POS Grid --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        {{-- Left: Search, Categories & Product Cards --}}
        <div class="xl:col-span-7 space-y-4">
            <div class="bg-white rounded-2xl p-3 shadow-[0px_1px_6px_rgba(0,0,0,0.03)] border border-slate-100 flex items-center gap-2">
                <span class="w-9 h-9 rounded-lg bg-[#e6f4f1] text-[#005c55] flex items-center justify-center font-mono text-xs font-bold shrink-0">|||</span>
                <input x-ref="barcodeInput" x-model="search" @keydown.enter.prevent="scanEnter()" type="text"
                       placeholder="Scan Barcode atau ketik nama produk (F2)..."
                       class="flex-1 text-sm text-[#131b2e] placeholder-[#6e7977] focus:outline-none">
                <span class="bg-[#eaedff] text-[#3e4947] font-mono text-[10px] font-bold px-2 py-1 rounded">F2</span>
                <button type="button" @click="scanEnter()" class="px-3 py-1.5 rounded-lg bg-[#005c55] text-white text-xs font-semibold">+ Enter</button>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" @click="selectedCategory = null"
                        :class="selectedCategory === null ? 'bg-[#005c55] text-white' : 'bg-white text-[#3e4947] border border-slate-200 hover:bg-[#f2f3ff]'"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold transition">Semua</button>
                @foreach ($categories as $cat)
                    <button type="button" @click="selectedCategory = {{ $cat->id }}"
                            :class="selectedCategory === {{ $cat->id }} ? 'bg-[#005c55] text-white' : 'bg-white text-[#3e4947] border border-slate-200 hover:bg-[#f2f3ff]'"
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold transition">{{ $cat->nama }}</button>
                @endforeach
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                <template x-for="product in filteredProducts()" :key="product.id">
                    <div class="bg-white rounded-2xl p-3.5 border border-slate-100 shadow-[0px_1px_5px_rgba(0,0,0,0.03)] hover:border-[#0f766e] transition flex flex-col justify-between">
                        <div>
                            <template x-if="product.foto">
                                <img :src="product.foto" :alt="product.nama" class="w-full h-20 object-cover rounded-xl mb-2">
                            </template>
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                      :class="product.stok <= product.stok_minimum ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-800'"
                                      x-text="'Stok: ' + product.stok + ' ' + product.satuan"></span>
                            </div>
                            <div class="font-display font-bold text-xs text-[#131b2e] mt-2 line-clamp-2" x-text="product.nama"></div>
                            <div class="text-[10px] text-[#6e7977] mt-0.5 font-mono" x-text="product.barcode || '-'"></div>
                        </div>

                        <div class="mt-3 pt-2.5 border-t border-slate-100 space-y-1.5">
                            <template x-if="product.units.length > 0">
                                <div class="space-y-1">
                                    <template x-for="unit in product.units" :key="unit.id">
                                        <button type="button" @click="addToCart(product, unit)"
                                                class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg bg-[#f7f8ff] hover:bg-[#e6f4f1] text-left transition group">
                                            <span class="text-[11px] font-semibold text-[#3e4947] group-hover:text-[#005c55] truncate" x-text="unit.nama_satuan"></span>
                                            <span class="text-[11px] font-bold text-[#005c55] shrink-0"
                                                  x-text="formatRp(tipeHarga === 'grosir' && unit.harga_grosir > 0 ? unit.harga_grosir : unit.harga_eceran)"></span>
                                        </button>
                                    </template>
                                </div>
                            </template>
                            <template x-if="product.units.length === 0">
                                <button type="button" @click="addToCart(product, null)"
                                        class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg bg-[#f7f8ff] hover:bg-[#e6f4f1] transition">
                                    <span class="text-[11px] font-semibold text-[#3e4947]" x-text="product.satuan"></span>
                                    <span class="text-[11px] font-bold text-[#005c55]" x-text="formatRp(product.harga_jual)"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Right: Keranjang Belanja & Pembayaran --}}
        <div class="xl:col-span-5 bg-white rounded-2xl p-5 shadow-[0px_2px_12px_rgba(0,0,0,0.04)] border border-slate-100 space-y-4 sticky top-20">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <h2 class="font-display font-bold text-base text-[#131b2e]">Keranjang Belanja</h2>
                    <span class="bg-[#005c55] text-white text-[11px] font-bold px-2 py-0.5 rounded-full" x-text="cart.length + ' Item'"></span>
                </div>
                <button type="button" @click="clearCart()" class="text-xs text-red-600 hover:underline font-semibold" x-show="cart.length > 0">Kosongkan</button>
            </div>

            <div class="max-h-[280px] overflow-y-auto divide-y divide-slate-100">
                <template x-if="cart.length === 0">
                    <div class="py-10 text-center text-xs text-[#6e7977]">
                        Belum ada barang di keranjang.<br>Klik produk di sebelah kiri atau scan barcode.
                    </div>
                </template>
                <template x-for="(item, idx) in cart" :key="item.key">
                    <div class="py-3 flex items-center justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold text-[#131b2e] truncate" x-text="item.nama"></div>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="text-[10px] font-semibold bg-[#eaedff] text-[#3e4947] px-1.5 py-0.5 rounded" x-text="item.unit_nama"></span>
                                <span class="text-[11px] text-[#6e7977]" x-text="'@ ' + formatRp(item.harga)"></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 bg-[#f2f3ff] rounded-lg p-1">
                            <button type="button" @click="changeQty(idx, -1)" class="w-6 h-6 rounded bg-white text-xs font-bold hover:bg-slate-100">−</button>
                            <input type="number" step="0.25" min="0.25" x-model.number="item.qty" @input="recalcItem(idx)"
                                   class="w-11 text-center text-xs font-bold bg-transparent focus:outline-none">
                            <button type="button" @click="changeQty(idx, 1)" class="w-6 h-6 rounded bg-white text-xs font-bold hover:bg-slate-100">+</button>
                        </div>
                        <div class="text-right min-w-[76px]">
                            <div class="text-xs font-bold text-[#131b2e]" x-text="formatRp(item.qty * item.harga)"></div>
                        </div>
                        <button type="button" @click="removeItem(idx)" class="text-slate-400 hover:text-red-600 text-sm px-1">×</button>
                    </div>
                </template>
            </div>

            {{-- Totals & Discount --}}
            <div class="border-t border-slate-100 pt-3 space-y-2 text-xs">
                <div class="flex justify-between text-[#3e4947]">
                    <span>Subtotal Penjualan</span>
                    <span class="font-semibold" x-text="formatRp(subtotal())"></span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#3e4947]">Potongan / Diskon (Rp)</span>
                    <input type="number" min="0" step="500" x-model.number="diskon"
                           class="w-28 text-right px-2 py-1 rounded-lg border border-slate-200 text-xs font-semibold text-red-600 focus:outline-none focus:border-[#0f766e]">
                </div>
                <div x-show="needsSupervisorPin()" x-cloak class="bg-amber-50 border border-amber-200 rounded-xl p-2.5 flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold text-amber-800">Diskon &gt; 5% butuh PIN Supervisor:</span>
                    <input type="password" maxlength="6" x-model="supervisorPin" placeholder="PIN Admin"
                           class="w-24 px-2 py-1 rounded-lg border border-amber-300 bg-white text-center font-mono text-xs">
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                    <div>
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-[#6e7977]">Total Tagihan Bersih</div>
                        <div class="text-[11px] text-[#6e7977]" x-text="cart.length + ' Jenis Barang'"></div>
                    </div>
                    <div class="font-display font-extrabold text-2xl text-[#005c55]" x-text="formatRp(total())"></div>
                </div>
            </div>

            {{-- Metode Pembayaran --}}
            <div class="grid grid-cols-3 gap-2">
                <button type="button" @click="metode = 'tunai'" :class="metode === 'tunai' ? 'bg-[#005c55] text-white' : 'bg-[#f2f3ff] text-[#3e4947]'" class="py-2.5 rounded-xl text-xs font-semibold transition">Tunai (Cash)</button>
                <button type="button" @click="metode = 'qris'; bayar = total()" :class="metode === 'qris' ? 'bg-[#005c55] text-white' : 'bg-[#f2f3ff] text-[#3e4947]'" class="py-2.5 rounded-xl text-xs font-semibold transition">QRIS / Transfer</button>
                <button type="button" @click="metode = 'kasbon'; bayar = 0" :class="metode === 'kasbon' ? 'bg-[#893a00] text-white' : 'bg-[#f2f3ff] text-[#3e4947]'" class="py-2.5 rounded-xl text-xs font-semibold transition">Buku Kasbon</button>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between text-[11px] font-semibold text-[#6e7977]">
                    <span x-text="metode === 'kasbon' ? 'DP / BAYAR SEBAGIAN (OPSIONAL)' : 'UANG DITERIMA (RP)'"></span>
                    <span class="font-mono">Shortcut: F8</span>
                </div>
                <input x-ref="bayarInput" type="number" min="0" step="1000" x-model.number="bayar"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#f2f3ff] border border-slate-200 font-display font-bold text-lg text-[#131b2e] focus:outline-none focus:border-[#0f766e]">
                <div class="text-[11px] text-[#005c55] font-semibold text-right" x-show="bayar > 0" x-text="'Terbaca: ' + formatRp(bayar)"></div>

                <div class="grid grid-cols-4 gap-1.5" x-show="metode === 'tunai'">
                    <button type="button" @click="bayar = total()" class="py-1.5 rounded-lg bg-[#eaedff] hover:bg-[#dce1ff] text-[11px] font-semibold">Uang Pas</button>
                    <button type="button" @click="bayar = (bayar || 0) + 50000" class="py-1.5 rounded-lg bg-[#eaedff] hover:bg-[#dce1ff] text-[11px] font-semibold">+ 50rb</button>
                    <button type="button" @click="bayar = (bayar || 0) + 100000" class="py-1.5 rounded-lg bg-[#eaedff] hover:bg-[#dce1ff] text-[11px] font-semibold">+ 100rb</button>
                    <button type="button" @click="bayar = Math.ceil(total() / 50000) * 50000" class="py-1.5 rounded-lg bg-[#eaedff] hover:bg-[#dce1ff] text-[11px] font-semibold">Bulatkan</button>
                </div>

                <div x-show="metode === 'kasbon'" x-cloak class="pt-1">
                    <label class="block text-[11px] font-semibold text-[#6e7977] mb-1">Tanggal Jatuh Tempo Kasbon</label>
                    <input type="date" x-model="jatuhTempo" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                </div>

                <div class="p-3 rounded-xl flex items-center justify-between text-sm font-bold"
                     :class="metode === 'kasbon' ? 'bg-amber-50 text-amber-800' : 'bg-[rgba(108,248,187,0.35)] text-[#00714d]'">
                    <span x-text="metode === 'kasbon' ? 'Sisa Masuk Kasbon:' : 'Kembalian:'"></span>
                    <span x-text="formatRp(metode === 'kasbon' ? Math.max(0, total() - (bayar || 0)) : Math.max(0, (bayar || 0) - total()))"></span>
                </div>
            </div>

            <div x-show="errorMsg" x-cloak class="bg-red-50 border border-red-200 text-red-700 text-xs px-3 py-2 rounded-lg" x-text="errorMsg"></div>

            <div class="flex gap-2">
                <button type="button" @click="holdCart()" :disabled="cart.length === 0"
                        class="px-4 py-3.5 rounded-xl bg-[#f2f3ff] hover:bg-[#eaedff] disabled:opacity-50 text-[#131b2e] text-xs font-bold shrink-0">
                    ⏸ Tahan [F4]
                </button>
                <button type="button" @click="submitSale()" :disabled="loading || cart.length === 0"
                        class="flex-1 py-3.5 rounded-xl bg-[#005c55] hover:bg-[#004943] disabled:opacity-50 text-white font-display font-bold text-sm transition shadow-sm">
                    <span x-show="!loading">🖨 Bayar & Cetak Struk [F9]</span>
                    <span x-show="loading" x-cloak>Menyimpan Transaksi...</span>
                </button>
            </div>

            {{-- Shortcut Helper Footer sesuai Figma POS --}}
            <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[10px] text-[#6e7977] font-mono">
                <span><strong>[F2]</strong> Cari/Scan</span>
                <span><strong>[F3]</strong> Pelanggan</span>
                <span><strong>[F4]</strong> Tahan</span>
                <span><strong>[F8]</strong> Input Bayar</span>
                <span><strong>[F9]</strong> Cetak Struk</span>
            </div>
        </div>
    </div>

    {{-- Modal Keranjang Ditahan (Hold) --}}
    <div x-show="modalHeld" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-display font-bold text-base text-[#131b2e]">Transaksi Ditahan (Hold)</h3>
                <button type="button" @click="modalHeld = false" class="text-slate-400 text-lg">×</button>
            </div>
            <div class="space-y-2 max-h-64 overflow-y-auto">
                <template x-for="(h, idx) in heldCarts" :key="h.id">
                    <div class="p-3 rounded-xl bg-[#f7f8ff] flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-[#131b2e]" x-text="h.label"></div>
                            <div class="text-[11px] text-[#6e7977]" x-text="h.cart.length + ' item • ' + formatRp(h.total)"></div>
                        </div>
                        <div class="flex gap-1.5">
                            <button type="button" @click="resumeHeld(idx)" class="px-3 py-1.5 rounded-lg bg-[#005c55] text-white font-semibold">Lanjutkan</button>
                            <button type="button" @click="deleteHeld(idx)" class="px-2.5 py-1.5 rounded-lg bg-red-50 text-red-600 font-semibold">Hapus</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Modal Riwayat Transaksi Hari Ini + Void --}}
    <div x-show="modalHistory" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 space-y-4 shadow-xl text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-display font-bold text-base text-[#131b2e]">Transaksi Hari Ini (Cetak Ulang / Void)</h3>
                <button type="button" @click="modalHistory = false" class="text-slate-400 text-lg">×</button>
            </div>
            <div class="space-y-2 max-h-80 overflow-y-auto">
                @forelse ($todaySales as $ts)
                    <div class="p-3 rounded-xl bg-[#f7f8ff] flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="font-mono font-bold text-[#131b2e]">#{{ $ts->nomor }} <span class="font-sans font-normal text-[#6e7977]">• {{ $ts->tanggal->format('H:i') }}</span></div>
                            <div class="text-[11px] text-[#6e7977]">{{ $ts->customer?->nama ?? 'Pelanggan Umum' }} • {{ strtoupper($ts->metode_bayar) }} • <strong>{{ rupiah($ts->total) }}</strong></div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('pos.receipt', $ts) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 font-semibold">Struk</a>
                            @if ($ts->status !== 'void')
                                <button type="button" @click="voidTarget = { nomor: '{{ $ts->nomor }}', url: '{{ route('pos.void', $ts) }}' }"
                                        class="px-2.5 py-1.5 rounded-lg bg-red-50 text-red-700 font-semibold">Void</button>
                            @else
                                <span class="px-2 py-1 rounded bg-red-100 text-red-700 font-semibold text-[10px]">VOID</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-[#6e7977]">Belum ada transaksi hari ini.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Void Struk --}}
    <div x-show="voidTarget" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <form method="POST" :action="voidTarget?.url" class="bg-white rounded-2xl max-w-sm w-full p-6 space-y-3 shadow-xl text-xs">
            @csrf
            <h3 class="font-display font-bold text-base text-red-700">Batalkan (Void) Struk #<span x-text="voidTarget?.nomor"></span></h3>
            <p class="text-[#6e7977]">Stok seluruh barang pada transaksi ini akan dikembalikan otomatis ke gudang.</p>
            <input type="text" name="reason" required placeholder="Alasan pembatalan (mis. Salah input barang) *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            @if (! auth()->user()->isAdmin())
                <input type="password" name="supervisor_pin" required maxlength="6" placeholder="PIN Supervisor / Admin *" class="w-full px-3 py-2 rounded-lg border border-amber-300 font-mono">
            @endif
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="voidTarget = null" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 text-white font-semibold">Konfirmasi Void</button>
            </div>
        </form>
    </div>

    {{-- Modal Struk Berhasil --}}
    <div x-show="receiptUrl" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 text-center space-y-4 shadow-xl">
            <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto text-xl font-bold">✓</div>
            <div>
                <h3 class="font-display font-bold text-lg text-[#131b2e]">Transaksi Berhasil!</h3>
                <p class="text-xs text-[#6e7977] mt-1" x-text="successMsg"></p>
            </div>
            <div class="flex gap-2 justify-center">
                <a :href="receiptUrl" target="_blank" class="px-4 py-2.5 rounded-xl bg-[#005c55] text-white text-xs font-semibold">Cetak Struk Thermal</a>
                <button type="button" @click="window.location.href = '{{ route('pos.index') }}'" class="px-4 py-2.5 rounded-xl bg-[#f2f3ff] text-[#131b2e] text-xs font-semibold">Transaksi Baru</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function posApp(cfg) {
    return {
        products: cfg.products,
        isAdmin: cfg.isAdmin,
        search: '',
        selectedCategory: null,
        tipeHarga: 'eceran',
        customerId: '',
        cart: [],
        diskon: 0,
        supervisorPin: '',
        metode: 'tunai',
        bayar: 0,
        jatuhTempo: new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10),
        loading: false,
        errorMsg: '',
        successMsg: '',
        receiptUrl: '',
        heldCarts: [],
        modalHeld: false,
        modalHistory: false,
        voidTarget: null,

        init() {
            try {
                this.heldCarts = JSON.parse(localStorage.getItem('tokosembako_held_carts') || '[]');
            } catch (e) { this.heldCarts = []; }

            if (cfg.prefillOrder) {
                if (cfg.prefillOrder.customer_id) this.customerId = String(cfg.prefillOrder.customer_id);
                if (cfg.prefillOrder.metode) this.metode = cfg.prefillOrder.metode;
                (cfg.prefillOrder.items || []).forEach(it => {
                    const prod = this.products.find(p => p.id === it.product_id);
                    if (prod) {
                        const unit = prod.units.find(u => u.id === it.unit_id) || prod.units[0] || null;
                        this.addToCart(prod, unit, it.qty);
                    }
                });
            }
        },

        filteredProducts() {
            const q = this.search.trim().toLowerCase();
            return this.products.filter(p => {
                if (this.selectedCategory && p.category_id !== this.selectedCategory) return false;
                if (!q) return true;
                return p.nama.toLowerCase().includes(q) || p.barcode.toLowerCase().includes(q);
            });
        },

        setTipeHarga(tipe) {
            this.tipeHarga = tipe;
            this.cart.forEach((_, idx) => this.recalcItem(idx));
        },

        priceFor(product, unit, qty) {
            if (!unit) return product.harga_jual;
            const useGrosir = unit.harga_grosir > 0 && (this.tipeHarga === 'grosir' || (unit.min_qty_grosir > 0 && qty >= unit.min_qty_grosir));
            return useGrosir ? unit.harga_grosir : unit.harga_eceran;
        },

        addToCart(product, unit, addQty = 1) {
            const key = product.id + ':' + (unit ? unit.id : 0);
            const existing = this.cart.find(i => i.key === key);
            if (existing) {
                existing.qty = Number((existing.qty + addQty).toFixed(2));
                existing.harga = this.priceFor(product, unit, existing.qty);
            } else {
                this.cart.push({
                    key,
                    product_id: product.id,
                    unit_id: unit ? unit.id : null,
                    nama: product.nama,
                    unit_nama: unit ? unit.nama_satuan : product.satuan,
                    qty: addQty,
                    harga: this.priceFor(product, unit, addQty),
                    _product: product,
                    _unit: unit,
                });
            }
            if (this.metode !== 'kasbon') this.bayar = this.total();
        },

        changeQty(idx, delta) {
            const item = this.cart[idx];
            item.qty = Number((item.qty + delta).toFixed(2));
            if (item.qty <= 0) this.cart.splice(idx, 1);
            else this.recalcItem(idx);
            if (this.metode !== 'kasbon') this.bayar = this.total();
        },

        recalcItem(idx) {
            const item = this.cart[idx];
            if (!item) return;
            item.harga = this.priceFor(item._product, item._unit, item.qty);
        },

        removeItem(idx) {
            this.cart.splice(idx, 1);
            if (this.metode !== 'kasbon') this.bayar = this.total();
        },

        clearCart() {
            this.cart = [];
            this.diskon = 0;
            this.bayar = 0;
            this.supervisorPin = '';
        },

        holdCart() {
            if (this.cart.length === 0) return;
            const time = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            this.heldCarts.unshift({
                id: Date.now(),
                label: 'Ditahan pukul ' + time,
                customerId: this.customerId,
                tipeHarga: this.tipeHarga,
                diskon: this.diskon,
                total: this.total(),
                cart: this.cart.map(({ _product, _unit, ...rest }) => rest),
            });
            localStorage.setItem('tokosembako_held_carts', JSON.stringify(this.heldCarts));
            this.clearCart();
        },

        resumeHeld(idx) {
            const h = this.heldCarts[idx];
            this.clearCart();
            this.customerId = h.customerId || '';
            this.tipeHarga = h.tipeHarga || 'eceran';
            this.diskon = h.diskon || 0;
            h.cart.forEach(item => {
                const prod = this.products.find(p => p.id === item.product_id);
                if (prod) {
                    const unit = prod.units.find(u => u.id === item.unit_id) || null;
                    this.cart.push({ ...item, _product: prod, _unit: unit });
                }
            });
            this.bayar = this.total();
            this.heldCarts.splice(idx, 1);
            localStorage.setItem('tokosembako_held_carts', JSON.stringify(this.heldCarts));
            this.modalHeld = false;
        },

        deleteHeld(idx) {
            this.heldCarts.splice(idx, 1);
            localStorage.setItem('tokosembako_held_carts', JSON.stringify(this.heldCarts));
        },

        needsSupervisorPin() {
            return !this.isAdmin && this.subtotal() > 0 && (this.diskon / this.subtotal()) > 0.05;
        },

        scanEnter() {
            const q = this.search.trim().toLowerCase();
            if (!q) return;
            const exact = this.products.find(p => p.barcode.toLowerCase() === q) || this.filteredProducts()[0];
            if (exact) {
                this.addToCart(exact, exact.units[0] || null);
                this.search = '';
            }
        },

        subtotal() {
            return Math.round(this.cart.reduce((s, i) => s + (i.qty * i.harga), 0));
        },

        total() {
            return Math.max(0, this.subtotal() - (this.diskon || 0));
        },

        formatRp(n) {
            return 'Rp ' + Number(Math.round(n || 0)).toLocaleString('id-ID');
        },

        handleShortcut(e) {
            if (e.key === 'F2') { e.preventDefault(); this.$refs.barcodeInput?.focus(); }
            if (e.key === 'F3') { e.preventDefault(); this.$refs.customerSelect?.focus(); }
            if (e.key === 'F4') { e.preventDefault(); this.holdCart(); }
            if (e.key === 'F8') { e.preventDefault(); this.$refs.bayarInput?.focus(); }
            if (e.key === 'F9') { e.preventDefault(); this.submitSale(); }
        },

        async submitSale() {
            if (this.cart.length === 0 || this.loading) return;
            this.errorMsg = '';
            if (this.metode === 'kasbon' && !this.customerId) {
                this.errorMsg = 'Pilih pelanggan terlebih dahulu untuk transaksi Buku Kasbon.';
                return;
            }
            this.loading = true;
            try {
                const res = await fetch(cfg.storeUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                    body: JSON.stringify({
                        customer_id: this.customerId || null,
                        tipe_harga: this.tipeHarga,
                        diskon: this.diskon || 0,
                        supervisor_pin: this.supervisorPin || null,
                        metode_bayar: this.metode,
                        jumlah_dibayar: this.bayar || 0,
                        jatuh_tempo: this.metode === 'kasbon' ? this.jatuhTempo : null,
                        items: this.cart.map(i => ({
                            product_id: i.product_id,
                            unit_id: i.unit_id,
                            qty: i.qty,
                            harga: i.harga,
                        })),
                    }),
                });
                const json = await res.json();
                if (!res.ok) {
                    const firstErr = json.errors ? Object.values(json.errors)[0][0] : null;
                    this.errorMsg = firstErr || json.message || 'Gagal menyimpan transaksi.';
                } else {
                    this.successMsg = json.message;
                    this.receiptUrl = json.receipt_url;
                }
            } catch (err) {
                this.errorMsg = 'Terjadi kesalahan jaringan.';
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush
@endsection
