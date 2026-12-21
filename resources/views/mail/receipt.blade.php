<!DOCTYPE html><html lang="id"><body style="font-family:Arial,sans-serif;color:#241E1A;background:#F2ECE4;padding:24px">
<div style="max-width:480px;margin:0 auto;background:#fff;border-radius:14px;padding:24px">
<h2 style="margin:0 0 6px">Terima kasih, {{ $order->customer_name }}</h2>
<p style="margin:0 0 16px;color:#5E5148">Struk pesanan #{{ $order->order_code }} terlampir sebagai PDF.</p>
<table style="width:100%;border-collapse:collapse;font-size:14px">@foreach ($order->items as $i)<tr><td style="padding:6px 0">{{ $i->quantity }}× {{ $i->product_name }}<br><span style="color:#5E5148;font-size:12px">{{ variant_text($i->options) }}</span></td><td style="text-align:right">{{ rp($i->price * $i->quantity) }}</td></tr>@endforeach
@if($order->discount > 0)<tr><td style="padding-top:10px;border-top:1px solid #ddd">Potongan voucher</td><td style="padding-top:10px;border-top:1px solid #ddd;text-align:right">-{{ rp($order->discount) }}</td></tr>@endif<tr><td style="padding-top:10px;border-top:1px solid #ddd"><b>Total</b></td><td style="padding-top:10px;border-top:1px solid #ddd;text-align:right"><b>{{ rp($order->total_price) }}</b></td></tr></table>
<p style="color:#5E5148;font-size:13px;margin-top:16px">{{ $order->howText() }}. Ordino Coffee tidak melayani pengantaran.</p>
</div></body></html>
