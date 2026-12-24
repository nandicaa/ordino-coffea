<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Data bersih: akun admin, kasir & barista (tanpa pelanggan/transaksi dummy), menu berfoto asli, meja, dan pengaturan. */
    public function run(): void
    {
        Admin::updateOrCreate(['email' => env('ADMIN_EMAIL') ?: 'admin@gmail.com'], [
            'name' => 'Admin Ordino',
            'password' => env('ADMIN_PASSWORD') ?: 'admin123',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        Cashier::firstOrCreate(['email' => 'ilham@gmail.com'], [
            'name' => 'muhammad ilham habiballah',
            'password' => 'kasir123',
            'shift' => 'Pagi',
            'must_change_password' => false,
        ]);

        Cashier::firstOrCreate(['email' => 'loisa@gmail.com'], [
            'name' => 'loisa',
            'password' => 'kasir123',
            'shift' => 'Sore',
            'must_change_password' => false,
        ]);

        // Akun barista: masuk ke panel barista (terima, proses, selesai), bukan panel kasir.
        Cashier::firstOrCreate(['email' => 'barista@gmail.com'], [
            'name' => 'Rizky Barista',
            'password' => 'barista123',
            'shift' => 'Pagi',
            'position' => 'barista',
            'must_change_password' => false,
        ]);

        $drink = fn (bool $iced) => array_filter([
            ['Ukuran', [['Regular', 0], ['Large', 5000]]],
            ['Gula', [['Normal', 0], ['Sedikit', 0], ['Tanpa', 0]]],
            $iced ? ['Es', [['Normal', 0], ['Sedikit', 0], ['Tanpa', 0]]] : null,
        ]);

        $menu = [
            ['Americano', 'Panas', 22000, 40, 'Espresso double shot dan air panas murni.', false, 'syrup', [['water', 72], ['crema', 8]], null, 'menu/americano.jpg', [150, 15, 0, 5, 1, 1], $drink(false)],
            ['Cappuccino', 'Panas', 28000, 32, 'Espresso pekat dengan susu hangat dan microfoam lembut.', false, 'syrup', [['espresso', 24], ['milk', 32], ['foam', 26]], null, 'menu/cappuccino.jpg', [125, 135, 10, 3, 2, 4], $drink(false)],
            ['Latte', 'Panas', 28000, 30, 'Perpaduan espresso seimbang dan susu segar creamy.', false, 'syrup', [['espresso', 20], ['milk', 52], ['foam', 10]], null, 'menu/latte.jpg', [100, 170, 14, 2, 3, 5], $drink(false)],
            ['Caramel Macchiato', 'Panas', 32000, 20, 'Susu hangat, vanila lembut, espresso, dan saus karamel.', false, 'caramel', [['milk', 48], ['espresso', 16], ['foam', 10]], null, 'menu/caramel-macchiato.jpg', [95, 240, 26, 2, 5, 4], $drink(false)],
            ['Es Kopi Susu', 'Dingin', 24000, 55, 'Gula aren asli, susu segar dingin, dan espresso pilihan.', true, 'aren', [['milkpale', 46], ['espresso', 26]], null, 'menu/es-kopi-susu.jpg', [130, 210, 22, 3, 4, 4], $drink(true)],
            ['Matcha Latte', 'Dingin', 30000, 25, 'Matcha seremonial Jepang berpadu susu segar dingin.', true, 'syrup', [['milkpale', 46], ['matcha', 36]], null, 'menu/matcha-latte.jpg', [65, 195, 20, 2, 4, 5], $drink(true)],
            ['Es Americano', 'Dingin', 23000, 30, 'Espresso dingin yang bersih dan menyegarkan tanpa susu.', true, 'syrup', [['water', 80]], null, 'menu/es-americano.jpg', [150, 15, 0, 5, 1, 1], $drink(true)],
            ['Es Cokelat', 'Dingin', 26000, 24, 'Cokelat hitam pekat berpadu susu segar dingin.', true, 'syrup', [['choco', 34], ['milkpale', 44]], null, 'menu/es-cokelat.jpg', [15, 230, 25, 2, 5, 5], $drink(true)],
            ['Croissant', 'Makanan', 20000, 18, 'Butter croissant renyah, dipanggang hangat setiap hari.', false, 'syrup', [], 'croissant', 'menu/croissant.jpg', [0, 280, 8, 1, 2, 3], [['Penyajian', [['Biasa', 0], ['Hangatkan', 0]]]]],
            ['Chicken Wrap', 'Makanan', 35000, 15, 'Tortilla panggang isi ayam panggang herbal, sayur segar, dan saus.', false, 'syrup', [], 'wrap', 'menu/chicken-wrap.jpg', [0, 390, 5, 1, 1, 2], []],
        ];

        if (Product::count() === 0) {
            foreach ($menu as [$name, $cat, $price, $stock, $desc, $iced, $sugar, $layers, $food, $image, $prof, $groups]) {
                $p = Product::create([
                    'name' => $name, 'category' => $cat, 'price' => $price, 'stock' => $stock,
                    'description' => $desc, 'iced' => $iced, 'sugar_kind' => $sugar,
                    'layers' => $layers, 'food_kind' => $food, 'image' => $image,
                    'caffeine_mg' => $prof[0], 'calories_kcal' => $prof[1], 'sugar_g' => $prof[2],
                    'bitter_level' => $prof[3], 'sweet_level' => $prof[4], 'creamy_level' => $prof[5],
                ]);
                foreach (array_values($groups) as $gi => [$gname, $opts]) {
                    $g = $p->groups()->create(['name' => $gname, 'sort' => $gi]);
                    foreach ($opts as $oi => [$oname, $extra]) $g->options()->create(['name' => $oname, 'extra_price' => $extra, 'sort' => $oi]);
                }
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
