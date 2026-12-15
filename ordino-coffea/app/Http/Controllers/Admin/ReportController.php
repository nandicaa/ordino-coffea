<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cashier;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class ReportController extends Controller
{
    private function params(Request $r, ReportService $rep): array
    {
        $range = (string) $r->query('rentang', '7');
        [$from, $to] = $rep->range($range, $r->query('dari'), $r->query('sampai'));
        $cashier = $r->query('kasir') ? (int) $r->query('kasir') : null;
        return [$range, $from, $to, $cashier];
    }

    public function index(Request $r, ReportService $rep)
    {
        [$range, $from, $to, $cashier] = $this->params($r, $rep);
        return view('admin.report', ['s' => $rep->summary($from, $to, $cashier), 'range' => $range, 'from' => $from, 'to' => $to, 'cashier' => $cashier, 'cashiers' => Cashier::orderBy('name')->get()]);
    }

    public function excel(Request $r, ReportService $rep)
    {
        [, $from, $to, $cashier] = $this->params($r, $rep);
        $orders = $rep->paid($from, $to, $cashier);
        $path = tempnam(sys_get_temp_dir(), 'lap') . '.xlsx';
        $w = new Writer();
        $w->openToFile($path);
        $w->addRow(Row::fromValues(['Nomor', 'Tanggal', 'Jam', 'Pelanggan', 'Cara pesan', 'Cara bayar', 'Kanal', 'Kasir', 'Item', 'Total', 'HPP bahan', 'Laba kotor estimasi']));
        foreach ($orders as $o) {
            $cost = (int) $o->items->sum(fn ($item) => $item->ingredient_cost * $item->quantity);
            $w->addRow(Row::fromValues(['#' . $o->order_code, $o->paid_at->format('Y-m-d'), $o->paid_at->format('H:i'), $o->customer_name, $o->order_type === 'dine_in' ? 'Makan di tempat' : 'Bawa pulang', $o->payment_method === 'online' ? 'Online' : 'Kasir', $o->payment_channel, $o->cashier?->name ?? '-', $o->items->map(fn ($i) => $i->quantity . 'x ' . $i->product_name)->implode('; '), $o->total_price, $cost, $o->total_price - $cost]));
        }
        $w->close();
        return response()->download($path, 'laporan-ordino-' . $from->format('Ymd') . '-' . $to->copy()->subDay()->format('Ymd') . '.xlsx')->deleteFileAfterSend();
    }

    public function pdf(Request $r, ReportService $rep)
    {
        [, $from, $to, $cashier] = $this->params($r, $rep);
        return Pdf::loadView('pdf.report', ['s' => $rep->summary($from, $to, $cashier), 'from' => $from, 'to' => $to, 'cashierName' => $cashier ? Cashier::find($cashier)?->name : null])
            ->download('laporan-ordino-' . $from->format('Ymd') . '.pdf');
    }
}
