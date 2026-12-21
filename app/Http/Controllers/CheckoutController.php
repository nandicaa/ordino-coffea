<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Reservation;
use App\Services\LoyaltyService;
use App\Services\OrderService;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Mengelola alur checkout pelanggan: pilihan makan di tempat / bawa pulang, reservasi meja, dan pembuatan pesanan. */
class CheckoutController extends Controller
{
    /** Menampilkan ringkasan keranjang dan opsi metode layanan sebelum pesanan dibuat. */
    public function show(Request $r)
    {
        $cart = $r->user()->cartItems()->with('product.groups.options')->get();
        if ($cart->isEmpty()) return redirect()->route('menu')->with('flash', 'Keranjangmu masih kosong. Pilih menu dulu.');
        $myReservations = $r->user()->reservations()->with('table')->where('status', 'aktif')->where('arrival_at', '>', now())->orderBy('arrival_at')->get();
        $loyalty = app(LoyaltyService::class);
        $card = $loyalty->card($r->user());
        $lines = $cart->map(fn ($c) => ['product' => $c->product, 'price' => $c->product->unitPrice($c->product->normalizeOptions($c->options ?? [])), 'quantity' => $c->quantity]);
        $voucherOptions = $card['usable']->map(fn ($v) => ['voucher' => $v, 'discount' => $loyalty->discountFor($v, $lines)])->filter(fn ($o) => $o['discount'] > 0)->values();
        return view('checkout', ['cart' => $cart, 'myReservations' => $myReservations, 'total' => $cart->sum(fn ($c) => $c->lineTotal()), 'tableNumber' => $r->session()->get('ordino_table_number'),
            'card' => $card, 'voucherOptions' => $voucherOptions]);
    }

    public function store(Request $r, OrderService $orders, ReservationService $res)
    {
        $data = $r->validate([
            'mode' => 'required|in:dine,take', 'dine' => 'required_if:mode,dine|nullable|in:new,existing,walkin,seated',
            'pay' => 'required|in:online,cashier', 'name' => 'required|string|max:100', 'wa' => 'nullable|string|max:20', 'note' => 'nullable|string|max:140',
            'res_date' => 'nullable|date', 'res_time' => 'nullable|date_format:H:i', 'res_area' => 'nullable|in:Dalam,Teras', 'res_party' => 'nullable|integer|min:1|max:100',
            'reservation_id' => 'nullable|integer', 'eta' => 'nullable|in:15,30,45,60', 'table_number' => 'nullable|string|max:5', 'voucher_id' => 'nullable|integer',
        ], ['name.required' => 'Isi nama di bagian Atas nama, supaya barista bisa memanggilmu.']);
        $u = $r->user();
        $place = ['order_type' => $data['mode'] === 'dine' ? 'dine_in' : 'takeaway', 'dine_how' => $data['mode'] === 'dine' ? $data['dine'] : null];

        try {
            $order = DB::transaction(function () use ($data, $u, $place, $orders, $res) {
                if ($data['mode'] === 'dine') {
                    switch ($data['dine']) {
                        case 'new':
                            if (empty($data['res_date']) || empty($data['res_time'])) throw new RuntimeException('Pilih tanggal dan jam tiba untuk reservasi meja.');
                            $at = Carbon::parse($data['res_date'] . ' ' . $data['res_time']);
                            if (! $res->validSlot($at)) throw new RuntimeException('Jam tiba itu tidak bisa dipilih. Pilih jam reservasi yang belum lewat.');
                            $rv = $res->create($u, $data['name'], $data['res_area'] ?? 'Dalam', (int) ($data['res_party'] ?? 2), $at);
                            if (! $rv) throw new RuntimeException('Meja di jam itu sudah tidak tersedia. Pilih jam atau area lain.');
                            $place += ['reservation_id' => $rv->id, 'table_id' => $rv->table_id, 'table_number' => (string) $rv->table->number, 'arrival_at' => $rv->arrival_at];
                            break;
                        case 'existing':
                            $rv = Reservation::where('customer_id', $u->id)->where('status', 'aktif')->find($data['reservation_id'] ?? 0);
                            if (! $rv) throw new RuntimeException('Pilih reservasi yang mau dipakai.');
                            $place += ['reservation_id' => $rv->id, 'table_id' => $rv->table_id, 'table_number' => (string) $rv->table->number, 'arrival_at' => $rv->arrival_at];
                            break;
                        case 'walkin':
                            $place += ['arrival_at' => now()->addMinutes((int) ($data['eta'] ?? 30))];
                            break;
                        case 'seated':
                            $t = DiningTable::where('number', (int) ($data['table_number'] ?? 0))->first();
                            if (! $t) throw new RuntimeException('Nomor meja tidak ditemukan. Lihat nomor di stiker kode QR mejamu.');
                            $place += ['table_id' => $t->id, 'table_number' => (string) $t->number];
                            break;
                    }
                }
                return $orders->createFromCart($u, $place, $data['pay'], trim($data['name']), $data['wa'] ?? null, $data['note'] ?? null, ! empty($data['voucher_id']) ? (int) $data['voucher_id'] : null);
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['checkout' => $e->getMessage()]);
        }
        $r->session()->forget('ordino_table_number');

        if ((int) $order->total_price === 0) {
            // Seluruh tagihan ditanggung voucher: langsung lunas, tidak perlu bayar.
            $orders->markPaid($order, 'Voucher');
            return redirect()->route('pesanan.index')->with('flash', "Pesanan #{$order->order_code} dibayar penuh dengan voucher dan langsung masuk ke barista.");
        }
        if ($order->payment_method === 'online') return redirect()->route('pesanan.pay', $order);
        return redirect()->route('pesanan.index')->with('flash', "Pesanan #{$order->order_code} dibuat. Bayar di kasir sebelum " . $order->payment_expires_at->format('H.i') . '.');
    }
}
