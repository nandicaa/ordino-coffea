<?php

namespace App\Http\Controllers\Barista;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;

class BoardController extends Controller
{
    public function index()
    {
        return view('barista.board', $this->data());
    }

    public function partial(OrderService $service)
    {
        $service->autoCancel();
        return view('barista.partials.board', $this->data());
    }

    private function data(): array
    {
        $live = Order::with('items')
            ->where('payment_status', 'lunas')
            ->whereIn('order_status', ['baru', 'diterima', 'diracik'])
            ->orderBy('paid_at')
            ->get();

        $cols = [
            ['key' => 'accept', 'title' => 'Pesanan masuk', 'hint' => 'Terima pesanan yang siap mulai dikerjakan.', 'btn' => 'Terima pesanan', 'orders' => $live->where('order_status', 'baru')],
            ['key' => 'start', 'title' => 'Diterima', 'hint' => 'Mulai meracik setelah pesanan diterima.', 'btn' => 'Mulai diproses', 'orders' => $live->where('order_status', 'diterima')],
            ['key' => 'finish', 'title' => 'Sedang diracik', 'hint' => 'Tandai selesai setelah semua item siap untuk diperiksa kasir.', 'btn' => 'Selesai diracik', 'orders' => $live->where('order_status', 'diracik')],
        ];

        return ['cols' => $cols];
    }

    public function accept(Order $order, OrderService $service)
    {
        $service->advance($order, 'baru', 'diterima');
        return back()->with('flash', "Pesanan #{$order->order_code} diterima.");
    }

    public function start(Order $order, OrderService $service)
    {
        $service->advance($order, 'diterima', 'diracik');
        return back()->with('flash', "Pesanan #{$order->order_code} mulai diracik.");
    }

    public function finish(Order $order, OrderService $service)
    {
        $service->advance($order, 'diracik', 'barista_selesai');
        return back()->with('flash', "Pesanan #{$order->order_code} selesai diracik dan menunggu konfirmasi kasir.");
    }
}