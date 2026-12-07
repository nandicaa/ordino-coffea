<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\ReportService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r, ReportService $rep)
    {
        $today = $rep->summary(today(), today()->addDay());
        $days = (int) $r->query('hari', 7) === 30 ? 30 : 7;
        $chart = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = today()->subDays($i);
            $chart[] = ['date' => $d->toDateString(), 'label' => $i === 0 ? 'Hari ini' : ($days > 7 ? $d->format('j/n') : $d->locale('id')->translatedFormat('D')), 'value' => (int) Order::where('payment_status', 'lunas')->whereBetween('paid_at', [$d, $d->copy()->addDay()])->sum('total_price')];
        }
        return view('admin.dashboard', [
            'today' => $today, 'chart' => $chart, 'days' => $days,
            'low' => Product::whereColumn('stock', '<=', 'low_stock_threshold')->orderBy('stock')->get(),
            'running' => Order::whereNotIn('order_status', ['selesai', 'dibatalkan'])->latest()->limit(6)->get(),
        ]);
    }
}
