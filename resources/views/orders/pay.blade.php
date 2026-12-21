@extends('layouts.app', ['title' => 'Pembayaran'])
@section('content')
<div style="max-width:520px;margin:40px auto 0" class="panel light">
  <h1>Pembayaran</h1>
  <div class="between" style="margin:16px 0"><span>Pesanan <b class="mono ocode">#{{ $order->order_code }}</b></span><b class="mono" style="font-size:22px">{{ rp($order->total_price) }}</b></div>
  <p>Selesaikan dalam <b class="mono" data-deadline="{{ $order->payment_expires_at->toIso8601String() }}">15:00</b>, atau pesanan batal otomatis.</p>
  <button class="btn wide" id="snap-pay" style="margin-top:16px">Bayar {{ rp($order->total_price) }}</button>
  <p class="mute small" style="margin-top:10px">Jendela Midtrans menawarkan QRIS, virtual account, e-wallet, dan kartu. <a href="{{ route('pesanan.index') }}">Kembali ke pesanan</a></p>
</div>
@endsection
@push('scripts')
<script src="https://app{{ $production ? '' : '.sandbox' }}.midtrans.com/snap/snap.js" data-client-key="{{ $clientKey }}"></script>
<script>
(function () {
  var go = function () { window.snap.pay(@json($order->snap_token), {
    onSuccess: function () { location.href = @json(route('pesanan.index')); },
    onPending: function () { location.href = @json(route('pesanan.index')); },
    onError: function () { location.href = @json(route('pesanan.index')); },
    onClose: function () { /* pelanggan menutup jendela: pesanan tetap menunggu sampai batas waktu */ }
  }); };
  document.getElementById('snap-pay').addEventListener('click', go);
  window.addEventListener('load', function () { if (window.snap) go(); });
})();
</script>
@endpush
