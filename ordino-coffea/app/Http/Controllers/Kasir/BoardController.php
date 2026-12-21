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
            ['key' => 'processing', 'title' => 'Dikerjakan barista', 'hint' => 'Pantau pesanan yang sudah diterima dan sedang diracik.', 'orders' => $live->where('payment_status', 'lunas')->filter(fn ($o) => in_array($o->order_status, ['baru', 'diterima', 'diracik'], true))],
            ['key' => 'confirm', 'title' => 'Selesai diracik', 'hint' => 'Periksa pesanan, lalu beri tahu pelanggan bahwa pesanan siap.', 'btn' => 'Tandai siap & kabari pelanggan', 'orders' => $live->where('payment_status', 'lunas')->where('order_status', 'barista_selesai')],
            ['key' => 'done', 'title' => 'Siap diambil / diantar', 'hint' => 'Tandai selesai setelah pesanan diserahkan.', 'btn' => 'Pesanan sudah diserahkan', 'orders' => $live->where('payment_status', 'lunas')->where('order_status', 'siap')],
        ];
        $done = Order::where('order_status', 'selesai')->where('status_changed_at', '>=', today())->count();
        return compact('cols', 'done');
    }

    public function pay(Request $r, Order $order, OrderService $svc)
    {
        $ch = $r->input('channel') === 'QRIS kedai' ? 'QRIS kedai' : 'Tunai';
        $svc->autoCancel();
        if ($order->payment_method !== 'cashier') return back()->with('flash', 'Pesanan ini dibayar online.');
        if (! $svc->markPaid($order, $ch, $r->user())) return back()->with('flash', "Pesanan #{$order->order_code} sudah tidak menunggu pembayaran.");
        return back()->with('flash', "Pembayaran #{$order->order_code} diterima, {$ch}.");
    }

    public function ready(Order $order, OrderService $svc) { $svc->advance($order, 'barista_selesai', 'siap'); return back()->with('flash', "#{$order->order_code} siap. Status pelanggan diperbarui."); }
    public function done(Order $order, OrderService $svc) { $svc->advance($order, 'siap', 'selesai'); return back(); }
}
