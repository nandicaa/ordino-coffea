<?php

namespace App\Http\Controllers\Barista;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

/** Panel barista: hanya pesanan yang sudah lunas. Barista menerima, memproses, lalu menandai selesai; kasir yang mengabari pelanggan. */
class BoardController extends Controller
{
    public function index(OrderService $svc)
    {
        return view('barista.board', $this->data($svc));
    }

    /** Dipanggil polling tiap 4 detik, mengembalikan isi papan saja. */
    public function partial(OrderService $svc)
    {
        $svc->autoCancel();
        return view('barista.partials.board', $this->data($svc));
    }

    private function data(OrderService $svc): array
    {
        $live = Order::with('items.product', 'barista')->where('payment_status', 'lunas')
            ->whereIn('order_status', ['baru', 'diterima', 'diracik'])->orderBy('paid_at')->get();
        $cols = [
            ['key' => 'accept', 'title' => 'Pesanan masuk', 'hint' => 'Sudah dibayar. Terima pesanan dan tentukan estimasi waktunya.', 'btn' => 'Terima pesanan', 'orders' => $live->where('order_status', 'baru')->sortBy(fn (Order $o) => $o->arrival_at && $o->arrival_at->gt($o->paid_at) ? $o->arrival_at->copy()->subMinutes(15)->timestamp : $o->paid_at->timestamp)],
            ['key' => 'start', 'title' => 'Diterima', 'hint' => 'Antrean yang sudah diterima. Mulai proses dari yang paling lama.', 'btn' => 'Mulai proses', 'orders' => $live->where('order_status', 'diterima')->sortBy('accepted_at')],
            ['key' => 'finish', 'title' => 'Sedang diproses', 'hint' => 'Tandai selesai begitu semua item jadi. Pesanan lalu diserahkan ke kasir.', 'btn' => 'Selesai', 'orders' => $live->where('order_status', 'diracik')->sortBy('prep_started_at')],
        ];
        $handover = Order::with('items')->where('payment_status', 'lunas')->whereIn('order_status', ['jadi', 'siap'])
            ->where('barista_done_at', '>=', today())->latest('barista_done_at')->limit(12)->get();
        $doneToday = Order::whereNotNull('barista_done_at')->where('barista_done_at', '>=', today())->count();
        $estimates = $cols[0]['orders']->mapWithKeys(fn (Order $o) => [$o->id => $svc->estimateMinutes($o)]);
        return compact('cols', 'handover', 'doneToday', 'estimates');
    }

    public function accept(Request $r, Order $order, OrderService $svc)
    {
        $min = (int) $r->input('minutes');
        if (! $svc->accept($order, $r->user(), $min ?: null)) return back()->with('flash', "Pesanan #{$order->order_code} sudah tidak di antrean masuk.");
        return back()->with('flash', "#{$order->order_code} diterima. Estimasi " . $order->fresh()->prep_minutes . ' menit.');
    }

    public function start(Request $r, Order $order, OrderService $svc)
    {
        if (! $svc->startPrep($order, $r->user())) return back()->with('flash', "Pesanan #{$order->order_code} belum diterima atau sudah diproses.");
        return back();
    }

    public function extend(Order $order, OrderService $svc)
    {
        $svc->extendPrep($order, 5);
        return back()->with('flash', "Estimasi #{$order->order_code} ditambah 5 menit. Pelanggan melihat waktu baru.");
    }

    public function finish(Order $order, OrderService $svc)
    {
        if (! $svc->finishPrep($order)) return back()->with('flash', "Pesanan #{$order->order_code} belum diproses.");
        return back()->with('flash', "#{$order->order_code} selesai dibuat dan diserahkan ke kasir.");
    }
}
