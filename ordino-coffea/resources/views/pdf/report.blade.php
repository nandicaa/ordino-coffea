<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#241E1A}h1{font-size:18px;margin:0}h2{font-size:13px;margin:18px 0 6px}table{width:100%;border-collapse:collapse}td,th{padding:5px 4px;border-bottom:1px solid #ddd;text-align:left}.r{text-align:right}</style></head><body>
<h1>Laporan penjualan Ordino Coffee</h1>
<p>{{ $from->format('d/m/Y') }} sampai {{ $to->copy()->subDay()->format('d/m/Y') }} · {{ $cashierName ? 'Kasir ' . $cashierName : 'Semua kasir' }}</p>
<table><tr><td>Omzet</td><td class="r"><b>{{ rp($s['sales']) }}</b></td></tr><tr><td>Pesanan lunas</td><td class="r">{{ $s['count'] }}</td></tr><tr><td>Rata-rata per pesanan</td><td class="r">{{ rp($s['avg']) }}</td></tr><tr><td>Reservasi / tidak datang</td><td class="r">{{ $s['reservations'] }} / {{ $s['noshow'] }}</td></tr></table>
<h2>Cara bayar</h2><table>@foreach ($s['pay'] as $k => $v)<tr><td>{{ $k }}</td><td class="r">{{ rp($v) }}</td></tr>@endforeach</table>
<h2>Menu terlaris</h2><table>@foreach ($s['top'] as $k => $v)<tr><td>{{ $k }}</td><td class="r">{{ $v }} item</td></tr>@endforeach</table>
<h2>Jam ramai</h2><table>@foreach ($s['hours'] as $k => $v)<tr><td>{{ $k }}</td><td class="r">{{ $v }} pesanan</td></tr>@endforeach</table>
<h2>Rincian pesanan</h2><table><tr><th>Nomor</th><th>Waktu</th><th>Pelanggan</th><th>Bayar</th><th class="r">Total</th></tr>@foreach ($s['orders'] as $o)<tr><td>#{{ $o->order_code }}</td><td>{{ $o->paid_at->format('d/m H:i') }}</td><td>{{ $o->customer_name }}</td><td>{{ $o->payment_channel }}</td><td class="r">{{ number_format($o->total_price, 0, ',', '.') }}</td></tr>@endforeach</table>
</body></html>
