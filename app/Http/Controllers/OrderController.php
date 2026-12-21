<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $r, MidtransService $mt, OrderService $svc)
    {
        $pending = $r->user()->orders()->where('payment_method', 'online')->where('payment_status', 'menunggu')->get();
        foreach ($pending as $po) $mt->syncStatus($po, $svc);
        $orders = $r->user()->orders()->with('items.product.groups.options')->latest()->limit(40)->get();
        return view('orders.index', ['active' => $orders->whereNotIn('order_status', ['selesai', 'dibatalkan']), 'history' => $orders->whereIn('order_status', ['selesai', 'dibatalkan'])]);
    }

    /** Polling: pelanggan mengecek perubahan status tiap beberapa detik. */
    public function status(Request $r, MidtransService $mt, OrderService $svc)
    {
        $svc->autoCancel();
        $pending = $r->user()->orders()->where('payment_method', 'online')->where('payment_status', 'menunggu')->get();
        foreach ($pending as $po) $mt->syncStatus($po, $svc);
        return response()->json($r->user()->orders()->whereDate('created_at', '>=', now()->subDay())->get()
            ->map(fn (Order $o) => ['id' => $o->id, 'code' => $o->order_code, 'stage' => $o->customerStage(), 'eta' => $o->etaAt()?->timestamp])->values());
    }

    public function receipt(Request $r, Order $order)
    {
        abort_unless($order->customer_id === $r->user()->id && $order->isPaid(), 404);
        return Pdf::loadView('pdf.receipt', ['order' => $order->load('items', 'cashier')])->setPaper([0, 0, 226, 600])->download("struk-{$order->order_code}.pdf");
    }

    public function emailReceipt(Request $r, Order $order, OrderService $svc)
    {
        abort_unless($order->customer_id === $r->user()->id && $order->isPaid(), 404);
        return back()->with('flash', $svc->emailReceipt($order) ? 'Struk dikirim ke ' . $r->user()->email . '.' : 'Struk gagal dikirim. Coba lagi beberapa saat lagi.');
    }
}
