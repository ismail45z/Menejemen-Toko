<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — TokoSembako</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f2f4f8] flex items-center justify-center p-4 lg:p-6">
    <div class="w-full max-w-[1160px] bg-white rounded-[24px] shadow-[0_20px_60px_rgba(19,27,46,0.10)] overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[680px]"
         x-data="loginTerminal({
             defaultTab: '{{ $errors->has('username') ? 'password' : 'pin' }}',
             defaultUserId: {{ $staff->first()?->id ?? 1 }},
             staffNames: {{ Js::from($staff->mapWithKeys(fn($u) => [$u->id => $u->name . ($u->shift ? ' (' . $u->shift . ')' : '')])) }}
         })"
         @keydown.window="handleKey($event)">

        {{-- Left Branding Showcase (Dark Emerald sesuai Figma) --}}
        <section class="lg:col-span-5 bg-gradient-to-b from-[#065750] to-[#043d38] text-white p-8 lg:p-10 flex flex-col justify-between">
            <div class="space-y-6">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center">
                        <svg class="w-6 h-6 text-emerald-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M4 9h16v10a2 2 0 01-2 2H6a2 2 0 01-2-2V9zm5 4h6" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-display font-bold text-xl tracking-tight">TokoSembako</span>
                            <span class="text-[11px] font-semibold bg-white/15 border border-white/20 px-2 py-0.5 rounded-full text-emerald-100">POS Terminal</span>
                        </div>
                        <div class="text-xs text-emerald-100/80">{{ $settings['sub_nama'] ?? 'Berkah Jaya Sembako' }} • Retail & Grosir</div>
                    </div>
                </div>

                <div class="inline-flex items-center gap-2 bg-black/20 border border-white/10 px-3 py-1.5 rounded-full text-xs text-emerald-100">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>{{ $settings['shift_aktif'] ?? 'Shift Pagi' }} Aktif • Server Lokal & Cloud Sinkron</span>
                </div>

                {{-- Live Digital Clock Card --}}
                <div class="bg-white/10 border border-white/15 rounded-2xl p-5 backdrop-blur-sm">
                    <div class="flex items-center justify-between text-xs text-emerald-100/80 mb-2">
                        <span>Waktu Terminal Kasir</span>
                        <span x-text="dateText"></span>
                    </div>
                    <div class="flex items-end justify-between">
                        <div class="flex items-baseline gap-2">
                            <span class="font-mono font-bold text-3xl tracking-wider" x-text="timeText"></span>
                            <span class="text-xs text-emerald-200 font-semibold">WIB</span>
                        </div>
                        <span class="text-xs font-semibold bg-white/15 border border-white/20 px-2.5 py-1 rounded-lg">Register #01</span>
                    </div>
                </div>

                {{-- Feature Highlights --}}
                <div class="space-y-3 pt-2">
                    <div class="text-[11px] font-semibold tracking-wider text-emerald-200/80 uppercase">Keunggulan Operasional Harian</div>
                    <div class="bg-white/8 border border-white/10 rounded-xl p-3.5 flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-400/20 text-emerald-200 flex items-center justify-center shrink-0 text-sm font-bold">⇄</div>
                        <div>
                            <div class="text-sm font-semibold">Multi-Satuan & Konversi Otomatis</div>
                            <div class="text-xs text-emerald-100/75 mt-0.5">Jual eceran per Kg, pcs, dus, hingga karung beras 25kg & 50kg.</div>
                        </div>
                    </div>
                    <div class="bg-white/8 border border-white/10 rounded-xl p-3.5 flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-400/20 text-emerald-200 flex items-center justify-center shrink-0 text-sm font-bold">⚡</div>
                        <div>
                            <div class="text-sm font-semibold">POS Kilat & Struk Thermal 58mm</div>
                            <div class="text-xs text-emerald-100/75 mt-0.5">Support scan barcode cepat, harga grosir otomatis & cetak struk.</div>
                        </div>
                    </div>
                    <div class="bg-white/8 border border-white/10 rounded-xl p-3.5 flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-400/20 text-emerald-200 flex items-center justify-center shrink-0 text-sm font-bold">Rp</div>
                        <div>
                            <div class="text-sm font-semibold">Buku Kasbon Warga & Limit Kredit</div>
                            <div class="text-xs text-emerald-100/75 mt-0.5">Pantau jatuh tempo piutang warung langganan & kirim tagihan WhatsApp instan.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 mt-6 border-t border-white/10 flex items-center justify-between text-xs text-emerald-100/75">
                <span>Enkripsi PIN Kasir Aktif</span>
                <span class="font-mono bg-black/25 px-2.5 py-1 rounded-md text-emerald-200">Store ID: BJS-JKT-09</span>
            </div>
        </section>

        {{-- Right Auth Form --}}
        <section class="lg:col-span-7 p-8 lg:p-10 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h1 class="font-display font-bold text-2xl text-[#131b2e]">Masuk ke Sistem Kasir & Toko</h1>
                        <p class="text-sm text-[#6e7977] mt-1">Pilih profil kasir bertugas lalu masukkan 4 digit PIN, atau masuk sebagai Admin.</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 bg-[rgba(108,248,187,0.35)] text-[#00714d] text-xs font-semibold px-3 py-1 rounded-full shrink-0">
                        <span class="w-2 h-2 rounded-full bg-[#006c49]"></span>
                        Siap Transaksi
                    </span>
                </div>

                {{-- Tab Switcher --}}
                <div class="mt-6 flex justify-center">
                    <div class="inline-flex bg-[#f2f3ff] p-1 rounded-xl border border-slate-200/70">
                        <button type="button" @click="tab = 'pin'"
                                :class="tab === 'pin' ? 'bg-white text-[#005c55] shadow-xs' : 'text-[#6e7977] hover:text-[#131b2e]'"
                                class="px-4 py-2 rounded-lg text-xs font-semibold transition">
                            Kasir / Shift (PIN Cepat)
                        </button>
                        <button type="button" @click="tab = 'password'"
                                :class="tab === 'password' ? 'bg-white text-[#005c55] shadow-xs' : 'text-[#6e7977] hover:text-[#131b2e]'"
                                class="px-4 py-2 rounded-lg text-xs font-semibold transition">
                            Pemilik / Admin (Password)
                        </button>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="mt-4 bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2.5 rounded-xl">
                        {{ $errors->first() }}
                    </div>
                @endif

                {{-- TAB 1: Kasir Quick PIN --}}
                <form method="POST" action="{{ route('login.store') }}" x-show="tab === 'pin'" x-ref="pinForm" class="mt-6">
                    @csrf
                    <input type="hidden" name="mode" value="pin">
                    <input type="hidden" name="user_id" :value="selectedUserId">
                    <input type="hidden" name="pin" :value="pin">

                    <div class="flex items-center justify-between mb-2.5">
                        <span class="text-[11px] font-semibold text-[#6e7977] uppercase tracking-wider">Pilih Kasir Bertugas Hari Ini:</span>
                        <span class="text-xs font-semibold text-[#005c55]">Demo PIN: 1111 / 1234</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 mb-6">
                        @foreach ($staff->take(3) as $idx => $person)
                            @php
                                $colors = ['bg-[#0f766e]', 'bg-[#d97706]', 'bg-[#131b2e]'];
                                $initials = collect(explode(' ', preg_replace('/[^A-Za-z ]/', '', $person->name)))->filter()->take(2)->map(fn($w) => strtoupper($w[0]))->implode('');
                            @endphp
                            <button type="button" @click="selectedUserId = {{ $person->id }}; pin = ''"
                                    :class="selectedUserId === {{ $person->id }} ? 'border-[#0f766e] bg-[#e6f4f1]/50 ring-1 ring-[#0f766e]' : 'border-slate-200 bg-white hover:border-slate-300'"
                                    class="flex items-center gap-2.5 p-3 rounded-xl border text-left transition">
                                <div class="w-9 h-9 rounded-full {{ $colors[$idx % 3] }} text-white text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-[#131b2e] truncate">{{ $person->name }}</div>
                                    <div class="text-[11px] text-[#6e7977] truncate">{{ $person->shift ?? $person->roleLabel() }}</div>
                                </div>
                            </button>
                        @endforeach
                    </div>

                    <div class="max-w-[360px] mx-auto bg-[#faf8ff] border border-slate-200/80 rounded-2xl p-6 text-center">
                        <div class="text-xs text-[#6e7977]">Masukkan 4-Digit Security PIN untuk:</div>
                        <div class="text-sm font-bold text-[#005c55] mt-0.5" x-text="staffNames[selectedUserId]"></div>

                        {{-- 4 PIN Dots --}}
                        <div class="flex items-center justify-center gap-3 my-4">
                            <template x-for="i in 4" :key="i">
                                <span class="w-3.5 h-3.5 rounded-full border-2 transition"
                                      :class="pin.length >= i ? 'bg-[#005c55] border-[#005c55]' : 'border-slate-300 bg-white'"></span>
                            </template>
                        </div>

                        <div class="text-[11px] text-[#6e7977] mb-3">Tekan tombol angka pada layar atau gunakan keyboard NumPad</div>

                        {{-- NumPad --}}
                        <div class="grid grid-cols-3 gap-2 mb-4">
                            <template x-for="n in ['1','2','3','4','5','6','7','8','9']" :key="n">
                                <button type="button" @click="pushDigit(n)"
                                        class="h-11 rounded-xl bg-white border border-slate-200 hover:border-[#0f766e] hover:bg-[#e6f4f1]/40 font-display font-bold text-base text-[#131b2e] transition active:scale-95"
                                        x-text="n"></button>
                            </template>
                            <button type="button" @click="pin = ''"
                                    class="h-11 rounded-xl bg-red-50 border border-red-100 hover:bg-red-100 text-xs font-semibold text-red-700 transition">Hapus</button>
                            <button type="button" @click="pushDigit('0')"
                                    class="h-11 rounded-xl bg-white border border-slate-200 hover:border-[#0f766e] font-display font-bold text-base text-[#131b2e] transition">0</button>
                            <button type="button" @click="pin = pin.slice(0, -1)"
                                    class="h-11 rounded-xl bg-slate-100 border border-slate-200 hover:bg-slate-200 text-sm font-bold text-[#3e4947] transition">⌫</button>
                        </div>

                        <button type="submit" :disabled="pin.length < 4"
                                class="w-full py-3 rounded-xl bg-[#005c55] hover:bg-[#004943] disabled:opacity-50 text-white text-sm font-semibold transition shadow-sm">
                            → Buka Shift & Masuk Kasir [Enter]
                        </button>
                    </div>
                </form>

                {{-- TAB 2: Owner / Admin Password --}}
                <form method="POST" action="{{ route('login.store') }}" x-show="tab === 'password'" x-cloak class="mt-6 max-w-[400px] mx-auto space-y-4">
                    @csrf
                    <input type="hidden" name="mode" value="password">

                    <div>
                        <label class="block text-xs font-semibold text-[#3e4947] mb-1.5">Username</label>
                        <input type="text" name="username" value="{{ old('username', 'admin') }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0f766e] focus:ring-2 focus:ring-[#0f766e]/20">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#3e4947] mb-1.5">Kata Sandi</label>
                        <input type="password" name="password" value="password" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0f766e] focus:ring-2 focus:ring-[#0f766e]/20">
                    </div>

                    <label class="flex items-center gap-2 text-xs text-[#6e7977]">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#005c55]">
                        <span>Ingat sesi login pada perangkat ini</span>
                    </label>

                    <button type="submit" class="w-full py-3 rounded-xl bg-[#005c55] hover:bg-[#004943] text-white text-sm font-semibold transition shadow-sm">
                        Masuk ke Dashboard Admin
                    </button>

                    <div class="bg-[#f2f3ff] rounded-xl p-3 text-xs text-[#3e4947] space-y-1">
                        <div class="font-semibold text-[#131b2e]">Akun Demo Siap Pakai:</div>
                        <div>• Admin/Owner: <code class="font-mono font-semibold">admin</code> / <code class="font-mono font-semibold">password</code> (PIN: <code class="font-mono">1234</code>)</div>
                        <div>• Kasir Shift Pagi: <code class="font-mono font-semibold">kasir</code> / <code class="font-mono font-semibold">password</code> (PIN: <code class="font-mono">1111</code>)</div>
                    </div>
                </form>
            </div>

            <div class="pt-6 mt-6 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#6e7977]">
                <span>Versi App: <strong class="text-[#131b2e]">v4.2.0 (Laravel 13)</strong> • <span class="text-[#006c49] font-medium">● Online Sinkron</span></span>
                <span>Bantuan WA Toko: {{ $settings['telepon'] ?? '0812-9844-3310' }}</span>
            </div>
        </section>
    </div>

    <script>
        function loginTerminal(config) {
            return {
                tab: config.defaultTab,
                selectedUserId: config.defaultUserId,
                staffNames: config.staffNames,
                pin: '',
                timeText: '',
                dateText: '',
                init() {
                    this.tick();
                    setInterval(() => this.tick(), 1000);
                },
                tick() {
                    const now = new Date();
                    this.timeText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).replace(/\./g, ':');
                    this.dateText = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });
                },
                pushDigit(d) {
                    if (this.pin.length < 4) {
                        this.pin += d;
                    }
                },
                handleKey(e) {
                    if (this.tab !== 'pin') return;
                    if (e.key >= '0' && e.key <= '9') {
                        this.pushDigit(e.key);
                    } else if (e.key === 'Backspace') {
                        this.pin = this.pin.slice(0, -1);
                    } else if (e.key === 'Enter' && this.pin.length >= 4) {
                        this.$refs.pinForm.submit();
                    }
                }
            };
        }
    </script>
</body>
</html>
