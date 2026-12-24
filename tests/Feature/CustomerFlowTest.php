<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cart;
use App\Models\Cashier;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Setting;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomerFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (Setting::DEFAULTS as $k => $v) {
            Setting::firstOrCreate(['key' => $k], ['value' => $v]);
        }
    }

    public function test_cart_menu_match_and_reservation_full_flow(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response(['current' => ['temperature_2m' => 28, 'weather_code' => 1]])]);

        $customer = Customer::create(['name' => 'Andi', 'email' => 'andi@example.com', 'password' => 'secret123']);
        $table = DiningTable::create(['number' => 1, 'area' => 'Dalam', 'capacity' => 4, 'is_reservable' => true]);
        $product = Product::create(['name' => 'Matcha Latte', 'category' => 'Dingin', 'price' => 30000, 'stock' => 2, 'iced' => true]);
        $grp = $product->groups()->create(['name' => 'Ukuran', 'sort' => 0]);
        $grp->options()->create(['name' => 'Regular', 'extra_price' => 0, 'sort' => 0]);
        $grp->options()->create(['name' => 'Large', 'extra_price' => 5000, 'sort' => 1]);

        $this->actingAs($customer, 'customer')->get(route('menu', ['meja' => 1]))->assertOk();
        $this->actingAs($customer, 'customer')->get(route('menu', ['meja' => 999]))->assertOk();
        $this->actingAs($customer, 'customer')->getJson(route('menu.match', ['mood' => 'santai']))->assertOk();
        $this->actingAs($customer, 'customer')->getJson(route('menu.match', ['mood' => 'cuaca']))->assertOk();

        // Add to cart twice, third blocked by stock=2
        $this->actingAs($customer, 'customer')->post(route('cart.store'), ['product_id' => $product->id, 'options' => ['Ukuran' => 'Large']])->assertRedirect(route('menu'));
        $cart = Cart::firstOrFail();
        $this->assertSame(35000, $cart->lineTotal());
        $this->assertSame($customer->id, $cart->customer->id);

        $this->actingAs($customer, 'customer')->patch(route('cart.update', $cart), ['delta' => '1'])->assertRedirect();
        $this->assertSame(2, $cart->fresh()->quantity);
        $this->actingAs($customer, 'customer')->patch(route('cart.update', $cart), ['delta' => '1'])->assertRedirect();
        $this->assertSame(2, $cart->fresh()->quantity);
        $this->actingAs($customer, 'customer')->patch(route('cart.update', $cart), ['delta' => '-1'])->assertRedirect();
        $this->assertSame(1, $cart->fresh()->quantity);
        $this->actingAs($customer, 'customer')->delete(route('cart.destroy', $cart))->assertRedirect();
        $this->assertNull(Cart::find($cart->id));

        // Reservations
        $tomorrow = today()->addDay()->toDateString();
        $this->actingAs($customer, 'customer')->get(route('reservasi.index'))->assertOk();
        $this->actingAs($customer, 'customer')->getJson(route('reservasi.availability', ['date' => today()->subDay()->toDateString(), 'area' => 'Dalam', 'party' => 2]))->assertOk();
        $this->actingAs($customer, 'customer')->getJson(route('reservasi.availability', ['date' => $tomorrow, 'area' => 'Dalam', 'party' => 2, 'time' => '12:00']))->assertOk();

        $this->actingAs($customer, 'customer')->post(route('reservasi.store'), [
            'date' => $tomorrow, 'time' => '12:00', 'area' => 'Dalam', 'party' => 2,
        ])->assertRedirect(route('reservasi.index'));
        $res = Reservation::firstOrFail();
        $this->assertSame('aktif', $res->status);

        $this->actingAs($customer, 'customer')->delete(route('reservasi.cancel', $res))->assertRedirect();
        $this->assertSame('batal', $res->fresh()->status);
        $this->assertNotNull($table->fresh());
    }

    public function test_orders_receipt_email_and_midtrans_webhook(): void
    {
        Mail::fake();
        config(['services.midtrans.server_key' => 'SB-test-key', 'services.midtrans.client_key' => 'SB-client-key', 'services.midtrans.production' => false]);

        $customer = Customer::create(['name' => 'Lia', 'email' => 'lia@example.com', 'password' => 'secret123']);
        $product = Product::create(['name' => 'Americano', 'category' => 'Panas', 'price' => 22000, 'stock' => 10]);
        $order = Order::create([
            'order_code' => 'OD7001',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => 'takeaway',
            'total_price' => 22000,
            'payment_method' => 'online',
            'payment_status' => 'menunggu',
            'order_status' => 'baru',
            'payment_expires_at' => now()->addMinutes(15),
        ]);
        $order->items()->create(['product_id' => $product->id, 'product_name' => 'Americano', 'price' => 22000, 'quantity' => 1]);

        $mt = app(MidtransService::class);
        $this->assertTrue($mt->enabled());

        // Invalid signature rejected
        $this->postJson(route('midtrans.notification'), ['order_id' => 'OD7001', 'status_code' => '200', 'gross_amount' => '22000.00', 'signature_key' => 'bad'])->assertStatus(403);

        // Valid settlement webhook marks paid and ignores duplicate
        $sig = hash('sha512', 'OD7001' . '200' . '22000.00' . 'SB-test-key');
        $payload = [
            'order_id' => 'OD7001', 'status_code' => '200', 'gross_amount' => '22000.00',
            'transaction_id' => 'tx-1', 'transaction_status' => 'settlement',
            'payment_type' => 'qris', 'signature_key' => $sig,
        ];
        $this->postJson(route('midtrans.notification'), $payload)->assertOk()->assertJson(['message' => 'ok']);
        $this->assertSame('lunas', $order->fresh()->payment_status);
        $this->postJson(route('midtrans.notification'), $payload)->assertOk()->assertJson(['message' => 'duplicate ignored']);

        // Order index, status polling, receipt PDF and email
        $this->actingAs($customer, 'customer')->get(route('pesanan.index'))->assertOk();
        $this->actingAs($customer, 'customer')->getJson(route('pesanan.status'))->assertOk();
        $this->actingAs($customer, 'customer')->get(route('pesanan.receipt', $order))->assertOk();
        $this->actingAs($customer, 'customer')->post(route('pesanan.receipt.email', $order))->assertRedirect();

        // Fail order helper
        $order2 = Order::create([
            'order_code' => 'OD7002', 'customer_id' => $customer->id, 'customer_name' => $customer->name,
            'order_type' => 'takeaway', 'total_price' => 22000, 'payment_method' => 'online',
            'payment_status' => 'menunggu', 'order_status' => 'baru', 'payment_expires_at' => now()->addMinutes(15),
        ]);
        app(OrderService::class)->fail($order2, 'gagal');
        $this->assertSame('gagal', $order2->fresh()->payment_status);
    }

    public function test_account_password_auth_and_middleware_guards(): void
    {
        Notification::fake();

        $customer = Customer::create(['name' => 'Rudi', 'email' => 'rudi@example.com', 'password' => 'secret123']);
        $tempCashier = Cashier::create([
            'name' => 'Temp Kasir', 'email' => 'temp@ordino.test', 'password' => 'temp1234',
            'shift' => 'Pagi', 'must_change_password' => true,
        ]);
        $inactive = Customer::create(['name' => 'Nonaktif', 'email' => 'off@example.com', 'password' => 'secret123', 'is_active' => false]);
        Admin::create(['name' => 'Admin', 'email' => 'admin@ordino.test', 'password' => 'secret123']);

        // Account password change (wrong then right)
        $this->actingAs($customer, 'customer')->put(route('akun.password'), [
            'current' => 'wrong', 'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertSessionHasErrors('current');
        $this->actingAs($customer, 'customer')->put(route('akun.password'), [
            'current' => 'secret123', 'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('baru12345', $customer->fresh()->password));

        // ForcePasswordChange redirects temp cashier
        $this->actingAs($tempCashier, 'cashier')->get(route('kasir.board'))->assertRedirect(route('password.change'));
        $this->actingAs($tempCashier, 'cashier')->get(route('password.change'))->assertOk();
        $this->actingAs($tempCashier, 'cashier')->post(route('password.change.save'), [
            'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertRedirect();
        $this->assertFalse($tempCashier->fresh()->must_change_password);

        // Role guard redirects customer away from admin panel
        $this->post(route('logout'));
        $this->actingAs($customer, 'customer')->get(route('admin.dashboard'))->assertRedirect(route('menu'));

        // Guest auth pages and inactive login rejection
        $this->post(route('logout'));
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->get(route('password.request'))->assertOk();
        $this->post(route('login'), ['email' => 'off@example.com', 'password' => 'secret123'])->assertSessionHasErrors('email');
    }
}
