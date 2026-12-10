@extends('layouts.app')

@section('title', 'Pengaturan Toko & Hak Akses')

@section('content')
<div class="space-y-5" x-data="{ modalUser: false }">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-semibold text-[#6e7977] uppercase">Manajemen › Pengaturan Toko & Hak Akses</div>
            <h1 class="font-display font-bold text-2xl text-[#131b2e] mt-1">Pengaturan Toko & Hak Akses</h1>
            <p class="text-sm text-[#6e7977] mt-0.5">Kelola profil usaha warung sembako, akun karyawan (Admin & Kasir), format struk thermal, & backup database.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('settings.backup') }}" class="px-3.5 py-2 rounded-lg bg-[#eaedff] hover:bg-[#dce1ff] text-[#131b2e] text-xs font-semibold">
                ⬇ Backup Database SQLite
            </a>
            <button type="button" @click="modalUser = true" class="px-4 py-2 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-xs font-semibold">
                + Tambah Pengguna Baru
            </button>
        </div>
    </div>

    {{-- Daftar Akun Pengguna --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="font-display font-bold text-base text-[#131b2e]">Daftar Akun Pengguna Toko ({{ $users->count() }})</h2>
                <p class="text-xs text-[#6e7977]">Pembagian peran Admin (akses penuh) dan Kasir (khusus POS, Kasbon, Pelanggan, Pesan Antar).</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#f7f8ff] text-[10px] font-semibold uppercase text-[#6e7977] border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">Pengguna & Username</th>
                        <th class="px-4 py-3">Peran (Role)</th>
                        <th class="px-4 py-3">Shift & PIN Kasir</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-[#131b2e]">{{ $u->name }}</div>
                                <div class="text-[11px] text-[#6e7977]">@{{ $u->username }} • {{ $u->telepon ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold {{ $u->isAdmin() ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-700' }}">
                                    {{ $u->roleLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-[#131b2e]">{{ $u->shift ?? '-' }}</div>
                                <div class="text-[11px] font-mono text-[#6e7977]">PIN: {{ $u->pin ? '••••' : '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $u->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                    {{ $u->is_active ? '● Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('settings.users.toggle', $u) }}">
                                        @csrf @method('PATCH')
                                        <button class="px-3 py-1 rounded-lg bg-[#f2f3ff] hover:bg-[#eaedff] text-[11px] font-semibold text-[#131b2e]">
                                            {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-[#6e7977]">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Profil Toko & Kustomisasi Struk Thermal --}}
    <form method="POST" action="{{ route('settings.store') }}" class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        @csrf
        <div class="xl:col-span-7 bg-white rounded-2xl p-5 border border-slate-100 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="font-display font-bold text-base text-[#131b2e]">Profil Toko & Kustomisasi Struk Thermal</h2>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#005c55] hover:bg-[#004943] text-white text-xs font-semibold">Simpan Perubahan</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div>
                    <label class="font-semibold text-[#3e4947]">Nama Toko di Struk</label>
                    <input type="text" name="nama_toko" value="{{ $settings['nama_toko'] ?? 'Toko Berkah Jaya Sembako' }}" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Sub-Nama Sidebar</label>
                    <input type="text" name="sub_nama" value="{{ $settings['sub_nama'] ?? 'Berkah Jaya Sembako' }}" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Nomor WhatsApp / Telp Kasir</label>
                    <input type="text" name="telepon" value="{{ $settings['telepon'] ?? '' }}" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Plafon Maksimal Kasbon Toko (Rp)</label>
                    <input type="number" name="plafon_kasbon" value="{{ $settings['plafon_kasbon'] ?? 15000000 }}" required class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Lebar Kertas Thermal</label>
                    <select name="lebar_struk" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                        <option value="58mm" @selected(($settings['lebar_struk'] ?? '58mm') === '58mm')>58mm (Kecil)</option>
                        <option value="80mm" @selected(($settings['lebar_struk'] ?? '') === '80mm')>80mm (Standar POS)</option>
                    </select>
                </div>
                <div>
                    <label class="font-semibold text-[#3e4947]">Shift Aktif</label>
                    <input type="text" name="shift_aktif" value="{{ $settings['shift_aktif'] ?? 'Shift Pagi' }}" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div class="sm:col-span-2">
                    <label class="font-semibold text-[#3e4947]">Alamat Lengkap Toko</label>
                    <input type="text" name="alamat" value="{{ $settings['alamat'] ?? '' }}" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">
                </div>
                <div class="sm:col-span-2">
                    <label class="font-semibold text-[#3e4947]">Pesan Kaki Struk (Footer Note)</label>
                    <textarea name="footer_struk" rows="2" class="mt-1 w-full px-3 py-2 rounded-lg border border-slate-200">{{ $settings['footer_struk'] ?? '' }}</textarea>
                </div>
                <div class="sm:col-span-2 pt-2 border-t border-slate-100">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#131b2e] cursor-pointer">
                        <input type="checkbox" name="izinkan_stok_minus" value="1" @checked(($settings['izinkan_stok_minus'] ?? '0') === '1') class="rounded border-slate-300 text-[#005c55]">
                        <span>Izinkan transaksi POS saat stok kurang (stok minus)</span>
                    </label>
                    <p class="text-[11px] text-[#6e7977] mt-0.5">Jika dimatikan, kasir akan diblokir otomatis bila jumlah beli melebihi stok tersedia.</p>
                </div>
            </div>
        </div>

        {{-- Pratinjau Struk Thermal --}}
        <div class="xl:col-span-5 bg-white rounded-2xl p-5 border border-slate-100 shadow-xs flex flex-col justify-between">
            <div>
                <h2 class="font-display font-bold text-base text-[#131b2e] mb-3">Pratinjau Struk Thermal ({{ $settings['lebar_struk'] ?? '58mm' }})</h2>
                <div class="bg-[#faf8ff] border border-dashed border-slate-300 rounded-xl p-4 font-mono text-[11px] space-y-1.5 text-[#131b2e]">
                    <div class="text-center font-bold">{{ strtoupper($settings['nama_toko'] ?? 'TOKO BERKAH JAYA SEMBAKO') }}</div>
                    <div class="text-center text-[10px] text-[#6e7977]">{{ $settings['alamat'] ?? '' }}</div>
                    <div class="text-center text-[10px] text-[#6e7977]">WA: {{ $settings['telepon'] ?? '' }}</div>
                    <div class="border-t border-dashed border-slate-300 my-2"></div>
                    <div class="flex justify-between"><span>Beras Ramos 25kg × 1</span><span>340.000</span></div>
                    <div class="flex justify-between"><span>Minyakita 1L × 2</span><span>32.000</span></div>
                    <div class="border-t border-dashed border-slate-300 my-2"></div>
                    <div class="flex justify-between font-bold"><span>TOTAL BELANJA</span><span>Rp 372.000</span></div>
                    <div class="text-center text-[10px] text-[#6e7977] pt-2">{{ $settings['footer_struk'] ?? '' }}</div>
                </div>
            </div>
            <div class="mt-4 p-3 rounded-xl bg-[#f2f3ff] text-xs flex justify-between">
                <span>Kasbon Berjalan:</span>
                <strong>{{ rupiah($totalKasbonAktif) }} / {{ rupiah((int)($settings['plafon_kasbon'] ?? 15000000)) }}</strong>
            </div>
        </div>
    </form>

    {{-- Modal Tambah Pengguna --}}
    <div x-show="modalUser" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <form method="POST" action="{{ route('settings.users.store') }}" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-3 shadow-xl text-xs">
            @csrf
            <h3 class="font-display font-bold text-base text-[#131b2e]">Tambah Akun Karyawan Baru</h3>
            <input type="text" name="name" required placeholder="Nama Lengkap *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="username" required placeholder="Username *" class="px-3 py-2 rounded-lg border border-slate-200">
                <select name="role" class="px-3 py-2 rounded-lg border border-slate-200">
                    <option value="kasir">Kasir</option>
                    <option value="admin">Owner / Admin</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="shift" placeholder="Shift (mis. Shift Pagi)" class="px-3 py-2 rounded-lg border border-slate-200">
                <input type="text" name="pin" required minlength="4" maxlength="6" placeholder="PIN Kasir 4 Digit *" class="px-3 py-2 rounded-lg border border-slate-200">
            </div>
            <input type="text" name="telepon" placeholder="No. Telepon / WA" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <input type="password" name="password" required minlength="6" placeholder="Password Login *" class="w-full px-3 py-2 rounded-lg border border-slate-200">
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalUser = false" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#005c55] text-white font-semibold">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>
@endsection
