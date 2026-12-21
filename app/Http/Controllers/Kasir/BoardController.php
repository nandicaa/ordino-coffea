<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class BoardController extends Controller
{
    public function index(Request $r)
    {
        if ($r->user()->isCashier() && ! $r->user()->openShift()) return view('kasir.open-shift');
        return view('kasir.board', $this->data());
    }

    /** Dipanggil polling tiap 4 detik, mengembalikan isi papan saja. */
    public function partial(OrderService $svc)
    {
        $svc->autoCancel();
        return view('kasir.partials.board', $this->data());
    }

    private function data(): array
    {
        $live = Order::with('items', 'barista')->whereNotIn('order_status', ['selesai', 'dibatalkan'])->orderBy('created_at')->get();
        $cols = [
            ['key' => 'pay', 'title' => 'Bayar di kasir', 'hint' => 'Belum dibayar. Terima tunai atau QRIS kedai dulu, baru pesanan masuk ke barista.', 'btn' => 'Terima pembayaran', 'orders' => $live->where('payment_status', 'menunggu')->where('payment_method', 'cashier')],
            ['key' => 'prep', 'title' => 'Sedang diproses', 'hint' => 'Sudah dibayar dan dikerjakan barista. Statusnya diperbarui otomatis dari panel barista.', 'btn' => null, 'orders' => $live->where('payment_status', 'lunas')->whereIn('order_status', ['baru', 'diterima', 'diracik'])->sortBy('paid_at')],
            ['key' => 'notify', 'title' => 'Selesai dari barista', 'hint' => 'Barista sudah selesai. Cek pesanan, lalu tekan Kabari pelanggan: status di HP pelanggan berubah jadi Siap.', 'btn' => 'Kabari pelanggan', 'orders' => $live->where('payment_status', 'lunas')->where('order_status', 'jadi')->sortBy('barista_done_at')],
            ['key' => 'done', 'title' => 'Siap diambil / diantar', 'hint' => 'Pelanggan sudah melihat status Siap. Antar ke meja atau serahkan di kasir, lalu tekan tombolnya.', 'btn' => 'Sudah diambil', 'orders' => $live->where('payment_status', 'lunas')->where('order_status', 'siap')],
        ];
        $oldest = $cols[2]['orders']->first();
        $done = Order::where('order_status', 'selesai')->where('status_changed_at', '>=', today())->count();
        return compact('cols', 'oldest', 'done');
    }

    public function pay(Request $r, Order $order, OrderService $svc)
    {
        $ch = $r->input('channel') === 'QRIS kedai' ? 'QRIS kedai' : 'Tunai';
        $svc->autoCancel();
        if ($order->payment_method !== 'cashier') return back()->with('flash', 'Pesanan ini dibayar online.');
        if (! $svc->markPaid($order, $ch, $r->user())) return back()->with('flash', "Pesanan #{$order->order_code} sudah tidak menunggu pembayaran.");
        return back()->with('flash', "Pembayaran #{$order->order_code} diterima, {$ch}.");
    }

    public function notify(Order $order, OrderService $svc)
    {
        if (! $svc->notifyCustomer($order)) return back()->with('flash', "Pesanan #{$order->order_code} belum selesai dibuat barista.");
        return back()->with('flash', "Pelanggan #{$order->order_code} sudah dikabari: pesanan siap.");
    }

    public function done(Order $order, OrderService $svc)
    {
        $res = $svc->complete($order);
        if (! $res['done']) return back();
        $msg = "#{$order->order_code} selesai.";
        if ($res['stamp']) $msg .= ' Pelanggan dapat 1 stempel.';
        if ($res['voucher']) $msg .= " Kartu stempelnya penuh: voucher {$res['voucher']->code} otomatis dibuat.";
        return back()->with('flash', $msg);
    }
}
