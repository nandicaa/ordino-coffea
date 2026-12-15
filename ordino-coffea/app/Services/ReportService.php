<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Reservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    public function paid(Carbon $from, Carbon $to, ?int $cashier = null): Collection
    {
        return Order::with('items', 'cashier')->where('payment_status', 'lunas')->where('paid_at', '>=', $from)->where('paid_at', '<', $to)
            ->when($cashier, fn ($q) => $q->where('cashier_id', $cashier))->orderBy('paid_at')->get();
    }

    public function top(Collection $orders, int $n = 5): array
    {
        $m = [];
        foreach ($orders as $o) foreach ($o->items as $i) $m[$i->product_name] = ($m[$i->product_name] ?? 0) + $i->quantity;
        arsort($m);
        return array_slice($m, 0, $n, true);
    }

    public function summary(Carbon $from, Carbon $to, ?int $cashier = null): array
    {
        $os = $this->paid($from, $to, $cashier);
        $sales = (int) $os->sum('total_price');
        $hours = [];
        for ($h = 10; $h <= 21; $h++) $hours[sprintf('%02d.00', $h)] = $os->filter(fn ($o) => (int) $o->paid_at->format('G') === $h)->count();
        $res = Reservation::whereBetween('arrival_at', [$from, $to])->get(['status']);
        $cost = (int) $os->sum(fn ($o) => $o->items->sum(fn ($item) => $item->ingredient_cost * $item->quantity));
        $unpricedItems = (int) $os->sum(fn ($o) => $o->items->filter(fn ($item) => empty($item->ingredient_usage))->sum('quantity'));
        return [
            'orders' => $os, 'sales' => $sales, 'count' => $os->count(), 'avg' => $os->count() ? intdiv($sales, $os->count()) : 0,
            'ingredient_cost' => $cost, 'gross_profit' => $sales - $cost, 'unpriced_items' => $unpricedItems,
            'items' => (int) $os->sum(fn ($o) => $o->items->sum('quantity')),
            'pay' => ['Online (Midtrans)' => (int) $os->where('payment_method', 'online')->sum('total_price'), 'Tunai' => (int) $os->where('payment_channel', 'Tunai')->sum('total_price'), 'QRIS kedai' => (int) $os->where('payment_channel', 'QRIS kedai')->sum('total_price')],
            'top' => $this->top($os, 6), 'hours' => $hours, 'reservations' => $res->count(), 'noshow' => $res->where('status', 'tidak_datang')->count(),
        ];
    }

    /** @return array{0:Carbon,1:Carbon} */
    public function range(string $range, ?string $from, ?string $to): array
    {
        if ($range === 'custom' && $from && $to) {
            $a = Carbon::parse($from)->startOfDay(); $b = Carbon::parse($to)->startOfDay()->addDay();
            return $a->lt($b) ? [$a, $b] : [$b->copy()->subDay(), $a->copy()->addDay()];
        }
        $days = ['1' => 1, '7' => 7, '30' => 30][$range] ?? 7;
        return [today()->subDays($days - 1), today()->addDay()];
    }
}
