<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Stamp;
use App\Models\Voucher;
use App\Services\LoyaltyService;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StampCardTest extends TestCase
{
    use RefreshDatabase;

    private Cashier $kasir;
    private Customer $customer;
    private Product $drink;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->kasir = Cashier::where('email', 'ilham@gmail.com')->firstOrFail();
        $this->customer = Customer::create(['name' => 'Sari Wulandari', 'email' => 'sari@test.id', 'wa' => '0812', 'password' => 'rahasia123']);
        $this->drink = Product::where('category', '!=', 'Makanan')->orderByDesc('price')->firstOrFail();
        $this->drink->update(['stock' => 999]);
        Shift::create(['cashier_id' => $this->kasir->id, 'opened_at' => now()->subHour(), 'opening_cash' => 100000]);
        Setting::put(['stamp_min_spend' => '350000', 'stamp_target' => '3']);
    }

    private function as($user, string $guard): static
    {
        $this->app['auth']->forgetGuards();
        return $this->actingAs($user, $guard);
    }

    /** Pesanan yang sudah lunas dan siap diantar, tinggal ditekan "Sudah diambil". */
    private function readyOrder(int $total, string $status = 'siap', string $pay = 'lunas'): Order
    {
        $o = Order::create([
            'order_code' => 'TMP' . uniqid(), 'customer_id' => $this->customer->id, 'customer_name' => 'Sari', 'order_type' => 'takeaway',
            'payment_method' => 'cashier', 'payment_status' => $pay, 'paid_at' => now(), 'payment_expires_at' => now()->addMinutes(15),
            'order_status' => $status, 'total_price' => $total, 'status_changed_at' => now(),
        ]);
        $o->items()->create(['product_id' => $this->drink->id, 'product_name' => $this->drink->name, 'quantity' => 1, 'price' => $total, 'options' => []]);
        $o->update(['order_code' => 'OD' . str_pad((string) $o->id, 4, '0', STR_PAD_LEFT)]);
        return $o;
    }

    private function fillCart(int $qty = 2): void
    {
        $this->customer->cartItems()->delete();
        $this->customer->cartItems()->create(['product_id' => $this->drink->id, 'quantity' => $qty, 'options' => []]);
    }

    private function giveVoucher(array $extra = []): Voucher
    {
        return Voucher::create($extra + ['customer_id' => $this->customer->id, 'code' => 'STAMP-' . strtoupper(uniqid()), 'type' => 'free_drink', 'value' => 0, 'status' => 'aktif', 'expires_at' => now()->addDays(30)]);
    }

    public function test_stamp_given_once_even_on_double_click(): void
    {
        $o = $this->readyOrder(400000);
        $this->as($this->kasir, 'cashier')->post(route('kasir.order.done', $o))->assertRedirect()->assertSessionHas('flash');
        $this->as($this->kasir, 'cashier')->post(route('kasir.order.done', $o))->assertRedirect();
        app(LoyaltyService::class)->award($o->fresh());

        $this->assertSame('selesai', $o->fresh()->order_status);
        $this->assertSame(1, Stamp::where('customer_id', $this->customer->id)->count());
    }

    public function test_no_stamp_under_minimum_unpaid_or_cancelled(): void
    {
        $small = $this->readyOrder(349999);
        app(OrderService::class)->complete($small);
        $this->assertSame('selesai', $small->fresh()->order_status);

        $cancelled = $this->readyOrder(500000, 'dibatalkan', 'dibatalkan');
        app(OrderService::class)->complete($cancelled);
        app(LoyaltyService::class)->award($cancelled->fresh());

        $unpaid = $this->readyOrder(500000, 'selesai', 'menunggu');
        app(LoyaltyService::class)->award($unpaid);

        $this->assertSame(0, Stamp::count());
    }

    public function test_full_card_creates_single_use_voucher(): void
    {
        foreach (range(1, 3) as $i) app(OrderService::class)->complete($this->readyOrder(350000));

        $this->assertSame(3, Stamp::count());
        $v = Voucher::where('customer_id', $this->customer->id)->sole();
        $this->assertSame('free_drink', $v->type);
        $this->assertTrue($v->isUsable());
        $this->assertStringStartsWith('STAMP-', $v->code);
        $this->assertSame(0, Stamp::whereNull('voucher_id')->count());

        $card = app(LoyaltyService::class)->card($this->customer);
        $this->assertSame(0, $card['current']);
        $this->assertCount(1, $card['usable']);

        $this->as($this->customer, 'customer')->get(route('akun'))->assertOk()->assertSee('Kartu stempel')->assertSee($v->code);
    }

    public function test_voucher_at_checkout_lowers_total_and_is_released_on_cancel(): void
    {
        $v = $this->giveVoucher();
        $this->fillCart(2);
        $this->as($this->customer, 'customer')->get(route('checkout'))->assertOk()->assertSee($v->code);

        $this->as($this->customer, 'customer')->post(route('checkout.store'), ['mode' => 'take', 'pay' => 'cashier', 'name' => 'Sari', 'voucher_id' => $v->id])->assertRedirect();
        $o = Order::latest('id')->firstOrFail();
        $this->assertSame($this->drink->price, (int) $o->discount);
        $this->assertSame($this->drink->price, (int) $o->total_price);
        $this->assertSame($o->subtotal(), $this->drink->price * 2);
        $this->assertSame('dipakai', $v->fresh()->status);

        // Item Midtrans tetap berjumlah sama dengan gross_amount.
        $items = $o->items->sum(fn ($i) => $i->price * $i->quantity) - $o->discount;
        $this->assertSame((int) $o->total_price, $items);

        app(OrderService::class)->fail($o, 'dibatalkan');
        $this->assertSame('aktif', $v->fresh()->status);
        $this->assertNull($v->fresh()->used_order_id);
    }

    public function test_voucher_cannot_be_reused_expired_or_used_by_others(): void
    {
        $expired = $this->giveVoucher(['expires_at' => now()->subDay()]);
        $this->fillCart();
        $this->as($this->customer, 'customer')->post(route('checkout.store'), ['mode' => 'take', 'pay' => 'cashier', 'name' => 'Sari', 'voucher_id' => $expired->id])->assertSessionHasErrors('checkout');

        $other = Customer::create(['name' => 'Budi', 'email' => 'budi@test.id', 'wa' => '0813', 'password' => 'rahasia123']);
        $theirs = Voucher::create(['customer_id' => $other->id, 'code' => 'STAMP-BUDI01', 'type' => 'free_drink', 'value' => 0, 'status' => 'aktif', 'expires_at' => now()->addDay()]);
        $this->as($this->customer, 'customer')->post(route('checkout.store'), ['mode' => 'take', 'pay' => 'cashier', 'name' => 'Sari', 'voucher_id' => $theirs->id])->assertSessionHasErrors('checkout');

        $used = $this->giveVoucher(['status' => 'dipakai']);
        $this->as($this->customer, 'customer')->post(route('checkout.store'), ['mode' => 'take', 'pay' => 'cashier', 'name' => 'Sari', 'voucher_id' => $used->id])->assertSessionHasErrors('checkout');

        $this->assertSame(0, Order::count());
    }

    public function test_voucher_covering_everything_marks_order_paid(): void
    {
        $v = $this->giveVoucher();
        $this->fillCart(1);
        $this->as($this->customer, 'customer')->post(route('checkout.store'), ['mode' => 'take', 'pay' => 'online', 'name' => 'Sari', 'voucher_id' => $v->id])->assertRedirect(route('pesanan.index'));
        $o = Order::latest('id')->firstOrFail();
        $this->assertSame(0, (int) $o->total_price);
        $this->assertSame('lunas', $o->payment_status);
        $this->assertSame('Voucher', $o->payment_channel);
    }

    public function test_admin_can_change_rules_and_see_report(): void
    {
        $admin = Admin::firstOrFail();
        $this->as($admin, 'admin')->get(route('admin.loyalty'))->assertOk()->assertSee('Aturan stempel')->assertSee('Voucher terbit');
        $this->as($admin, 'admin')->put(route('admin.loyalty.update'), [
            'stamp_enabled' => '1', 'stamp_min_spend' => '200000', 'stamp_target' => '10', 'stamp_reward' => 'discount', 'stamp_reward_value' => '30000', 'stamp_voucher_days' => '14',
        ])->assertRedirect();
        $l = app(LoyaltyService::class);
        $this->assertSame(200000, $l->minSpend());
        $this->assertSame(10, $l->target());
        $this->assertSame('discount', $l->rewardType());
        $this->assertSame(30000, $l->rewardValue());

        $this->as($this->kasir, 'cashier')->get(route('admin.loyalty'))->assertRedirect();

        // Dimatikan: tidak ada stempel baru.
        $this->as($admin, 'admin')->put(route('admin.loyalty.update'), ['stamp_min_spend' => '200000', 'stamp_target' => '10', 'stamp_reward' => 'free_drink', 'stamp_voucher_days' => '14'])->assertRedirect();
        app(OrderService::class)->complete($this->readyOrder(900000));
        $this->assertSame(0, Stamp::count());
    }
}
