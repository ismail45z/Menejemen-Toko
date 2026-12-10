<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk #{{ $sale->nomor }}</title>
    <style>
        body { font-family: 'Courier New', monospace; font-size: 12px; color: #111; margin: 0; padding: 16px; background: #f3f4f6; }
        .receipt { width: {{ ($settings['lebar_struk'] ?? '58mm') === '80mm' ? '300px' : '230px' }}; margin: 0 auto; background: #fff; padding: 14px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .center { text-align: center; }
        .hr { border-top: 1px dashed #666; margin: 8px 0; }
        .row { display: flex; justify-content: space-between; margin: 3px 0; }
        .bold { font-weight: bold; }
        .actions { text-align: center; margin-top: 16px; }
        .btn { background: #005c55; color: #fff; border: 0; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-family: sans-serif; font-size: 12px; text-decoration: none; }
        @media print { body { background: #fff; padding: 0; } .receipt { box-shadow: none; width: 100%; padding: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="center">
            <div class="bold" style="font-size:14px;">{{ strtoupper($settings['nama_toko'] ?? 'TOKO BERKAH JAYA SEMBAKO') }}</div>
            <div>{{ $settings['alamat'] ?? '' }}</div>
            <div>WA: {{ $settings['telepon'] ?? '' }}</div>
        </div>
        <div class="hr"></div>
        <div class="row"><span>No: {{ $sale->nomor }}</span></div>
        <div class="row"><span>{{ $sale->tanggal->format('d/m/Y H:i') }}</span><span>Kasir: {{ $sale->user?->name ?? '-' }}</span></div>
        @if ($sale->customer)
            <div class="row"><span>Plg: {{ $sale->customer->nama }}</span></div>
        @endif
        <div class="hr"></div>
        @foreach ($sale->items as $item)
            <div style="margin-bottom:4px;">
                <div class="bold">{{ $item->product?->nama }}</div>
                <div class="row">
                    <span>{{ qty($item->qty) }} {{ $item->unit?->nama_satuan ?? $item->product?->satuan }} × {{ rupiah($item->harga, false) }}</span>
                    <span>{{ rupiah($item->subtotal, false) }}</span>
                </div>
            </div>
        @endforeach
        <div class="hr"></div>
        <div class="row"><span>SUBTOTAL</span><span>{{ rupiah($sale->subtotal, false) }}</span></div>
        @if ($sale->diskon > 0)
            <div class="row"><span>DISKON</span><span>-{{ rupiah($sale->diskon, false) }}</span></div>
        @endif
        <div class="row bold" style="font-size:13px;"><span>TOTAL BELANJA</span><span>{{ rupiah($sale->total) }}</span></div>
        <div class="row"><span>BAYAR ({{ strtoupper($sale->metode_bayar) }})</span><span>{{ rupiah($sale->jumlah_dibayar) }}</span></div>
        @if ($sale->status === 'kasbon')
            <div class="row bold"><span>SISA KASBON</span><span>{{ rupiah($sale->sisaTagihan()) }}</span></div>
            <div class="row"><span>Jatuh Tempo</span><span>{{ $sale->jatuh_tempo?->format('d/m/Y') }}</span></div>
        @else
            <div class="row"><span>KEMBALIAN</span><span>{{ rupiah($sale->kembalian) }}</span></div>
        @endif
        <div class="hr"></div>
        <div class="center" style="font-size:11px; margin-top:6px;">
            {{ $settings['footer_struk'] ?? 'Terima Kasih Atas Kunjungan Anda!' }}
        </div>
    </div>

    <div class="actions">
        <button class="btn" onclick="window.print()">Cetak Struk</button>
        <a class="btn" style="background:#3e4947; margin-left:6px;" href="{{ route('pos.index') }}">Kembali ke Kasir</a>
    </div>
</body>
</html>
