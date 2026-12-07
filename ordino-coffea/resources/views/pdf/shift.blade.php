<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#241E1A}h1{font-size:18px}table{width:100%;border-collapse:collapse}td{padding:6px 0;border-bottom:1px solid #ddd}.r{text-align:right}</style></head><body>
<h1>Laporan shift Ordino Coffee</h1>
<p>Kasir: {{ $shift->cashier->name }}<br>Buka: {{ $shift->opened_at->format('d/m/Y H:i') }}<br>Tutup: {{ $shift->closed_at?->format('d/m/Y H:i') ?? 'belum ditutup' }}</p>
<table><tr><td>Pesanan lunas</td><td class="r">{{ $sum['count'] }}</td></tr><tr><td>Online (Midtrans)</td><td class="r">{{ rp($sum['online']) }}</td></tr><tr><td>QRIS kedai</td><td class="r">{{ rp($sum['qris']) }}</td></tr><tr><td>Tunai</td><td class="r">{{ rp($sum['cash']) }}</td></tr><tr><td>Modal awal</td><td class="r">{{ rp($shift->opening_cash) }}</td></tr><tr><td><b>Seharusnya di laci</b></td><td class="r"><b>{{ rp($sum['expected']) }}</b></td></tr>
@if($shift->counted_cash !== null)<tr><td>Dihitung</td><td class="r">{{ rp($shift->counted_cash) }}</td></tr><tr><td>Selisih</td><td class="r">{{ rp($shift->counted_cash - $sum['expected']) }}</td></tr>@endif</table>
@if($shift->note)<p>Catatan: {{ $shift->note }}</p>@endif
</body></html>
