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
        $live = Order::with('items')->whereNotIn('order_status', ['selesai', 'dibatalkan'])->orderBy('created_at')->get();
        $cols = [
            ['key' => 'pay', 'title' => 'Bayar di kasir', 'hint' => 'Belum dibayar. Terima tunai atau QRIS kedai dulu, baru pesanan masuk antrean racik.', 'btn' => 'Terima pembayaran', 'orders' => $live->where('payment_status', 'menunggu')->where('payment_method', 'cashier')],
            ['key' => 'start', 'title' => 'Baru', 'hint' => 'Sudah dibayar. Mulai racik dari yang paling lama menunggu.', 'btn' => 'Mulai racik', 'orders' => $live->where('payment_status', 'lunas')->where('order_status', 'baru')->sortBy('paid_at')],
            ['key' => 'ready', 'title' => 'Diracik', 'hint' => 'Tandai siap begitu semua item sudah jadi.', 'btn' => 'Tandai siap', 'orders' => $live->where('payment_status', 'lunas')->where('order_status', 'diracik')],
            ['key' => 'done', 'title' => 'Siap', 'hint' => 'Tekan setelah diambil di kasir atau diantar ke meja.', 'btn' => 'Sudah diambil', 'orders' => $live->where('payment_status', 'lunas')->where('order_status', 'siap')],
        ];
        $oldest = $cols[1]['orders']->first();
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

    public function start(Order $order, OrderService $svc) { $svc->advance($order, 'baru', 'diracik'); return back(); }
    public function ready(Order $order, OrderService $svc) { $svc->advance($order, 'diracik', 'siap'); return back()->with('flash', "#{$order->order_code} siap. Pelanggan dikabari."); }
    public function done(Order $order, OrderService $svc) { $svc->advance($order, 'siap', 'selesai'); return back(); }
}
