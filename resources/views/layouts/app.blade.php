@php
    $user = auth()->user();
    $storeName = \App\Models\StoreSetting::getValue('sub_nama', 'Berkah Jaya Sembako');
    $shiftLabel = \App\Models\StoreSetting::getValue('shift_aktif', 'Shift Pagi');
    $isAdmin = $user?->isAdmin();

    $lowStockBadge = $isAdmin ? \App\Models\Product::query()->where('is_active', true)->stokMenipis()->count() : 0;
    $kasbonDueBadge = \App\Models\Sale::query()->where('status', \App\Models\Sale::STATUS_KASBON)->whereDate('jatuh_tempo', '<=', today())->count();
    $pendingOrderBadge = \App\Models\DeliveryOrder::query()->where('status', 'konfirmasi')->count();

    $operasional = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'nav-dashboard.svg', 'adminOnly' => true],
        ['label' => 'Kasir POS', 'route' => 'pos.index', 'match' => 'pos.*', 'icon' => 'nav-kasir.svg', 'badge' => 'F1 Aktif', 'badgeClass' => 'bg-[#893a00] text-white', 'adminOnly' => false],
        ['label' => 'Produk & Stok', 'route' => 'products.index', 'match' => 'products.*|stock-opname.*', 'icon' => 'nav-produk.svg', 'badge' => $lowStockBadge > 0 ? $lowStockBadge . ' Menipis' : null, 'badgeClass' => 'bg-red-100 text-red-700', 'adminOnly' => true],
        ['label' => 'Buku Kasbon', 'route' => 'kasbon.index', 'match' => 'kasbon.*', 'icon' => 'nav-kasbon.svg', 'badge' => $kasbonDueBadge > 0 ? $kasbonDueBadge . ' Tempo' : null, 'badgeClass' => 'bg-amber-100 text-amber-800', 'adminOnly' => false],
        ['label' => 'Pembelian & Supplier', 'route' => 'purchases.index', 'match' => 'purchases.*', 'icon' => 'nav-pembelian.svg', 'adminOnly' => true],
        ['label' => 'Pelanggan & Member', 'route' => 'customers.index', 'match' => 'customers.*', 'icon' => 'nav-pelanggan.svg', 'adminOnly' => false],
        ['label' => 'Pesan Antar (WA)', 'route' => 'orders.index', 'match' => 'orders.*', 'icon' => 'nav-pesan.svg', 'badge' => $pendingOrderBadge > 0 ? $pendingOrderBadge . ' Baru' : null, 'badgeClass' => 'bg-emerald-100 text-emerald-800', 'adminOnly' => false],
    ];

    $manajemen = [
        ['label' => 'Laporan Keuangan', 'route' => 'reports.index', 'match' => 'reports.*', 'icon' => 'nav-laporan.svg', 'adminOnly' => true],
        ['label' => 'Pengaturan Toko', 'route' => 'settings.index', 'match' => 'settings.*', 'icon' => 'nav-pengaturan.svg', 'adminOnly' => true],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — TokoSembako</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#faf8ff] text-[#131b2e] min-h-screen" x-data="{ mobileMenu: false }">
    {{-- Sidebar Fixed Kiri (288px sesuai Figma) --}}
    <aside class="no-print fixed inset-y-0 left-0 z-40 w-[288px] bg-white shadow-[0px_1px_8px_0px_rgba(0,0,0,0.04)] flex flex-col justify-between transition-transform duration-200 lg:translate-x-0"
           :class="mobileMenu ? 'translate-x-0' : '-translate-x-full'">
        <div class="p-5 flex flex-col gap-3 overflow-y-auto">
            {{-- Brand Logo --}}
            <a href="{{ $isAdmin ? route('dashboard') : route('pos.index') }}" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#005c55] text-white flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M4 9h16v10a2 2 0 01-2 2H6a2 2 0 01-2-2V9zm5 4h6" />
                    </svg>
                </div>
                <div class="leading-tight">
                    <div class="font-display font-bold text-[#005c55] text-[16px] tracking-[-0.4px]">TokoSembako</div>
                    <div class="text-[11px] font-medium text-[#3e4947] leading-[14px]">{{ $storeName }}</div>
                </div>
            </a>

            {{-- Status Shift Pill --}}
            <div class="inline-flex items-center gap-1.5 self-start bg-[rgba(108,248,187,0.4)] px-2.5 py-1 rounded-full">
                <span class="w-2 h-2 rounded-full bg-[#006c49]"></span>
                <span class="text-[11px] font-semibold text-[#00714d] tracking-[0.2px]">Toko Buka • {{ $shiftLabel }}</span>
            </div>

            {{-- Section OPERASIONAL --}}
            <div class="pt-3 pb-1 pl-1 text-[11px] font-semibold text-[#6e7977] tracking-[0.55px] uppercase">OPERASIONAL</div>
            <nav class="flex flex-col gap-1">
                @foreach ($operasional as $item)
                    @if ($item['adminOnly'] && ! $isAdmin)
                        @continue
                    @endif
                    @php $active = request()->routeIs(...explode('|', $item['match'])); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center justify-between px-2.5 py-2 rounded-[8px] text-[13px] font-semibold tracking-[0.13px] transition {{ $active ? 'bg-[#0f766e] text-white shadow-[0px_1px_2px_rgba(0,0,0,0.08)]' : 'text-[#3e4947] hover:bg-[#f2f3ff]' }}">
                        <span class="flex items-center gap-2.5">
                            <img src="{{ asset('images/figma/layout/' . $item['icon']) }}" alt="" class="w-4 h-4 shrink-0 {{ $active ? 'brightness-0 invert' : '' }}">
                            <span>{{ $item['label'] }}</span>
                        </span>
                        @if (! empty($item['badge']))
                            <span class="{{ $active ? 'bg-white/20 text-white' : ($item['badgeClass'] ?? 'bg-[#893a00] text-white') }} text-[10px] font-semibold px-1.5 py-0.5 rounded-[4px] leading-none">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            @if ($isAdmin)
                {{-- Section MANAJEMEN --}}
                <div class="pt-4 pb-1 pl-1 text-[11px] font-semibold text-[#6e7977] tracking-[0.55px] uppercase">MANAJEMEN</div>
                <nav class="flex flex-col gap-1">
                    @foreach ($manajemen as $item)
                        @php $active = request()->routeIs(...explode('|', $item['match'])); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center gap-2.5 px-2.5 py-2 rounded-[8px] text-[13px] font-semibold tracking-[0.13px] transition {{ $active ? 'bg-[#0f766e] text-white shadow-[0px_1px_2px_rgba(0,0,0,0.08)]' : 'text-[#3e4947] hover:bg-[#f2f3ff]' }}">
                            <img src="{{ asset('images/figma/layout/' . $item['icon']) }}" alt="" class="w-4 h-4 shrink-0 {{ $active ? 'brightness-0 invert' : '' }}">
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>

        {{-- Profile Footer --}}
        <div class="bg-[rgba(242,243,255,0.6)] p-4 border-t border-slate-100">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/figma/layout/avatar.jpg') }}" alt="{{ $user->name }}" class="w-8 h-8 rounded-[10px] object-cover shrink-0">
                <div class="min-w-0 flex-1">
                    <div class="text-[13px] font-semibold text-[#131b2e] truncate">{{ $user->name }}</div>
                    <div class="text-[11px] text-[#3e4947] truncate">{{ $user->roleLabel() }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" title="Keluar">
                    @csrf
                    <button type="submit" class="p-1.5 rounded-lg text-[#6e7977] hover:text-red-600 hover:bg-red-50 transition" title="Keluar dari sistem">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Mobile Backdrop --}}
    <div x-show="mobileMenu" x-cloak @click="mobileMenu = false" class="no-print fixed inset-0 z-30 bg-slate-900/40 lg:hidden"></div>

    {{-- Main Content Shell --}}
    <div class="lg:pl-[288px] min-h-screen flex flex-col">
        {{-- Sticky Top Header (64px sesuai Figma) --}}
        <header class="no-print sticky top-0 z-20 h-16 backdrop-blur-[24px] bg-[rgba(250,248,255,0.85)] shadow-[0px_1px_8px_0px_rgba(0,0,0,0.04)] px-4 lg:px-8 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 flex-1 max-w-md">
                <button @click="mobileMenu = !mobileMenu" class="lg:hidden p-2 rounded-lg bg-white text-[#3e4947] shadow-xs">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <form action="{{ $isAdmin ? route('products.index') : route('pos.index') }}" method="GET" class="bg-white shadow-[0px_1px_2px_rgba(0,0,0,0.03)] flex items-center gap-2 px-3 py-1.5 rounded-[8px] w-full max-w-[340px] border border-slate-100">
                    <img src="{{ asset('images/figma/layout/icon-search.svg') }}" alt="" class="w-4 h-3.5 shrink-0 opacity-70">
                    <input id="global-search-input" type="text" name="q" value="{{ request('q') }}" placeholder="Cari barang, barcode, kasbon..."
                           class="w-full text-[12px] text-[#131b2e] placeholder-[#6e7977] focus:outline-none bg-transparent">
                    <span class="bg-[#eaedff] text-[#3e4947] font-mono font-bold text-[10px] px-1.5 py-0.5 rounded-[3px] shrink-0">Ctrl+K</span>
                </form>
            </div>

            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-1.5 bg-white px-2.5 py-1 rounded-full shadow-[0px_1px_2px_rgba(0,0,0,0.03)] border border-slate-100">
                    <span class="w-2 h-2 rounded-full bg-[#006c49]"></span>
                    <span class="text-[11px] font-medium text-[#3e4947]">Online Sinkron</span>
                </div>
                <a id="shortcut-pos-link" href="{{ route('pos.index') }}"
                   class="inline-flex items-center gap-1.5 bg-[#005c55] hover:bg-[#004943] text-white text-[13px] font-semibold px-3 py-1.5 rounded-[6px] transition shadow-xs">
                    <img src="{{ asset('images/figma/layout/icon-kasir.svg') }}" alt="" class="w-3.5 h-3.5">
                    <span>Buka Kasir [F1]</span>
                </a>
                <img src="{{ asset('images/figma/layout/avatar.jpg') }}" alt="{{ $user->name }}" class="w-8 h-8 rounded-[10px] object-cover shadow-xs hidden sm:block">
            </div>
        </header>

        {{-- Flash Messages (Dismissable) --}}
        @if (session('success') || session('error') || $errors->any())
            <div class="no-print px-4 lg:px-8 pt-4" x-data="{ show: true }" x-show="show">
                @if (session('success'))
                    <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-xl text-xs font-medium flex items-center justify-between gap-3 shadow-xs">
                        <span class="flex items-center gap-2"><span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold">✓</span> {{ session('success') }}</span>
                        <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-950 font-bold text-sm">×</button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="bg-red-50 border border-red-200 text-red-900 px-4 py-3 rounded-xl text-xs font-medium flex items-center justify-between gap-3 shadow-xs">
                        <span class="flex items-center gap-2"><span class="w-5 h-5 rounded-full bg-red-600 text-white flex items-center justify-center text-[10px] font-bold">!</span> {{ session('error') }}</span>
                        <button type="button" @click="show = false" class="text-red-700 hover:text-red-950 font-bold text-sm">×</button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-900 px-4 py-3 rounded-xl text-xs flex items-start justify-between gap-3 shadow-xs">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                        <button type="button" @click="show = false" class="text-red-700 hover:text-red-950 font-bold text-sm">×</button>
                    </div>
                @endif
            </div>
        @endif

        {{-- Page Body --}}
        <main class="flex-1 p-4 lg:p-8">
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
