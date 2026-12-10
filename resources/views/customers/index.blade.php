@extends('layouts.app')

@section('title', 'Pelanggan & Member')

@section('content')
<div class="space-y-5" x-data="{ modalAdd: false, redeemTarget: null, editCustomer: null }">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-semibold text-[#6e7977] uppercase">Operasional • Pelanggan & Loyalitas</div>
            <h1 class="font-display font-bold text-2xl text-[#131b2e] mt-1">Data Pelanggan & Program Member</h1>
            <p class="text-sm text-[#6e7977] mt-0.5">Kelola database warga langganan, mitra warung grosir, akumulasi poin belanja, & limit kredit kasbon.</p>
        </div>
        <button type="button" @click="modalAdd = true" class="px-4 py-2 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-xs font-semibold self-start transition">
            + Tambah Pelanggan Baru
        </button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Total Pelanggan Terdaftar</div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-1.5">{{ $totalPelanggan }}</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Member Aktif</div>
            <div class="font-display font-bold text-2xl text-[#005c55] mt-1.5">{{ $memberAktif }}</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Total Poin Beredar</div>
            <div class="font-display font-bold text-2xl text-[#00714d] mt-1.5">{{ number_format($totalPoin, 0, ',', '.') }}</div>
            <div class="text-[11px] text-[#6e7977] mt-0.5">Setara {{ rupiah($totalPoin * 100) }} voucher</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs">
            <div class="text-[11px] font-semibold uppercase text-[#6e7977]">Rata-rata Belanja / Trx</div>
            <div class="font-display font-bold text-2xl text-[#131b2e] mt-1.5">{{ rupiah($rataBelanja) }}</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#f7f8ff] text-[10px] font-semibold uppercase text-[#6e7977] border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">Nama & ID Member</th>
                        <th class="px-4 py-3">Segmen & No. WA</th>
                        <th class="px-4 py-3 text-center">Tier & Poin</th>
                        <th class="px-4 py-3 text-right">Limit & Saldo Kasbon</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($customers as $c)
                        @php
                            $tier = $c->poin >= 2000 ? 'Gold' : ($c->poin >= 1000 ? 'Silver' : 'Reguler');
                            $sisa = $c->sisaKasbon();
                        @endphp
                        <tr class="hover:bg-[#faf8ff]">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-full bg-[#e6f4f1] text-[#005c55] font-bold flex items-center justify-center shrink-0">{{ $c->inisial() }}</span>
                                    <div>
                                        <div class="font-bold text-[#131b2e]">{{ $c->nama }}</div>
                                        <div class="text-[10px] font-mono text-[#6e7977]">MBR-{{ str_pad((string)$c->id, 3, '0', STR_PAD_LEFT) }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-[#131b2e]">{{ ucfirst($c->tipe) }}</div>
                                <div class="text-[11px] text-[#6e7977]">{{ $c->telepon ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $tier === 'Gold' ? 'bg-amber-100 text-amber-800' : ($tier === 'Silver' ? 'bg-slate-200 text-slate-700' : 'bg-[#eaedff] text-[#3e4947]') }}">{{ $tier }}</span>
                                <div class="font-bold text-[#131b2e] mt-1">{{ number_format($c->poin, 0, ',', '.') }} Poin</div>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="font-bold {{ $sisa > 0 ? 'text-[#893a00]' : 'text-[#00714d]' }}">{{ $sisa > 0 ? rupiah($sisa) : 'Rp 0 (Lunas)' }}</div>
                                <div class="text-[10px] text-[#6e7977]">Limit: {{ rupiah($c->batas_kasbon) }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-right space-x-1 whitespace-nowrap">
                                <button type="button" @click="editCustomer = { nama: {{ Js::from($c->nama) }}, telepon: {{ Js::from($c->telepon ?? '') }}, alamat: {{ Js::from($c->alamat ?? '') }}, tipe: '{{ $c->tipe }}', batas_kasbon: {{ $c->batas_kasbon }}, url: '{{ route('customers.update', $c) }}' }"
                                        class="px-2.5 py-1.5 rounded-lg bg-[#eaedff] text-[#131b2e] text-[11px] font-semibold">Edit</button>
                                @if ($c->poin >= 100)
                                    <button type="button" @click="redeemTarget = { nama: {{ Js::from($c->nama) }}, poin: {{ $c->poin }}, url: '{{ route('customers.redeem', $c) }}' }"
                                            class="px-3 py-1.5 rounded-lg bg-[#e6f4f1] hover:bg-[#d1ece6] text-[#005c55] text-[11px] font-semibold">Tukar Poin</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $customers->links() }}</div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs">
            <h2 class="font-display font-bold text-base text-[#131b2e] mb-3">Skema Poin & Reward Sembako</h2>
            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-3.5 rounded-xl bg-[#f7f8ff]">
                    <div class="text-[#6e7977] font-semibold">Perolehan Poin</div>
                    <div class="font-display font-bold text-sm text-[#005c55] mt-1">Belanja Rp 10.000 = 1 Poin</div>
                    <div class="text-[11px] text-[#6e7977] mt-1">Otomatis bertambah di setiap transaksi tunai & QRIS.</div>
                </div>
                <div class="p-3.5 rounded-xl bg-[#f7f8ff]">
                    <div class="text-[#6e7977] font-semibold">Penukaran Reward</div>
                    <div class="font-display font-bold text-sm text-[#005c55] mt-1">100 Poin = Rp 10.000</div>
                    <div class="text-[11px] text-[#6e7977] mt-1">Dapat ditukar voucher belanja atau minyak goreng 1L.</div>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs">
            <h2 class="font-display font-bold text-base text-[#131b2e] mb-3">Top 3 Pelanggan Paling Loyal</h2>
            <div class="space-y-2.5 text-xs">
                @foreach ($topCustomers as $idx => $tc)
                    <div class="p-3 rounded-xl bg-[#f7f8ff] flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="font-display font-bold text-[#893a00]">#{{ $idx + 1 }}</span>
                            <div>
                                <div class="font-bold text-[#131b2e]">{{ $tc->nama }}</div>
                                <div class="text-[11px] text-[#6e7977]">{{ ucfirst($tc->tipe) }}</div>
                            </div>
                        </div>
                        <span class="font-bold text-[#005c55]">{{ number_format($tc->poin, 0, ',', '.') }} Poin</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Modal Tambah Pelanggan --}}
    <div x-show="modalAdd" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" action="{{ route('customers.store') }}" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-3 shadow-xl text-xs">
            @csrf
            <h3 class="font-display font-bold text-base text-[#131b2e]">Tambah Pelanggan / Member Baru</h3>
            <input type="text" name="nama" required placeholder="Nama Lengkap / Nama Warung *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="telepon" placeholder="No. WhatsApp" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="alamat" placeholder="Alamat" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <div class="grid grid-cols-2 gap-2">
                <select name="tipe" class="px-3 py-2 rounded-lg border border-slate-200">
                    <option value="eceran">Warga Eceran</option>
                    <option value="warung">Mitra Warung</option>
                    <option value="grosir">Grosir / Katering</option>
                </select>
                <input type="number" name="batas_kasbon" value="1000000" min="0" placeholder="Limit Kasbon (Rp)" class="px-3 py-2 rounded-lg border border-slate-200">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalAdd = false" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan</button>
            </div>
        </form>
    </div>

    {{-- Modal Tukar Poin --}}
    <div x-show="redeemTarget" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" :action="redeemTarget?.url" class="bg-white rounded-2xl max-w-sm w-full p-6 space-y-4 shadow-xl text-xs">
            @csrf
            <h3 class="font-display font-bold text-base text-[#131b2e]">Tukar Poin Loyalitas</h3>
            <div class="text-[#3e4947]">Pelanggan: <strong x-text="redeemTarget?.nama"></strong> (<span x-text="redeemTarget?.poin"></span> poin tersedia)</div>
            <div>
                <label class="font-semibold">Jumlah Poin Ditukar (kelipatan 100)</label>
                <input type="number" name="poin" value="100" min="100" step="100" :max="redeemTarget?.poin" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200 font-bold">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="redeemTarget = null" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Tukar Voucher</button>
            </div>
        </form>
    </div>

    {{-- Modal Edit Pelanggan --}}
    <div x-show="editCustomer" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" :action="editCustomer?.url" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-3 shadow-xl text-xs">
            @csrf @method('PUT')
            <h3 class="font-display font-bold text-base text-[#131b2e]">Edit Data Pelanggan</h3>
            <input type="text" name="nama" :value="editCustomer?.nama" required placeholder="Nama Pelanggan *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="telepon" :value="editCustomer?.telepon" placeholder="No. WhatsApp" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="text" name="alamat" :value="editCustomer?.alamat" placeholder="Alamat" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <div class="grid grid-cols-2 gap-2">
                <select name="tipe" class="px-3 py-2 rounded-lg border border-slate-200">
                    <option value="eceran" :selected="editCustomer?.tipe === 'eceran'">Warga Eceran</option>
                    <option value="warung" :selected="editCustomer?.tipe === 'warung'">Mitra Warung</option>
                    <option value="grosir" :selected="editCustomer?.tipe === 'grosir'">Grosir / Katering</option>
                </select>
                <input type="number" name="batas_kasbon" :value="editCustomer?.batas_kasbon" min="0" placeholder="Limit Kasbon (Rp)" class="px-3 py-2 rounded-lg border border-slate-200">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="editCustomer = null" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
