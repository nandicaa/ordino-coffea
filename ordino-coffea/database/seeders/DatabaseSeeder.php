<?php

namespace Database\Seeders;

use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Data dasar: akun admin, menu awal, meja, dan pengaturan. Jalankan: php artisan db:seed */
    public function run(): void
    {
        $admin = User::firstOrCreate(['email' => env('ADMIN_EMAIL', 'admin@ordino.id')], [
            'name' => 'Admin Ordino', 'password' => env('ADMIN_PASSWORD', 'admin1234'), 'role' => 'admin', 'auto_receipt' => false,
            'must_change_password' => (bool) env('ADMIN_PASSWORD') === false,
        ]);

        $drink = fn (bool $iced) => array_filter([
            ['Ukuran', [['Regular', 0], ['Large', 5000]]],
            ['Gula', [['Normal', 0], ['Sedikit', 0], ['Tanpa', 0]]],
            $iced ? ['Es', [['Normal', 0], ['Sedikit', 0], ['Tanpa', 0]]] : null,
        ]);
        $menu = [
            ['Americano', 'Panas', 22000, 40, 'Espresso dan air panas.', false, 'syrup', [['water', 72], ['crema', 8]], null, $drink(false)],
            ['Cappuccino', 'Panas', 28000, 32, 'Susu dengan busa tebal.', false, 'syrup', [['espresso', 24], ['milk', 32], ['foam', 26]], null, $drink(false)],
            ['Latte', 'Panas', 28000, 30, 'Lebih banyak susu, lembut.', false, 'syrup', [['espresso', 20], ['milk', 52], ['foam', 10]], null, $drink(false)],
            ['Caramel Macchiato', 'Panas', 32000, 8, 'Vanila, susu, saus karamel.', false, 'caramel', [['milk', 48], ['espresso', 16], ['foam', 10]], null, $drink(false)],
            ['Es Kopi Susu', 'Dingin', 24000, 55, 'Gula aren, susu segar, es.', true, 'aren', [['milkpale', 46], ['espresso', 26]], null, $drink(true)],
            ['Matcha Latte', 'Dingin', 30000, 20, 'Matcha dan susu, dingin.', true, 'syrup', [['milkpale', 46], ['matcha', 36]], null, $drink(true)],
            ['Es Americano', 'Dingin', 23000, 25, 'Segar, tanpa susu.', true, 'syrup', [['water', 80]], null, $drink(true)],
            ['Es Cokelat', 'Dingin', 26000, 18, 'Cokelat pekat dan susu.', true, 'syrup', [['choco', 34], ['milkpale', 44]], null, $drink(true)],
            ['Croissant', 'Makanan', 20000, 14, 'Butter, dipanggang hangat.', false, 'syrup', [], 'croissant', [['Penyajian', [['Biasa', 0], ['Hangatkan', 0]]]]],
            ['Chicken Wrap', 'Makanan', 35000, 12, 'Ayam, sayur, saus.', false, 'syrup', [], 'wrap', []],
        ];
        if (Product::count() === 0) {
            foreach ($menu as [$name, $cat, $price, $stock, $desc, $iced, $sugar, $layers, $food, $groups]) {
                $p = Product::create(['name' => $name, 'category' => $cat, 'price' => $price, 'stock' => $stock, 'description' => $desc, 'iced' => $iced, 'sugar_kind' => $sugar, 'layers' => $layers, 'food_kind' => $food]);
                foreach (array_values($groups) as $gi => [$gname, $opts]) {
                    $g = $p->groups()->create(['name' => $gname, 'sort' => $gi]);
                    foreach ($opts as $oi => [$oname, $extra]) $g->options()->create(['name' => $oname, 'extra_price' => $extra, 'sort' => $oi]);
                }
                StockLog::create(['product_id' => $p->id, 'user_id' => $admin->id, 'change' => $stock, 'reason' => 'Stok awal']);
            }
        }

        if (DiningTable::count() === 0) {
            foreach ([[1, 'Dalam', 2], [2, 'Dalam', 2], [3, 'Dalam', 4], [4, 'Dalam', 4], [5, 'Dalam', 6], [6, 'Dalam', 8], [7, 'Teras', 2], [8, 'Teras', 2], [9, 'Teras', 4], [10, 'Teras', 6]] as [$n, $a, $c]) {
                DiningTable::create(['number' => $n, 'area' => $a, 'capacity' => $c]);
            }
        }

        foreach (Setting::DEFAULTS as $k => $v) Setting::firstOrCreate(['key' => $k], ['value' => $v]);
        \Illuminate\Support\Facades\Cache::forget('ordino.settings');
    }
}
