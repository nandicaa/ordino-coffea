<?php

namespace App\Services;

use App\Models\Order;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = (string) config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function enabled(): bool { return (bool) config('services.midtrans.server_key'); }

    // @codeCoverageIgnoreStart
    public function snapToken(Order $order): string
    {
        $minutes = max(1, (int) ceil(now()->diffInSeconds($order->payment_expires_at, false) / 60));
        $items = $order->items->map(fn ($i) => ['id' => (string) $i->product_id, 'price' => $i->price, 'quantity' => $i->quantity, 'name' => mb_substr($i->product_name, 0, 50)])->all();
        if ($order->discount > 0) $items[] = ['id' => 'VOUCHER', 'price' => -1 * (int) $order->discount, 'quantity' => 1, 'name' => 'Voucher stempel'];
        return Snap::getSnapToken([
            'transaction_details' => ['order_id' => $order->order_code, 'gross_amount' => $order->total_price],
            'item_details' => $items,
            'customer_details' => ['first_name' => $order->customer_name, 'email' => $order->user?->email, 'phone' => $order->wa],
            'enabled_payments' => ['qris', 'gopay', 'shopeepay', 'bca_va', 'bni_va', 'bri_va', 'permata_va', 'echannel', 'credit_card'],
            'expiry' => ['start_time' => now()->format('Y-m-d H:i:s O'), 'unit' => 'minute', 'duration' => $minutes],
            'callbacks' => ['finish' => route('pesanan.index')],
        ]);
    }
    // @codeCoverageIgnoreEnd

    /** Sinkron status transaksi langsung dari API Midtrans (berguna di localhost tanpa webhook/ngrok). */
    public function syncStatus(Order $order, OrderService $svc): ?string
    {
        if (! $this->enabled() || $order->payment_method !== 'online' || $order->payment_status !== 'menunggu') {
            return null;
        }
        // @codeCoverageIgnoreStart
        try {
            $st = (object) Transaction::status($order->order_code);
            $tx = (string) ($st->transaction_status ?? '');
            $fraud = (string) ($st->fraud_status ?? 'accept');
            if (in_array($tx, ['settlement', 'capture'], true) && $fraud === 'accept') {
                $svc->markPaid($order, (string) ($st->payment_type ?? 'online'));
                return 'lunas';
            }
            if ($tx === 'expire') {
                $svc->fail($order, 'kedaluwarsa');
                return 'kedaluwarsa';
            }
            if (in_array($tx, ['deny', 'cancel', 'failure'], true)) {
                $svc->fail($order, 'gagal');
                return 'gagal';
            }
            return $tx ?: null;
        } catch (\Throwable $e) {
            return null; // 404 wajar jika pelanggan belum memilih metode bayar di popup Snap
        }
        // @codeCoverageIgnoreEnd
    }

    /** signature_key = SHA512(order_id + status_code + gross_amount + server_key) */
    public function validSignature(array $n): bool
    {
        $expected = hash('sha512', ($n['order_id'] ?? '') . ($n['status_code'] ?? '') . ($n['gross_amount'] ?? '') . config('services.midtrans.server_key'));
        return isset($n['signature_key']) && hash_equals($expected, (string) $n['signature_key']);
    }
}
