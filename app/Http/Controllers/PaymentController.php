<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentNotification;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Mengelola pembayaran online Midtrans Snap serta verifikasi webhook notifikasi transaksi. */
class PaymentController extends Controller
{
    /** Membuka halaman pembayaran Midtrans Snap dan membuat snap_token untuk pesanan pelanggan. */
    public function pay(Request $r, Order $order, MidtransService $mt, OrderService $svc)
    {
        abort_unless($order->customer_id === $r->user()->id, 404);
        $svc->autoCancel();
        $order->refresh();
        if ($order->payment_status !== 'menunggu' || $order->payment_method !== 'online') return redirect()->route('pesanan.index');
        if (! $mt->enabled()) return redirect()->route('pesanan.index')->with('flash', 'Pembayaran online belum diaktifkan. Isi MIDTRANS_SERVER_KEY di file .env.');
        try {
            if (! $order->snap_token) $order->update(['snap_token' => $mt->snapToken($order->load('items', 'user'))]);
        } catch (\Throwable $e) {
            Log::error('Midtrans snap gagal', ['order' => $order->order_code, 'error' => $e->getMessage()]);
            return redirect()->route('pesanan.index')->with('flash', 'Halaman pembayaran gagal dibuka. Coba tekan Bayar lagi sebentar lagi.');
        }
        return view('orders.pay', ['order' => $order, 'clientKey' => config('services.midtrans.client_key'), 'production' => config('services.midtrans.production')]);
    }

    /** Webhook Midtrans: verifikasi signature SHA-512, proses tiap status sekali saja. */
    public function notification(Request $r, MidtransService $mt, OrderService $svc)
    {
        $n = $r->all();
        if (! $mt->validSignature($n)) return response()->json(['message' => 'invalid signature'], 403);
        $order = Order::where('order_code', $n['order_id'] ?? '')->first();
        if (! $order) return response()->json(['message' => 'order not found'], 404);
        if ((int) round((float) ($n['gross_amount'] ?? 0)) !== $order->total_price) return response()->json(['message' => 'amount mismatch'], 422);

        try {
            PaymentNotification::create(['order_id' => $order->id, 'transaction_id' => (string) ($n['transaction_id'] ?? ''), 'transaction_status' => (string) ($n['transaction_status'] ?? ''), 'payload' => $n]);
        } catch (QueryException $e) {
            return response()->json(['message' => 'duplicate ignored']); // notifikasi ganda
        }

        $status = $n['transaction_status'] ?? '';
        $fraud = $n['fraud_status'] ?? 'accept';
        if (in_array($status, ['settlement', 'capture'], true) && $fraud === 'accept') {
            $svc->markPaid($order, (string) ($n['payment_type'] ?? 'online'));
        } elseif ($status === 'expire') {
            $svc->fail($order, 'kedaluwarsa');
        } elseif (in_array($status, ['deny', 'cancel', 'failure'], true)) {
            $svc->fail($order, 'gagal');
        }
        return response()->json(['message' => 'ok']);
    }
}
