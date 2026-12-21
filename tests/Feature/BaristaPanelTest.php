<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shift;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BaristaPanelTest extends TestCase
{
    use RefreshDatabase;

    private Cashier $kasir;
    private Cashier $barista;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->kasir = Cashier::where('email', 'ilham@gmail.com')->firstOrFail();
        $this->barista = Cashier::where('email', 'barista@gmail.com')->firstOrFail();
        $this->customer = Customer::create(['name' => 'Sari Wulandari', 'email' => 'sari@test.id', 'wa' => '0812', 'password' => 'rahasia123']);
        Shift::create(['cashier_id' => $this->kasir->id, 'opened_at' => now()->subHour(), 'opening_cash' => 100000]);
    }

    /** Ganti akun: lupakan guard lain dulu supaya tidak tertimpa sesi akun sebelumnya. */
    private function as($user, string $guard): static
    {
        $this->app['auth']->forgetGuards();
        return $this->actingAs($user, $guard);
    }

    private function cashierOrder(): Order
    {
        $p = Product::where('category', '!=', 'Makanan')->firstOrFail();
        $o = Order::create([
            'order_code' => 'TMP' . uniqid(), 'customer_id' => $this->customer->id, 'customer_name' => 'Sari', 'order_type' => 'takeaway',
            'payment_method' => 'cashier', 'payment_status' => 'menunggu', 'payment_expires_at' => now()->addMinutes(15),
            'order_status' => 'baru', 'total_price' => $p->price * 2, 'status_changed_at' => now(),
        ]);
        $o->items()->create(['product_id' => $p->id, 'product_name' => $p->name, 'quantity' => 2, 'price' => $p->price, 'options' => []]);
        $o->update(['order_code' => 'OD' . str_pad((string) $o->id, 4, '0', STR_PAD_LEFT)]);
        return $o;
    }

    public function test_kasir_and_barista_have_separate_panels(): void
    {
        $this->assertSame('barista', $this->barista->accessRole());
        $this->assertSame('cashier', $this->kasir->accessRole());

        $this->as($this->barista, 'cashier')->get('/kasir')->assertRedirect(route('barista.board'));
        $this->as($this->barista, 'cashier')->get('/barista')->assertOk()->assertSee('Panel barista')->assertSee('Pesanan masuk');

        $this->as($this->kasir, 'cashier')->get('/barista')->assertRedirect(route('kasir.board'));
        $this->as($this->kasir, 'cashier')->get('/kasir')->assertOk()->assertSee('Sedang diproses')->assertSee('Selesai dari barista');

        $admin = Admin::firstOrFail();
        $this->as($admin, 'admin')->get('/barista')->assertOk();
        $this->as($admin, 'admin')->get('/kasir')->assertOk();

        $this->as($this->customer, 'customer')->get('/barista')->assertRedirect(route('menu'));
    }

    public function test_full_flow_barista_makes_and_kasir_notifies_customer(): void
    {
        $o = $this->cashierOrder();

        // Kasir menerima pembayaran -> masuk antrean barista
        $this->as($this->kasir, 'cashier')->post(route('kasir.order.pay', $o), ['channel' => 'Tunai'])->assertRedirect();
        $this->assertSame('baru', $o->fresh()->order_status);
        $this->as($this->barista, 'cashier')->get('/barista/papan')->assertOk()->assertSee('#' . $o->order_code)->assertSee('Terima pesanan');

        // Kasir tidak bisa lagi memproses pesanan sendiri
        $this->as($this->kasir, 'cashier')->post('/kasir/pesanan/' . $o->id . '/racik')->assertNotFound();

        // Barista menerima dengan estimasi 10 menit
        $this->as($this->barista, 'cashier')->post(route('barista.order.accept', $o), ['minutes' => 10])->assertRedirect();
        $o->refresh();
        $this->assertSame('diterima', $o->order_status);
        $this->assertSame(10, $o->prep_minutes);
        $this->assertSame($this->barista->id, $o->barista_id);

        // Barista mulai proses -> pelanggan melihat sedang dibuat + estimasi + animasi koki
        $this->as($this->barista, 'cashier')->post(route('barista.order.start', $o))->assertRedirect();
        $o->refresh();
        $this->assertSame('diracik', $o->order_status);
        $this->assertNotNull($o->etaAt());
        $this->as($this->kasir, 'cashier')->get('/kasir/papan')->assertSee('Sedang diproses oleh Rizky')->assertSee('Estimasi selesai');
        $this->as($this->customer, 'customer')->get('/pesanan')->assertOk()->assertSee('chef-cook', false)->assertSee('menit lagi')->assertSee('data-eta=', false);

        // Tambah 5 menit
        $this->as($this->barista, 'cashier')->post(route('barista.order.extend', $o));
        $this->assertSame(15, $o->fresh()->prep_minutes);

        // Barista selesai -> ke kasir. Pelanggan BELUM melihat siap.
        $this->as($this->barista, 'cashier')->post(route('barista.order.finish', $o))->assertRedirect();
        $this->assertSame('jadi', $o->fresh()->order_status);
        $status = $this->as($this->customer, 'customer')->getJson('/pesanan/status')->json();
        $this->assertSame('diracik', collect($status)->firstWhere('id', $o->id)['stage']);
        $this->as($this->kasir, 'cashier')->get('/kasir/papan')->assertSee('Kabari pelanggan');
        $this->as($this->barista, 'cashier')->get('/barista/papan')->assertSee('Menunggu kasir');

        // Kasir mengabari pelanggan -> siap
        $this->as($this->kasir, 'cashier')->post(route('kasir.order.notify', $o))->assertRedirect();
        $o->refresh();
        $this->assertSame('siap', $o->order_status);
        $this->assertNotNull($o->customer_notified_at);
        $status = $this->as($this->customer, 'customer')->getJson('/pesanan/status')->json();
        $this->assertSame('siap', collect($status)->firstWhere('id', $o->id)['stage']);
        $this->as($this->customer, 'customer')->get('/pesanan')->assertSee('Ambil di kasir');

        // Diambil
        $this->as($this->kasir, 'cashier')->post(route('kasir.order.done', $o))->assertRedirect();
        $this->assertSame('selesai', $o->fresh()->order_status);
    }

    public function test_barista_cannot_skip_steps_and_unpaid_orders_are_hidden(): void
    {
        $o = $this->cashierOrder();
        // Belum dibayar: tidak tampil dan tidak bisa diterima
        $this->as($this->barista, 'cashier')->get('/barista/papan')->assertDontSee('#' . $o->order_code);
        $this->as($this->barista, 'cashier')->post(route('barista.order.accept', $o));
        $this->assertSame('baru', $o->fresh()->order_status);
        $this->assertNull($o->fresh()->accepted_at);

        $o->update(['payment_status' => 'lunas', 'paid_at' => now()]);
        // Tidak bisa langsung selesai tanpa diterima & diproses
        $this->as($this->barista, 'cashier')->post(route('barista.order.finish', $o));
        $this->assertSame('baru', $o->fresh()->order_status);
        // Kasir tidak bisa mengabari sebelum barista selesai
        $this->as($this->kasir, 'cashier')->post(route('kasir.order.notify', $o));
        $this->assertSame('baru', $o->fresh()->order_status);
    }

    public function test_admin_can_create_barista_and_switch_position(): void
    {
        $admin = Admin::firstOrFail();
        $this->as($admin, 'admin')->post(route('admin.users.store'), [
            'name' => 'Dina Barista', 'email' => 'dina@test.id', 'password' => 'rahasia123', 'role' => 'barista', 'shift' => 'Sore',
        ])->assertRedirect(route('admin.users'));
        $dina = Cashier::where('email', 'dina@test.id')->firstOrFail();
        $this->assertTrue($dina->isBarista());
        $this->as($admin, 'admin')->get(route('admin.users'))->assertSee('Barista');

        $this->as($admin, 'admin')->put(route('admin.users.update', ['type' => 'cashier', 'id' => $dina->id]), [
            'name' => 'Dina', 'email' => 'dina@test.id', 'position' => 'kasir',
        ])->assertRedirect(route('admin.users'));
        $this->assertFalse($dina->fresh()->isBarista());

        // Login barista diarahkan ke panel barista
        $this->post('/keluar');
        $this->post('/masuk', ['email' => 'barista@gmail.com', 'password' => 'barista123'])->assertRedirect(route('barista.board'));
    }
}
