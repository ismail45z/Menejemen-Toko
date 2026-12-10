<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Katalog Pesan Antar — {{ $settings['nama_toko'] ?? 'Toko Berkah Jaya Sembako' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#faf8ff] text-[#131b2e] min-h-screen" x-data="catalogApp()">
    <header class="bg-[#005c55] text-white sticky top-0 z-20 shadow-sm">
        <div class="max-w-5xl mx-auto px-4 py-4 flex items-center justify-between gap-4">
            <div>
                <div class="font-display font-bold text-lg">{{ $settings['nama_toko'] ?? 'Toko Berkah Jaya Sembako' }}</div>
                <div class="text-xs text-emerald-100">{{ $settings['alamat'] ?? 'Pesan Antar Sembako Cepat' }}</div>
            </div>
            <button type="button" @click="modalCheckout = true" class="px-4 py-2 rounded-xl bg-white text-[#005c55] text-xs font-bold shadow-xs">
                🛒 Keranjang (<span x-text="cart.length"></span>)
            </button>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-6 space-y-5">
        @if (session('order_success'))
            @php
                $ord = session('order_success');
                $wa = preg_replace('/[^0-9]/', '', explode('/', $settings['telepon'] ?? '081298443310')[0]);
                if (str_starts_with($wa, '0')) $wa = '62' . substr($wa, 1);
                $waText = urlencode("Halo {$settings['nama_toko']}, saya {$ord['nama']} baru saja memesan #{$ord['nomor']} ({$ord['items']}) total {$ord['total']}. Mohon diproses ya!");
            @endphp
            <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="font-display font-bold text-emerald-900">Pesanan #{{ $ord['nomor'] }} Berhasil Dikirim!</div>
                    <div class="text-xs text-emerald-800 mt-0.5">Pesanan Anda sudah masuk ke sistem kasir toko. Konfirmasi lewat WhatsApp agar lebih cepat diproses:</div>
                </div>
                <a href="https://wa.me/{{ $wa }}?text={{ $waText }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-[#00714d] text-white text-xs font-bold shrink-0">
                    Kirim Konfirmasi WA →
                </a>
            </div>
        @endif

        <form method="GET" action="{{ route('catalog.index') }}" class="flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari beras, minyak goreng, gula, telur..."
                   class="flex-1 px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-sm focus:outline-none focus:border-[#005c55]">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#005c55] text-white text-sm font-semibold">Cari</button>
        </form>

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach ($products as $p)
                <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex flex-col justify-between">
                    <div>
                        @if ($p->foto)
                            <img src="{{ asset($p->foto) }}" alt="{{ $p->nama }}" class="w-full h-28 object-cover rounded-xl mb-3">
                        @else
                            <div class="w-full h-24 rounded-xl bg-[#e6f4f1] text-[#005c55] flex items-center justify-center font-display font-bold text-xl mb-3">
                                {{ strtoupper(substr($p->nama, 0, 2)) }}
                            </div>
                        @endif
                        <div class="text-[10px] font-semibold text-[#6e7977]">{{ $p->category?->nama ?? 'Sembako' }}</div>
                        <div class="font-display font-bold text-sm text-[#131b2e] mt-0.5">{{ $p->nama }}</div>
                        <div class="font-display font-bold text-base text-[#005c55] mt-2">{{ rupiah($p->harga_jual) }} <span class="text-[11px] font-normal text-[#6e7977]">/ {{ $p->satuan }}</span></div>
                    </div>
                    <button type="button" @click="add({{ $p->id }}, {{ Js::from($p->nama) }}, {{ Js::from($p->satuan) }}, {{ $p->harga_jual }})"
                            class="mt-3 w-full py-2 rounded-xl bg-[#e6f4f1] hover:bg-[#005c55] hover:text-white text-[#005c55] text-xs font-bold transition">
                        + Tambah
                    </button>
                </div>
            @endforeach
        </div>
    </main>

    {{-- Modal Checkout Katalog --}}
    <div x-show="modalCheckout" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 overflow-y-auto">
        <form method="POST" action="{{ route('catalog.store') }}" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl text-xs">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="font-display font-bold text-base text-[#131b2e]">Kirim Pesanan Pesan Antar</h2>
                <button type="button" @click="modalCheckout = false" class="text-slate-400 text-lg">×</button>
            </div>

            <div class="space-y-2 max-h-40 overflow-y-auto">
                <template x-if="cart.length === 0">
                    <div class="text-center text-[#6e7977] py-4">Keranjang masih kosong.</div>
                </template>
                <template x-for="(c, idx) in cart" :key="c.id">
                    <div class="flex items-center justify-between bg-[#f7f8ff] p-2 rounded-lg">
                        <span class="font-semibold" x-text="c.nama + ' × ' + c.qty + ' ' + c.satuan"></span>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-[#005c55]" x-text="'Rp ' + (c.qty * c.harga).toLocaleString('id-ID')"></span>
                            <button type="button" @click="cart.splice(idx, 1)" class="text-red-500 font-bold">×</button>
                        </div>
                    </div>
                </template>
            </div>

            <input type="hidden" name="items_text" :value="cart.map(c => c.nama + ' × ' + c.qty + ' ' + c.satuan).join(', ')">
            <input type="hidden" name="total" :value="total()">

            <div class="flex justify-between font-bold text-sm pt-2 border-t border-slate-100">
                <span>Estimasi Total:</span>
                <span class="text-[#005c55]" x-text="'Rp ' + total().toLocaleString('id-ID')"></span>
            </div>

            <input type="text" name="nama_pelanggan" required placeholder="Nama Anda *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="telepon" required placeholder="No. WhatsApp *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <textarea name="alamat" rows="2" required placeholder="Alamat Lengkap Pengiriman *" class="w-full px-3 py-2 rounded-lg border border-slate-200"></textarea>
            <select name="metode_bayar" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                <option value="cod">Bayar di Tempat (COD Tunai)</option>
                <option value="qris">QRIS</option>
                <option value="transfer">Transfer Bank</option>
            </select>

            <div class="flex justify-end gap-2">
                <button type="button" @click="modalCheckout = false" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Tutup</button>
                <button type="submit" :disabled="cart.length === 0" class="px-4 py-2 rounded-xl bg-[#005c55] disabled:opacity-50 text-white font-semibold">Pesan Sekarang</button>
            </div>
        </form>
    </div>

    <script>
        function catalogApp() {
            return {
                cart: [],
                modalCheckout: false,
                add(id, nama, satuan, harga) {
                    const ex = this.cart.find(i => i.id === id);
                    if (ex) ex.qty++;
                    else this.cart.push({ id, nama, satuan, harga, qty: 1 });
                },
                total() {
                    return this.cart.reduce((s, c) => s + (c.qty * c.harga), 0);
                }
            };
        }
    </script>
</body>
</html>
