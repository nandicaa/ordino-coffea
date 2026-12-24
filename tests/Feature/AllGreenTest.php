<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class AllGreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (Setting::DEFAULTS as $k => $v) {
            Setting::firstOrCreate(['key' => $k], ['value' => $v]);
        }
    }

    public function test_product_order_payment_auth_and_order_service_full_branches(): void
    {
        Mail::fake();
        Notification::fake();
        config(['services.midtrans.server_key' => 'SB-test-key', 'services.midtrans.client_key' => 'SB-client', 'services.midtrans.production' => false]);

        $customer = Customer::create(['name' => 'Gina', 'email' => 'gina@example.com', 'password' => 'secret123']);
        $product = Product::create(['name' => 'Mocha', 'category' => 'Panas', 'price' => 30000, 'stock' => 10]);
        $grp = $product->groups()->create(['name' => 'Ukuran', 'is_active' => true, 'sort' => 0]);
        $grp->options()->create(['name' => 'Regular', 'extra_price' => 0, 'sort' => 0]);
        $this->assertCount(1, $product->activeGroups()->get());

        $order = Order::create([
            'order_code' => 'OD9951', 'customer_id' => $customer->id, 'customer_name' => 'Gina',
            'order_type' => 'takeaway', 'total_price' => 30000, 'payment_method' => 'online',
            'payment_status' => 'menunggu', 'order_status' => 'baru', 'payment_expires_at' => now()->addMinutes(15),
        ]);
        $this->assertSame($customer->id, $order->customer->id);

        // PaymentController::notification deny branch
        $sigDeny = hash('sha512', 'OD9951' . '202' . '30000.00' . 'SB-test-key');
        $this->postJson(route('midtrans.notification'), [
            'order_id' => 'OD9951', 'status_code' => '202', 'gross_amount' => '30000.00',
            'transaction_id' => 'tx-deny', 'transaction_status' => 'deny', 'signature_key' => $sigDeny,
        ])->assertOk();
        $this->assertSame('gagal', $order->fresh()->payment_status);

        // OrderService::createFromCart with insufficient ingredient stock
        $ing = Ingredient::create(['name' => 'Cokelat Bubuk', 'unit' => 'gram', 'stock' => 5, 'low_stock_threshold' => 10, 'cost_per_unit' => 100]);
        $ing->products()->attach($product->id, ['amount_per_product' => 20]);
        $customer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1, 'options' => []]);
        $this->expectException(RuntimeException::class);
        app(OrderService::class)->createFromCart($customer, ['order_type' => 'takeaway', 'dine_how' => null], 'online', 'Gina', '081', null);
    }

    public function test_auth_duplicate_email_reset_and_order_service_recipe_and_weather(): void
    {
        Notification::fake();
        $customer = Customer::create(['name' => 'Hani', 'email' => 'hani@example.com', 'password' => 'secret123']);

        // Register duplicate email
        $this->post(route('register'), [
            'name' => 'Hani 2', 'email' => 'hani@example.com', 'password' => 'secret1234',
        ])->assertSessionHasErrors('email');

        // Forgot password unknown email
        $this->post(route('password.email'), ['email' => 'tidakada@example.com'])->assertSessionHasErrors('email');

        // Forgot password with non-log/array mailer sends reset link
        config(['mail.default' => 'smtp']);
        $this->post(route('password.email'), ['email' => 'hani@example.com'])->assertSessionHas('status');

        // OrderService::createFromCart deducts ingredient cost snapshot when stock is sufficient
        $product = Product::create(['name' => 'Kopi Tubruk', 'category' => 'Panas', 'price' => 18000, 'stock' => 10]);
        $ing = Ingredient::create(['name' => 'Kopi Bubuk', 'unit' => 'gram', 'stock' => 500, 'low_stock_threshold' => 50, 'cost_per_unit' => 150]);
        $ing->products()->attach($product->id, ['amount_per_product' => 15]);
        $customer->cartItems()->create(['product_id' => $product->id, 'quantity' => 2, 'options' => []]);
        $order = app(OrderService::class)->createFromCart($customer, ['order_type' => 'takeaway', 'dine_how' => null], 'cashier', 'Hani', '081', null);
        $this->assertEquals(2250, (int) $order->items()->first()->ingredient_cost);

        // OrderService::emailReceipt exception handling branch
        Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp down'));
        $this->assertFalse(app(OrderService::class)->emailReceipt($order, 'hani@example.com'));

        // WeatherService label fallback + reason variations
        $ws = app(WeatherService::class);
        $bitter = Product::create(['name' => 'Espresso', 'category' => 'Panas', 'price' => 18000, 'stock' => 10, 'iced' => false, 'bitter_level' => 5]);
        $sweet = Product::create(['name' => 'Caramel', 'category' => 'Dingin', 'price' => 30000, 'stock' => 10, 'iced' => true, 'sweet_level' => 5]);
        $this->assertStringContainsString('tegas', $ws->reason($bitter, ['key' => 'hujan', 'label' => 'Hujan', 'temp' => 22]));
        $this->assertStringContainsString('Manisnya', $ws->reason($sweet, ['key' => 'panas', 'label' => 'Panas', 'temp' => 34]));
    }

    public function test_ensure_role_unauthenticated_and_midtrans_signature(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        config(['services.midtrans.server_key' => 'SB-sig-key']);
        $mt = app(MidtransService::class);
        $sig = hash('sha512', 'OD1' . '200' . '10000.00' . 'SB-sig-key');
        $this->assertTrue($mt->validSignature(['order_id' => 'OD1', 'status_code' => '200', 'gross_amount' => '10000.00', 'signature_key' => $sig]));
        $this->assertFalse($mt->validSignature(['order_id' => 'OD1', 'status_code' => '200', 'gross_amount' => '10000.00', 'signature_key' => 'wrong']));
    }
}
