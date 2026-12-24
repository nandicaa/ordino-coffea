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
use App\Models\Stamp;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GreenCoverageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (Setting::DEFAULTS as $k => $v) {
            Setting::firstOrCreate(['key' => $k], ['value' => $v]);
        }
    }

    public function test_remaining_models_and_middleware_branches(): void
    {
        $customer = Customer::create(['name' => 'Maya', 'email' => 'maya@example.com', 'password' => 'secret123']);
        $other = Customer::create(['name' => 'Bima', 'email' => 'bima@example.com', 'password' => 'secret123']);
        $cashier = Cashier::create(['name' => 'Kasir M', 'email' => 'km@ordino.test', 'password' => 'secret123', 'shift' => 'Pagi']);
        $table = DiningTable::create(['number' => 7, 'area' => 'Dalam', 'capacity' => 4]);

        // Cashier helpers
        $this->assertSame('Kasir', $cashier->positionLabel());
        $this->assertNotNull($cashier->baristaOrders());
        $this->assertNotNull($cashier->orders());

        // Reservation helpers
        $res = Reservation::create([
            'code' => 'R7001', 'customer_id' => $customer->id, 'table_id' => $table->id,
            'name' => 'Maya', 'party_size' => 2, 'arrival_at' => now()->subMinutes(30), 'status' => 'aktif',
        ]);
        $this->assertNotNull($res->holdUntil());
        $this->assertSame('Aktif', $res->statusLabel());
        $this->assertSame('ok', $res->statusTone());

        // Auto-cancel marks overdue reservation as tidak_datang
        $r = app(OrderService::class)->autoCancel();
        $this->assertGreaterThanOrEqual(1, $r['reservations']);
        $this->assertSame('tidak_datang', $res->fresh()->status);

        // Stamp voucher relation
        $order = Order::create([
            'order_code' => 'OD9701', 'customer_id' => $customer->id, 'customer_name' => 'Maya',
            'order_type' => 'takeaway', 'total_price' => 25000, 'payment_method' => 'online',
            'payment_status' => 'lunas', 'order_status' => 'selesai', 'paid_at' => now(),
            'payment_expires_at' => now()->addMinutes(15),
        ]);
        $stamp = Stamp::create(['customer_id' => $customer->id, 'order_id' => $order->id]);
        $this->assertNull($stamp->voucher);

        // User::openShift
        $user = new User(['name' => 'Old', 'email' => 'old@example.com', 'password' => 'secret123', 'role' => 'cashier']);
        $user->id = 9999;
        $this->assertNull($user->openShift());

        // EnsureRole JSON 403 and inactive user redirect
        $this->actingAs($customer, 'customer')->getJson(route('admin.dashboard'))->assertStatus(403);
        $this->post(route('logout'));
        $inactive = Customer::create(['name' => 'Off', 'email' => 'off2@example.com', 'password' => 'secret123', 'is_active' => false]);
        $this->actingAs($inactive, 'customer')->get(route('menu'))->assertRedirect(route('login'));
        $this->post(route('logout'));
        $this->actingAs($inactive, 'customer')->get(route('akun'))->assertRedirect(route('login'));

        // AccountController duplicate email & remove_photo
        Storage::fake('public');
        $this->actingAs($customer, 'customer')->put(route('akun.update'), [
            'name' => 'Maya', 'email' => $other->email,
        ])->assertSessionHasErrors('email');

        $this->actingAs($customer, 'customer')->put(route('akun.update'), [
            'name' => 'Maya', 'email' => $customer->email,
            'photo' => UploadedFile::fake()->image('me.jpg', 200, 200),
        ])->assertRedirect();
        $this->actingAs($customer, 'customer')->put(route('akun.update'), [
            'name' => 'Maya', 'email' => $customer->email, 'remove_photo' => '1',
        ])->assertRedirect();
        $this->assertNull($customer->fresh()->photo);
    }

    public function test_checkout_all_modes_and_payment_controller_branches(): void
    {
        $customer = Customer::create(['name' => 'Eka', 'email' => 'eka@example.com', 'password' => 'secret123']);
        $table = DiningTable::create(['number' => 8, 'area' => 'Dalam', 'capacity' => 4, 'is_reservable' => true]);
        $product = Product::create(['name' => 'Americano', 'category' => 'Panas', 'price' => 22000, 'stock' => 20]);

        // Takeaway online order
        $customer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1, 'options' => []]);
        $this->actingAs($customer, 'customer')->post(route('checkout.store'), [
            'mode' => 'take', 'pay' => 'online', 'name' => 'Eka', 'wa' => '08123',
        ])->assertRedirect();

        $order = Order::where('customer_id', $customer->id)->latest('id')->firstOrFail();

        // PaymentController::pay when disabled
        config(['services.midtrans.server_key' => '']);
        $this->actingAs($customer, 'customer')->get(route('pesanan.pay', $order))->assertRedirect(route('pesanan.index'));

        // PaymentController::pay with fake snap_token already set
        config(['services.midtrans.server_key' => 'SB-fake', 'services.midtrans.client_key' => 'SB-client']);
        $order->update(['snap_token' => 'fake-snap-token']);
        $this->actingAs($customer, 'customer')->get(route('pesanan.pay', $order))->assertOk();

        // PaymentController::pay when snapToken throws
        $orderNoTok = Order::create([
            'order_code' => 'OD9702', 'customer_id' => $customer->id, 'customer_name' => 'Eka',
            'order_type' => 'takeaway', 'total_price' => 22000, 'payment_method' => 'online',
            'payment_status' => 'menunggu', 'order_status' => 'baru', 'payment_expires_at' => now()->addMinutes(15),
        ]);
        $this->mock(MidtransService::class, function ($mock) {
            $mock->shouldReceive('enabled')->andReturn(true);
            $mock->shouldReceive('snapToken')->andThrow(new \RuntimeException('boom'));
        });
        $this->actingAs($customer, 'customer')->get(route('pesanan.pay', $orderNoTok))->assertRedirect(route('pesanan.index'));

        // PaymentController::pay when already paid redirects
        $order->update(['payment_status' => 'lunas', 'paid_at' => now()]);
        $this->actingAs($customer, 'customer')->get(route('pesanan.pay', $order))->assertRedirect(route('pesanan.index'));

        // Checkout dine walkin
        $customer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1, 'options' => []]);
        $this->actingAs($customer, 'customer')->post(route('checkout.store'), [
            'mode' => 'dine', 'dine' => 'walkin', 'eta' => '15', 'pay' => 'cashier', 'name' => 'Eka', 'wa' => '08123',
        ])->assertRedirect(route('pesanan.index'));

        // Checkout dine existing reservation
        $res = Reservation::create([
            'code' => 'R8001', 'customer_id' => $customer->id, 'table_id' => $table->id,
            'name' => 'Eka', 'party_size' => 2, 'arrival_at' => now()->addHours(2), 'status' => 'aktif',
        ]);
        $customer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1, 'options' => []]);
        $this->actingAs($customer, 'customer')->post(route('checkout.store'), [
            'mode' => 'dine', 'dine' => 'existing', 'reservation_id' => $res->id, 'pay' => 'cashier', 'name' => 'Eka', 'wa' => '08123',
        ])->assertRedirect(route('pesanan.index'));

        // Checkout dine new reservation
        $customer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1, 'options' => []]);
        $this->actingAs($customer, 'customer')->post(route('checkout.store'), [
            'mode' => 'dine', 'dine' => 'new', 'res_date' => today()->addDay()->toDateString(),
            'res_time' => '15:00', 'res_area' => 'Dalam', 'res_party' => 2, 'pay' => 'cashier', 'name' => 'Eka', 'wa' => '08123',
        ])->assertRedirect(route('pesanan.index'));
    }
}
