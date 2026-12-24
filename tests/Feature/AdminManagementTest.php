<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::create([
            'name' => 'Admin Utama',
            'email' => 'admin@ordino.test',
            'password' => 'secret123',
        ]);
        foreach (Setting::DEFAULTS as $k => $v) {
            Setting::firstOrCreate(['key' => $k], ['value' => $v]);
        }
    }

    public function test_dashboard_and_reports_work_for_all_ranges_and_exports(): void
    {
        $cashier = Cashier::create(['name' => 'Kasir Satu', 'email' => 'k1@ordino.test', 'password' => 'secret123', 'shift' => 'Pagi']);
        $customer = Customer::create(['name' => 'Rina', 'email' => 'rina@example.com', 'password' => 'secret123']);
        $order = Order::create([
            'order_code' => 'OD5001',
            'customer_id' => $customer->id,
            'cashier_id' => $cashier->id,
            'customer_name' => $customer->name,
            'order_type' => 'dine_in',
            'total_price' => 56000,
            'payment_method' => 'cashier',
            'payment_channel' => 'Tunai',
            'payment_status' => 'lunas',
            'order_status' => 'selesai',
            'payment_expires_at' => now()->addMinutes(15),
            'paid_at' => now(),
        ]);
        $product = Product::create(['name' => 'Latte', 'category' => 'Panas', 'price' => 28000, 'stock' => 20]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => 'Latte',
            'price' => 28000,
            'quantity' => 2,
            'ingredient_cost' => 9000,
        ]);

        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['hari' => 30]))->assertOk();

        foreach (['today', '7', '30', 'month', 'custom'] as $rentang) {
            $this->actingAs($this->admin, 'admin')->get(route('admin.laporan', [
                'rentang' => $rentang,
                'dari' => today()->subDays(3)->toDateString(),
                'sampai' => today()->toDateString(),
                'kasir' => $cashier->id,
            ]))->assertOk();
        }

        $excel = $this->actingAs($this->admin, 'admin')->get(route('admin.laporan.excel', ['rentang' => '7']));
        $excel->assertOk();

        $pdf = $this->actingAs($this->admin, 'admin')->get(route('admin.laporan.pdf', ['rentang' => '7', 'kasir' => $cashier->id]));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));
    }

    public function test_admin_can_manage_products_with_image_and_variants(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin, 'admin')->get(route('admin.menu.index'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.menu.create'))->assertOk();

        $payload = [
            'name' => 'Kopi Pandan',
            'category' => 'Dingin',
            'price' => 26000,
            'description' => 'Wangi pandan asli',
            'stock' => 20,
            'is_visible' => '1',
            'iced' => '1',
            'sugar_kind' => 'syrup',
            'image' => UploadedFile::fake()->image('pandan.jpg', 400, 400),
            'layers' => [['kind' => 'espresso', 'pct' => 25], ['kind' => 'milk', 'pct' => 50]],
            'groups' => [
                ['name' => 'Ukuran', 'is_active' => 1, 'options' => [['name' => 'Regular', 'extra_price' => 0], ['name' => 'Large', 'extra_price' => 5000]]],
            ],
            'weather_tags' => ['panas', 'cerah'],
        ];
        $this->actingAs($this->admin, 'admin')->post(route('admin.menu.store'), $payload)->assertRedirect(route('admin.menu.index'));

        $product = Product::where('name', 'Kopi Pandan')->firstOrFail();
        $this->assertNotNull($product->image);

        $this->actingAs($this->admin, 'admin')->get(route('admin.menu.edit', $product))->assertOk();

        $this->actingAs($this->admin, 'admin')->put(route('admin.menu.update', $product), [
            'name' => 'Kopi Pandan Spesial',
            'category' => 'Dingin',
            'price' => 29000,
            'is_visible' => '1',
            'remove_image' => '1',
            'groups' => [
                ['name' => 'Ukuran', 'is_active' => 1, 'options' => [['name' => 'Regular', 'extra_price' => 0]]],
            ],
        ])->assertRedirect(route('admin.menu.index'));

        $this->assertNull($product->fresh()->image);

        $this->actingAs($this->admin, 'admin')->post(route('admin.menu.toggle', $product))->assertRedirect();
        $this->assertFalse($product->fresh()->is_visible);

        $this->actingAs($this->admin, 'admin')->delete(route('admin.menu.destroy', $product))->assertRedirect(route('admin.menu.index'));
        $this->assertSoftDeleted($product);
    }

    public function test_admin_can_manage_ingredients_and_recipes(): void
    {
        $product = Product::create(['name' => 'Espresso', 'category' => 'Panas', 'price' => 18000, 'stock' => 20]);

        $this->actingAs($this->admin, 'admin')->get(route('admin.ingredients'))->assertOk();
        $this->actingAs($this->admin, 'admin')->post(route('admin.ingredients.store'), [
            'name' => 'Susu UHT',
            'unit' => 'ml',
            'low_stock_threshold' => 200,
            'cost_per_unit' => 20,
        ])->assertRedirect();

        $ing = Ingredient::where('name', 'Susu UHT')->firstOrFail();
        $this->actingAs($this->admin, 'admin')->put(route('admin.ingredients.update', $ing), [
            'name' => 'Susu Fresh',
            'unit' => 'ml',
            'low_stock_threshold' => 300,
            'cost_per_unit' => 25,
        ])->assertRedirect();

        $this->actingAs($this->admin, 'admin')->post(route('admin.ingredients.stock', $ing), [
            'amount' => 1000,
            'reason' => 'Belanja pagi',
        ])->assertRedirect();
        $this->assertEquals(1000, (float) $ing->fresh()->stock);

        $this->actingAs($this->admin, 'admin')->post(route('admin.ingredients.recipe', $ing), [
            'product_id' => $product->id,
            'amount_per_product' => 120,
        ])->assertRedirect();
        $this->actingAs($this->admin, 'admin')->post(route('admin.ingredients.recipe', $ing), [
            'product_id' => $product->id,
            'amount_per_product' => 150,
        ])->assertRedirect();
        $this->assertEquals(150, (float) $ing->products()->first()->pivot->amount_per_product);

        $this->actingAs($this->admin, 'admin')->delete(route('admin.ingredients.recipe.remove', [$ing, $product]))->assertRedirect();
        $this->assertCount(0, $ing->fresh()->products);
    }

    public function test_admin_can_manage_tables_settings_weather_and_qr(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response(['current' => ['temperature_2m' => 29, 'weather_code' => 1]]),
            'geocoding-api.open-meteo.com/*' => Http::response(['results' => [['latitude' => -6.9, 'longitude' => 107.6]]]),
        ]);

        $customer = Customer::create(['name' => 'Dina', 'email' => 'dina@example.com', 'password' => 'secret123']);

        $this->actingAs($this->admin, 'admin')->get(route('admin.meja'))->assertOk();
        $this->actingAs($this->admin, 'admin')->post(route('admin.meja.store'), [
            'number' => 1, 'area' => 'Dalam', 'capacity' => 4, 'is_reservable' => '1',
        ])->assertRedirect(route('admin.meja'));

        $t1 = DiningTable::where('number', 1)->firstOrFail();
        $this->actingAs($this->admin, 'admin')->put(route('admin.meja.update', $t1), [
            'number' => 1, 'area' => 'Teras', 'capacity' => 6, 'is_reservable' => '1',
        ])->assertRedirect(route('admin.meja'));

        $this->actingAs($this->admin, 'admin')->put(route('admin.settings'), [
            'hold_minutes' => 15, 'res_open' => '09:00', 'res_close' => '21:00',
            'hours' => '09.00 - 22.00', 'address' => 'Jl. Kopi 1', 'site_url' => 'https://ordino.test',
        ])->assertRedirect();

        $this->actingAs($this->admin, 'admin')->get(route('admin.meja.qr'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.meja.qr.table', $t1))->assertOk();

        // Destroy blocked by active reservation
        $res = Reservation::create([
            'code' => 'R1001', 'customer_id' => $customer->id, 'table_id' => $t1->id,
            'name' => 'Dina', 'party_size' => 2, 'arrival_at' => now()->addHour(), 'status' => 'aktif',
        ]);
        $this->actingAs($this->admin, 'admin')->delete(route('admin.meja.destroy', $t1))->assertRedirect();
        $this->assertNotNull($t1->fresh());

        // With past reservation it marks non-reservable instead of deleting
        $res->update(['status' => 'datang']);
        $this->actingAs($this->admin, 'admin')->delete(route('admin.meja.destroy', $t1))->assertRedirect();
        $this->assertFalse($t1->fresh()->is_reservable);

        // Clean table deletes cleanly
        $t2 = DiningTable::create(['number' => 2, 'area' => 'Dalam', 'capacity' => 2]);
        $this->actingAs($this->admin, 'admin')->delete(route('admin.meja.destroy', $t2))->assertRedirect();
        $this->assertNull(DiningTable::find($t2->id));

        // Weather settings invalid cold >= hot
        $this->actingAs($this->admin, 'admin')->put(route('admin.settings.weather'), [
            'weather_city' => 'Bandung', 'weather_hot' => 25, 'weather_cold' => 25,
        ])->assertSessionHasErrors('weather_cold');
    }

    public function test_admin_can_toggle_and_delete_users(): void
    {
        $secondAdmin = Admin::create(['name' => 'Admin 2', 'email' => 'admin2@ordino.test', 'password' => 'secret123']);
        $cashier = Cashier::create(['name' => 'Kasir 2', 'email' => 'k2@ordino.test', 'password' => 'secret123', 'shift' => 'Sore']);
        $customer = Customer::create(['name' => 'Pelanggan 2', 'email' => 'p2@example.com', 'password' => 'secret123']);

        $this->actingAs($this->admin, 'admin')->get(route('admin.users', ['ubah' => 'admin:' . $secondAdmin->id]))->assertOk();
        $this->actingAs($this->admin, 'admin')->put(route('admin.users.update', ['admin', $secondAdmin->id]), [
            'name' => 'Admin Dua', 'email' => 'admin2@ordino.test', 'password' => 'baru1234',
        ])->assertRedirect(route('admin.users'));

        $this->actingAs($this->admin, 'admin')->post(route('admin.users.toggle', ['cashier', $cashier->id]))->assertRedirect();
        $this->assertFalse($cashier->fresh()->is_active);
        $this->actingAs($this->admin, 'admin')->post(route('admin.users.toggle', ['customer', $customer->id]))->assertRedirect();
        $this->assertFalse($customer->fresh()->is_active);

        // Cannot toggle or delete self
        $this->actingAs($this->admin, 'admin')->post(route('admin.users.toggle', ['admin', $this->admin->id]))->assertRedirect();
        $this->assertTrue($this->admin->fresh()->is_active);
        $this->actingAs($this->admin, 'admin')->delete(route('admin.users.destroy', ['admin', $this->admin->id]))->assertRedirect();
        $this->assertNotNull(Admin::find($this->admin->id));

        // Delete other users cleanly
        $this->actingAs($this->admin, 'admin')->delete(route('admin.users.destroy', ['cashier', $cashier->id]))->assertRedirect();
        $this->actingAs($this->admin, 'admin')->delete(route('admin.users.destroy', ['customer', $customer->id]))->assertRedirect();
        $this->actingAs($this->admin, 'admin')->delete(route('admin.users.destroy', ['admin', $secondAdmin->id]))->assertRedirect();
        $this->assertNull(Cashier::find($cashier->id));
        $this->assertNull(Customer::find($customer->id));
        $this->assertNull(Admin::find($secondAdmin->id));
    }
}
