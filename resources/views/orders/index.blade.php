@extends('layouts.app')

@section('title', 'Pesan Antar & Order WhatsApp')

@section('content')
<div class="space-y-5" x-data="{ modalOrder: false }">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-semibold text-[#6e7977] uppercase">Operasional • Pesan Antar & Order Online</div>
            <h1 class="font-display font-bold text-2xl text-[#131b2e] mt-1">Pesan Antar & Order WhatsApp</h1>
            <p class="text-sm text-[#6e7977] mt-0.5">Pantau pesanan sembako masuk dari WhatsApp dan katalog warga, atur pengemasan, & tugaskan kurir.</p>
        </div>
        <div class="flex flex-wrap gap-2 self-start">
            <a href="{{ route('catalog.index') }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 hover:bg-[#f2f3ff] text-[#131b2e] text-xs font-semibold">
                🔗 Buka Katalog Publik
            </a>
            <button type="button" @click="modalOrder = true" class="px-4 py-2 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-xs font-semibold">
                + Buat Order Manual
            </button>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Order Masuk</div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-1">{{ $counts['semua'] }} <span class="text-xs font-normal text-[#6e7977]">Pesanan</span></div>
            <div class="text-xs text-[#00714d] font-semibold mt-1">Total {{ rupiah($totalNilai) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Perlu Disiapkan</div>
            <div class="font-display font-bold text-2xl text-amber-700 mt-1">{{ $counts['konfirmasi'] + $counts['disiapkan'] }} <span class="text-xs font-normal text-[#6e7977]">Pesanan</span></div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Sedang Diantar</div>
            <div class="font-display font-bold text-2xl text-[#005c55] mt-1">{{ $counts['diantar'] }} <span class="text-xs font-normal text-[#6e7977]">Pesanan</span></div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Selesai Terkirim</div>
            <div class="font-display font-bold text-2xl text-[#00714d] mt-1">{{ $counts['selesai'] }} <span class="text-xs font-normal text-[#6e7977]">Pesanan</span></div>
        </div>
    </div>

    {{-- Filter Pills --}}
    <div class="flex flex-wrap gap-2 text-xs">
        @foreach (['semua' => 'Semua', 'konfirmasi' => 'Perlu Konfirmasi', 'disiapkan' => 'Sedang Disiapkan', 'diantar' => 'Dalam Pengiriman', 'selesai' => 'Selesai'] as $k => $lbl)
            <a href="{{ route('orders.index', ['status' => $k]) }}"
               class="px-3.5 py-1.5 rounded-xl font-semibold {{ $statusFilter === $k ? 'bg-[#005c55] text-white' : 'bg-white text-[#3e4947] border border-slate-100' }}">
                {{ $lbl }} ({{ $counts[$k] ?? 0 }})
            </a>
        @endforeach
    </div>

    {{-- Order Cards --}}
    <div class="space-y-4">
        @forelse ($orders as $order)
            @php
                $wa = preg_replace('/[^0-9]/', '', $order->telepon ?? '');
                if (str_starts_with($wa, '0')) $wa = '62' . substr($wa, 1);
            @endphp
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 text-xs">
                        <span class="font-mono font-bold text-[#005c55]">#{{ $order->nomor }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $order->sumber === 'whatsapp' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-700' }}">
                            {{ $order->sumber === 'whatsapp' ? 'WhatsApp' : 'Katalog Web' }}
                        </span>
                        <span class="text-[#6e7977]">{{ $order->created_at->format('H:i') }} WIB</span>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold
                        {{ $order->status === 'selesai' ? 'bg-emerald-100 text-emerald-800' : ($order->status === 'diantar' ? 'bg-teal-100 text-teal-800' : ($order->status === 'disiapkan' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800')) }}">
                        {{ ucfirst($order->status) }}{{ $order->kurir ? ' • ' . $order->kurir : '' }}
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-[#f7f8ff] p-3.5 rounded-xl">
                    <div>
                        <div class="font-bold text-sm text-[#131b2e]">{{ $order->nama_pelanggan }}</div>
                        <div class="text-xs text-[#6e7977]">{{ $order->alamat }}{{ $order->jarak ? ' • Jarak ' . $order->jarak : '' }}</div>
                    </div>
                    <div class="sm:text-right">
                        <div class="font-display font-bold text-lg text-[#131b2e]">{{ rupiah($order->total) }}</div>
                        <div class="text-[11px] font-semibold text-[#00714d]">{{ strtoupper($order->metode_bayar) }} {{ $order->catatan ? '• ' . $order->catatan : '' }}</div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    @foreach (($order->items_json ?? []) as $it)
                        <span class="px-2.5 py-1 rounded-lg bg-[#f2f3ff] text-xs font-medium text-[#131b2e]">{{ $it }}</span>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    <div class="flex gap-2">
                        @if ($wa)
                            <a href="https://wa.me/{{ $wa }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-[#f2f3ff] hover:bg-[#eaedff] text-xs font-semibold text-[#131b2e]">Chat WA</a>
                        @endif
                        <a href="{{ route('pos.index', ['order_id' => $order->id]) }}" class="px-3 py-1.5 rounded-lg bg-[#e6f4f1] text-xs font-semibold text-[#005c55]">Proses ke Kasir POS</a>
                    </div>
                    <div class="flex gap-2">
                        @if ($order->status === 'konfirmasi')
                            <form method="POST" action="{{ route('orders.status', $order) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="disiapkan">
                                <button class="px-3.5 py-1.5 rounded-lg bg-[#005c55] text-white text-xs font-semibold">Konfirmasi & Packing</button>
                            </form>
                        @elseif ($order->status === 'disiapkan')
                            <form method="POST" action="{{ route('orders.status', $order) }}" class="flex gap-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="diantar">
                                <input type="hidden" name="kurir" value="Mas Rudi (Motor Box)">
                                <button class="px-3.5 py-1.5 rounded-lg bg-[#005c55] text-white text-xs font-semibold">Tugaskan Kurir & Kirim</button>
                            </form>
                        @elseif ($order->status === 'diantar')
                            <form method="POST" action="{{ route('orders.status', $order) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="selesai">
                                <button class="px-3.5 py-1.5 rounded-lg bg-[#00714d] text-white text-xs font-semibold">✓ Tandai Terkirim</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-10 text-center text-xs text-[#6e7977]">Tidak ada pesanan pada status ini.</div>
        @endforelse
    </div>

    {{-- Modal Order Manual --}}
    <div x-show="modalOrder" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" action="{{ route('orders.store') }}" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-3 shadow-xl text-xs">
            @csrf
            <h3 class="font-display font-bold text-base text-[#131b2e]">Buat Order Pesan Antar</h3>
            <input type="text" name="nama_pelanggan" required placeholder="Nama Pelanggan *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="telepon" placeholder="No. WhatsApp" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="alamat" required placeholder="Alamat Pengiriman *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <div class="grid grid-cols-2 gap-2">
                <select name="sumber" class="px-3 py-2 rounded-lg border border-slate-200">
                    <option value="whatsapp">WhatsApp</option>
                    <option value="katalog_web">Katalog Web</option>
                </select>
                <select name="metode_bayar" class="px-3 py-2 rounded-lg border border-slate-200">
                    <option value="cod">COD Tunai</option>
                    <option value="qris">QRIS</option>
                    <option value="transfer">Transfer</option>
                    <option value="kasbon">Kasbon</option>
                </select>
            </div>
            <input type="number" name="total" required min="0" placeholder="Estimasi Total (Rp) *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <textarea name="items_text" rows="3" required placeholder="Daftar barang (pisahkan dengan koma atau baris baru), mis: Beras 25kg x 1, Minyak 2L x 2" class="w-full px-3 py-2 rounded-lg border border-slate-200"></textarea>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalOrder = false" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan Order</button>
            </div>
        </form>
    </div>
</div>
@endsection
