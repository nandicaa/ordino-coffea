<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Setting;
use App\Services\CoffeeMatcherService;
use App\Services\LoyaltyService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FinalGreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (Setting::DEFAULTS as $k => $v) {
            Setting::firstOrCreate(['key' => $k], ['value' => $v]);
        }
    }

    public function test_helpers_reload_and_remaining_models_hit_100_percent(): void
    {
        // Covers the three `if (! function_exists(...))` guards during PCOV run
        require base_path('app/helpers.php');
        $this->assertSame('Rp 1.000', rp(1000));

        // Product::photoUrl() & orders/groups relations
        $p = Product::create(['name' => 'Latte', 'category' => 'Panas', 'price' => 28000, 'stock' => 10, 'image' => 'menu/latte.jpg']);
        $this->assertNotNull($p->imageUrl());

        // Reservation::user() & status helpers for all statuses
        $c = Customer::create(['name' => 'Zara', 'email' => 'zara@example.com', 'password' => 'secret123']);
        $t = DiningTable::create(['number' => 11, 'area' => 'Dalam', 'capacity' => 4]);
        $r = Reservation::create([
            'code' => 'R9101', 'customer_id' => $c->id, 'table_id' => $t->id,
            'name' => 'Zara', 'party_size' => 2, 'arrival_at' => now()->addHour(), 'status' => 'datang',
        ]);
        $this->assertSame($c->id, $r->user->id);
        $this->assertSame($c->id, $r->customer->id);
        $this->assertTrue($c->isCustomer());
        $kasir = Cashier::create(['name' => 'Kasir Z', 'email' => 'kz@ordino.test', 'password' => 'secret123', 'shift' => 'Pagi']);
        $this->assertTrue($kasir->isKasirStaff());
        $this->assertSame('Sudah datang', $r->statusLabel());
        $this->assertSame('mu', $r->statusTone());

        // Order::howText() for all order types + Order::user()
        $o = Order::create([
            'order_code' => 'OD9901', 'customer_id' => $c->id, 'customer_name' => 'Zara',
            'order_type' => 'takeaway', 'total_price' => 28000, 'payment_method' => 'online',
            'payment_status' => 'menunggu', 'order_status' => 'baru', 'payment_expires_at' => now()->addMinutes(15),
        ]);
        $this->assertSame($c->id, $o->user->id);
        $this->assertStringContainsString('Bawa pulang', $o->howText());
        $o->order_type = 'dine_in';
        $o->reservation_id = $r->id;
        $o->table_number = '11';
        $o->arrival_at = now();
        $this->assertStringContainsString('reservasi meja', $o->howText());
        $o->reservation_id = null;
        $this->assertStringContainsString('dipesan dari meja', $o->howText());
        $o->table_number = null;
        $this->assertStringContainsString('tanpa reservasi', $o->howText());
    }

    public function test_services_weather_matcher_loyalty_and_admin_table_geocoding(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::sequence()
                ->push(['results' => []], 200)
                ->push([], 500)
                ->push(['results' => []], 200),
            'api.open-meteo.com/*' => Http::response(['current' => ['temperature_2m' => 26, 'weather_code' => 2]]),
        ]);

        // WeatherService geocode empty & exception + weatherLabel default + reason
        $ws = app(WeatherService::class);
        $this->assertNull($ws->geocode('KotaTidakAda'));
        $this->assertNull($ws->geocode('KotaError'));

        $food = Product::create(['name' => 'Croissant', 'category' => 'Makanan', 'price' => 20000, 'stock' => 10]);
        $coffee = Product::create(['name' => 'Es Kopi', 'category' => 'Dingin', 'price' => 24000, 'stock' => 10, 'iced' => true, 'bitter_level' => 5]);
        $reason = $ws->reason($food, ['key' => 'hujan', 'label' => 'Hujan', 'temp' => 23], true);
        $this->assertStringContainsString('Pilihan barista', $reason);
        $this->assertStringContainsString('Pengganjal perut', $reason);

        // CoffeeMatcherService default mood fallback
        $matcher = app(CoffeeMatcherService::class);
        $res = $matcher->recommend(collect([$food, $coffee]), 'tidak-ada', 'bebas', 'bebas', 2);
        $this->assertNotEmpty($res);

        // LoyaltyService qualifies()
        $ls = app(LoyaltyService::class);
        $this->assertTrue($ls->qualifies(500000));
        $this->assertFalse($ls->qualifies(1000));

        // Admin TableController weather geocode failure error branch
        $admin = Admin::create(['name' => 'Admin G', 'email' => 'ag@ordino.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->put(route('admin.settings.weather'), [
            'weather_city' => 'KotaPalsuXYZ', 'weather_hot' => 32, 'weather_cold' => 22,
        ])->assertSessionHasErrors('weather_city');
    }
}
