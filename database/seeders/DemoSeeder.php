<?php

namespace Database\Seeders;

use App\Models\Cashier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Shift;
use Illuminate\Database\Seeder;

/** Data contoh untuk mencoba: kasir, pelanggan, dan riwayat penjualan 7 hari. Jangan dijalankan di produksi. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        $ilham = Cashier::firstOrCreate(['email' => 'ilham@gmail.com'], ['name' => 'muhammad ilham habiballah', 'password' => 'kasir123', 'shift' => 'Pagi']);
        $loisa = Cashier::firstOrCreate(['email' => 'loisa@gmail.com'], ['name' => 'loisa', 'password' => 'kasir123', 'shift' => 'Sore']);
        $barista = Cashier::where('email', 'barista@gmail.com')->first();
        Customer::firstOrCreate(['email' => 'sari@contoh.id'], ['name' => 'Sari Wulandari', 'wa' => '081234567890', 'password' => 'rahasia123']);

        mt_srand(7);
        $products = Product::with('groups.options')->get();
        $names = ['Andi', 'Dewi', 'Rizky', 'Siti', 'Budi', 'Maya', 'Fajar', 'Nadia', 'Yoga', 'Putri', 'Dimas', 'Laras'];
        for ($d = 7; $d >= 1; $d--) {
            $day = now()->startOfDay()->subDays($d);
            $shifts = [
                Shift::create(['cashier_id' => $ilham->id, 'opened_at' => $day->copy()->setTime(9, 30), 'closed_at' => $day->copy()->setTime(15, 0), 'opening_cash' => 300000]),
                Shift::create(['cashier_id' => $loisa->id, 'opened_at' => $day->copy()->setTime(15, 0), 'closed_at' => $day->copy()->setTime(21, 30), 'opening_cash' => 300000]),
            ];
            for ($i = 0, $n = mt_rand(22, 38); $i < $n; $i++) {
                $t = $day->copy()->setTime([10, 11, 12, 12, 13, 14, 15, 16, 16, 17, 18, 19, 19, 20][mt_rand(0, 13)], mt_rand(0, 59));
                $shift = $t->hour < 15 ? $shifts[0] : $shifts[1];
                $online = mt_rand(0, 99) < 55;
                $o = Order::create(['order_code' => 'TMP' . uniqid(), 'customer_name' => $names[mt_rand(0, 11)], 'order_type' => mt_rand(0, 1) ? 'dine_in' : 'takeaway',
                    'shift_id' => $shift->id, 'cashier_id' => $online ? null : $shift->cashier_id, 'payment_method' => $online ? 'online' : 'cashier',
                    'payment_channel' => $online ? ['qris', 'gopay', 'bca_va', 'credit_card'][mt_rand(0, 3)] : (mt_rand(0, 9) < 6 ? 'Tunai' : 'QRIS kedai'),
                    'payment_status' => 'lunas', 'payment_expires_at' => $t->copy()->addMinutes(15), 'order_status' => 'selesai', 'total_price' => 0, 'paid_at' => $t, 'status_changed_at' => $t, 'created_at' => $t, 'updated_at' => $t,
                    'barista_id' => $barista?->id, 'accepted_at' => $t->copy()->addMinute(), 'prep_started_at' => $t->copy()->addMinutes(2), 'prep_minutes' => 7,
                    'barista_done_at' => $t->copy()->addMinutes(9), 'customer_notified_at' => $t->copy()->addMinutes(10)]);
                $total = 0;
                for ($k = 0, $m = mt_rand(1, 3); $k < $m; $k++) {
                    $p = $products->random();
                    $opts = $p->normalizeOptions(['Ukuran' => mt_rand(0, 2) ? 'Regular' : 'Large']);
                    $price = $p->unitPrice($opts); $q = mt_rand(0, 4) ? 1 : 2;
                    $o->items()->create(['product_id' => $p->id, 'product_name' => $p->name, 'quantity' => $q, 'price' => $price, 'options' => $opts]);
                    $total += $price * $q;
                }
                $o->update(['total_price' => $total, 'order_code' => 'OD' . str_pad((string) $o->id, 4, '0', STR_PAD_LEFT)]);
            }
            foreach ($shifts as $s) $s->update(['counted_cash' => $s->summary()['expected']]);
            foreach ([0, 1, 2] as $i) {
                $r = Reservation::create(['code' => 'R-TMP', 'name' => $names[($d + $i) % 12], 'table_id' => 1 + ($d + $i) % 10, 'party_size' => 2 + $i, 'arrival_at' => $day->copy()->setTime(12 + $i * 3, 0), 'status' => $i === 2 && $d % 2 ? 'tidak_datang' : 'datang']);
                $r->update(['code' => 'R-' . str_pad((string) $r->id, 4, '0', STR_PAD_LEFT)]);
            }
        }
    }
}
