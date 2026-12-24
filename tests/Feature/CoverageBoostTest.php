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
use App\Models\User;
use App\Models\Voucher;
use App\Services\CoffeeMatcherService;
use App\Services\OrderService;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CoverageBoostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (Setting::DEFAULTS as $k => $v) {
            Setting::firstOrCreate(['key' => $k], ['value' => $v]);
        }
    }

    public function test_user_model_and_order_model_helpers_and_labels(): void
    {
        Notification::fake();

        $uAdmin = new User(['name' => 'A', 'email' => 'a@t.id', 'role' => 'admin', 'password' => 'secret123']);
        $uCash = new User(['name' => 'C', 'email' => 'c@t.id', 'role' => 'cashier', 'password' => 'secret123']);
        $uCust = new User(['name' => 'U', 'email' => 'u@t.id', 'role' => 'customer', 'password' => 'secret123']);

        $this->assertTrue($uAdmin->isAdmin());
        $this->assertTrue($uAdmin->isStaff());
        $this->assertSame('Admin', $uAdmin->roleLabel());
        $this->assertSame('admin.dashboard', $uAdmin->homeRoute());

        $this->assertTrue($uCash->isCashier());
        $this->assertSame('Kasir/Barista', $uCash->roleLabel());
        $this->assertSame('kasir.board', $uCash->homeRoute());

        $this->assertFalse($uCust->isStaff());
        $this->assertSame('Pelanggan', $uCust->roleLabel());
        $this->assertSame('menu', $uCust->homeRoute());

        $this->assertNotNull($uCust->cartItems());
        $this->assertNotNull($uCust->orders());
        $this->assertNotNull($uCust->reservations());
        $this->assertNotNull($uCash->shifts());
        $uCust->sendPasswordResetNotification('tok');
        Notification::assertSentTo($uCust, \App\Notifications\ResetPasswordNotification::class);

        $customer = Customer::create(['name' => 'Nina', 'email' => 'nina@example.com', 'password' => 'secret123']);
        $barista = Cashier::create(['name' => 'Rizky Barista', 'email' => 'rb@ordino.test', 'password' => 'secret123', 'shift' => 'Pagi', 'position' => 'barista']);
        $table = DiningTable::create(['number' => 5, 'area' => 'Dalam', 'capacity' => 4]);
        $res = Reservation::create([
            'code' => 'R5001', 'customer_id' => $customer->id, 'table_id' => $table->id,
            'name' => 'Nina', 'party_size' => 2, 'arrival_at' => now()->addHour(), 'status' => 'aktif',
        ]);
        $this->assertSame($customer->id, $res->user->id);

        $voucher = Voucher::create([
            'code' => 'STAMP-TEST1', 'customer_id' => $customer->id, 'type' => 'free_drink',
            'value' => 0, 'status' => 'aktif', 'expires_at' => now()->addDays(10),
        ]);
        $this->assertSame($customer->id, $voucher->customer->id);
        $this->assertStringContainsString('Gratis', $voucher->title());
        $this->assertSame('aktif', $voucher->statusKey());
        $this->assertSame('Bisa dipakai', $voucher->statusLabel());
        $this->assertTrue($voucher->isUsable());
        $this->assertNull($voucher->usedOrder);

        $order = Order::create([
            'order_code' => 'OD8001', 'customer_id' => $customer->id, 'barista_id' => $barista->id,
            'table_id' => $table->id, 'reservation_id' => $res->id, 'voucher_id' => $voucher->id,
            'customer_name' => 'Nina', 'order_type' => 'dine_in', 'total_price' => 30000, 'discount' => 5000,
            'payment_method' => 'cashier', 'payment_status' => 'menunggu', 'order_status' => 'baru',
            'payment_expires_at' => now()->addMinutes(15), 'prep_minutes' => 10, 'accepted_at' => now(),
        ]);

        $this->assertSame(35000, $order->subtotal());
        $this->assertSame($customer->id, $order->user->id);
        $this->assertSame($table->id, $order->table->id);
        $this->assertSame($res->id, $order->reservation->id);
        $this->assertSame($voucher->id, $order->voucher->id);
        $this->assertNull($order->stamp);
        $this->assertNull($order->shift);
        $this->assertNotNull($order->etaAt());
        $this->assertStringContainsString('kasir', $order->stageLabel());

        $order->update(['payment_status' => 'lunas', 'paid_at' => now()]);
        foreach (['baru', 'diterima', 'diracik', 'jadi', 'siap', 'selesai', 'dibatalkan'] as $st) {
            $order->order_status = $st;
            $this->assertNotEmpty($order->stageLabel());
            $this->assertNotEmpty($order->customerStageLabel());
            $this->assertNotEmpty($order->stageTone());
            $this->assertNotEmpty($order->customerStageTone());
            $this->assertNotEmpty($order->prepLabel());
        }

        $barista->update(['position' => 'kasir']);
        $this->assertSame('kasir.board', $barista->homeRoute());
        $this->assertCount(0, $barista->shifts);
    }

    public function test_order_service_deducts_ingredients_and_webhook_edge_cases(): void
    {
        Mail::fake();
        config(['services.midtrans.server_key' => 'SB-test-key', 'services.midtrans.client_key' => 'SB-client', 'services.midtrans.production' => false]);

        $customer = Customer::create(['name' => 'Tio', 'email' => 'tio@example.com', 'password' => 'secret123', 'auto_receipt' => true]);
        $product = Product::create(['name' => 'Latte', 'category' => 'Panas', 'price' => 28000, 'stock' => 10]);
        $ing = Ingredient::create(['name' => 'Espresso Bean', 'unit' => 'gram', 'stock' => 500, 'low_stock_threshold' => 100, 'cost_per_unit' => 200]);
        $ing->products()->attach($product->id, ['amount_per_product' => 18]);

        $order = Order::create([
            'order_code' => 'OD8101', 'customer_id' => $customer->id, 'customer_name' => 'Tio',
            'order_type' => 'takeaway', 'total_price' => 28000, 'payment_method' => 'online',
            'payment_status' => 'menunggu', 'order_status' => 'baru', 'payment_expires_at' => now()->addMinutes(15),
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_name' => 'Latte', 'price' => 28000, 'quantity' => 2,
            'ingredient_usage' => [['id' => $ing->id, 'name' => $ing->name, 'unit' => $ing->unit, 'amount' => 36]],
        ]);

        app(OrderService::class)->markPaid($order, 'qris');
        $this->assertEquals(464, (float) $ing->fresh()->stock);
        $this->assertSame(8, $product->fresh()->stock);

        // Webhook: order not found, amount mismatch, expire, deny
        $sigMissing = hash('sha512', 'ODXXXX' . '200' . '28000.00' . 'SB-test-key');
        $this->postJson(route('midtrans.notification'), [
            'order_id' => 'ODXXXX', 'status_code' => '200', 'gross_amount' => '28000.00', 'signature_key' => $sigMissing,
        ])->assertStatus(404);

        $orderExp = Order::create([
            'order_code' => 'OD8102', 'customer_id' => $customer->id, 'customer_name' => 'Tio',
            'order_type' => 'takeaway', 'total_price' => 28000, 'payment_method' => 'online',
            'payment_status' => 'menunggu', 'order_status' => 'baru', 'payment_expires_at' => now()->addMinutes(15),
        ]);
        $sigBadAmt = hash('sha512', 'OD8102' . '200' . '10000.00' . 'SB-test-key');
        $this->postJson(route('midtrans.notification'), [
            'order_id' => 'OD8102', 'status_code' => '200', 'gross_amount' => '10000.00', 'signature_key' => $sigBadAmt,
        ])->assertStatus(422);

        $sigExp = hash('sha512', 'OD8102' . '202' . '28000.00' . 'SB-test-key');
        $this->postJson(route('midtrans.notification'), [
            'order_id' => 'OD8102', 'status_code' => '202', 'gross_amount' => '28000.00',
            'transaction_id' => 'tx-exp', 'transaction_status' => 'expire', 'signature_key' => $sigExp,
        ])->assertOk();
        $this->assertSame('kedaluwarsa', $orderExp->fresh()->payment_status);
    }

    public function test_coffee_matcher_moods_and_product_option_group_relations(): void
    {
        $p1 = Product::create(['name' => 'Americano', 'category' => 'Panas', 'price' => 22000, 'stock' => 10, 'iced' => false, 'caffeine_mg' => 150, 'bitter_level' => 5, 'sweet_level' => 1, 'creamy_level' => 1]);
        $p2 = Product::create(['name' => 'Es Cokelat', 'category' => 'Dingin', 'price' => 26000, 'stock' => 10, 'iced' => true, 'caffeine_mg' => 15, 'bitter_level' => 2, 'sweet_level' => 5, 'creamy_level' => 5]);
        $g = $p1->groups()->create(['name' => 'Ukuran', 'sort' => 0]);
        $g->options()->create(['name' => 'Large', 'extra_price' => 5000, 'sort' => 0]);
        $this->assertSame($p1->id, $g->product->id);

        $matcher = app(CoffeeMatcherService::class);
        foreach (array_keys(CoffeeMatcherService::MOODS) as $mood) {
            foreach (['panas', 'dingin', 'bebas'] as $temp) {
                $res = $matcher->recommend(collect([$p1, $p2]), $mood, $temp, 'rendah', 2);
                $this->assertNotEmpty($res);
            }
        }
        $this->assertIsString(tgl(now()));
    }

    public function test_checkout_validation_and_cashier_dine_in_order(): void
    {
        $customer = Customer::create(['name' => 'Sari', 'email' => 'sari@example.com', 'password' => 'secret123']);
        $table = DiningTable::create(['number' => 3, 'area' => 'Dalam', 'capacity' => 4]);
        $product = Product::create(['name' => 'Latte', 'category' => 'Panas', 'price' => 28000, 'stock' => 10]);

        // Empty cart redirects back to menu
        $this->actingAs($customer, 'customer')->get(route('checkout'))->assertRedirect(route('menu'));

        $customer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1, 'options' => []]);
        $this->actingAs($customer, 'customer')->get(route('checkout'))->assertOk();

        // Store dine-in order paid at cashier
        $this->actingAs($customer, 'customer')->post(route('checkout.store'), [
            'mode' => 'dine',
            'dine' => 'seated',
            'pay' => 'cashier',
            'table_number' => (string) $table->number,
            'name' => 'Sari',
            'wa' => '08123456789',
        ])->assertRedirect(route('pesanan.index'));

        $this->assertDatabaseHas('orders', ['customer_id' => $customer->id, 'payment_method' => 'cashier', 'table_id' => $table->id]);

        // Reservation availability with no matching tables
        $resSvc = app(ReservationService::class);
        $avail = $resSvc->availability(today()->addDay(), 'Teras', 50, today()->addDay()->setTime(12, 0));
        $this->assertFalse($avail['available']);
    }
}
