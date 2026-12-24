<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasirOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_shift_open_show_pdf_and_close_flow(): void
    {
        $cashier = Cashier::create([
            'name' => 'Ilham Kasir',
            'email' => 'kasir@ordino.test',
            'password' => 'secret123',
            'shift' => 'Pagi',
        ]);

        $this->actingAs($cashier, 'cashier')->post(route('kasir.shift.open'), ['cash' => 100000])->assertRedirect(route('kasir.board'));
        $shift = Shift::where('cashier_id', $cashier->id)->firstOrFail();

        Order::create([
            'order_code' => 'OD6001',
            'cashier_id' => $cashier->id,
            'customer_name' => 'Tamu',
            'order_type' => 'takeaway',
            'total_price' => 25000,
            'payment_method' => 'cashier',
            'payment_channel' => 'Tunai',
            'payment_status' => 'lunas',
            'order_status' => 'selesai',
            'payment_expires_at' => now()->addMinutes(15),
            'paid_at' => now(),
        ]);

        $this->actingAs($cashier, 'cashier')->get(route('kasir.shift'))->assertOk();
        $pdf = $this->actingAs($cashier, 'cashier')->get(route('kasir.shift.pdf', $shift));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));

        // Diff without note fails validation
        $this->actingAs($cashier, 'cashier')->post(route('kasir.shift.close'), ['counted' => 120000, 'note' => ''])->assertSessionHasErrors('note');

        // Expected cash in shift summary is 100000 (cash order had no shift_id/paid_at matching) or supply note
        $this->actingAs($cashier, 'cashier')->post(route('kasir.shift.close'), ['counted' => 100000])->assertRedirect(route('login'));
        $this->assertNotNull($shift->fresh()->closed_at);
    }

    public function test_cashier_and_admin_stock_management(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'a@ordino.test', 'password' => 'secret123']);
        $cashier = Cashier::create(['name' => 'Kasir', 'email' => 'k@ordino.test', 'password' => 'secret123', 'shift' => 'Pagi']);
        $product = Product::create(['name' => 'Cappuccino', 'category' => 'Panas', 'price' => 28000, 'stock' => 5]);

        $this->actingAs($cashier, 'cashier')->get(route('kasir.stok'))->assertOk();
        $this->actingAs($cashier, 'cashier')->get(route('kasir.stok', ['menu' => $product->id]))->assertOk();
        $this->actingAs($cashier, 'cashier')->post(route('kasir.stok.add', $product), ['n' => 10])->assertRedirect();
        $this->assertSame(15, $product->fresh()->stock);

        $this->actingAs($admin, 'admin')->get(route('admin.stok'))->assertOk();
        $this->actingAs($admin, 'admin')->post(route('admin.stok.threshold', $product), ['low' => 7])->assertRedirect();
        $this->assertSame(7, $product->fresh()->low_stock_threshold);
    }

    public function test_cashier_table_arrive_walkin_and_free(): void
    {
        $cashier = Cashier::create(['name' => 'Kasir', 'email' => 'k@ordino.test', 'password' => 'secret123', 'shift' => 'Pagi']);
        $customer = Customer::create(['name' => 'Tomi', 'email' => 'tomi@example.com', 'password' => 'secret123']);
        $t1 = DiningTable::create(['number' => 1, 'area' => 'Dalam', 'capacity' => 4]);
        $t2 = DiningTable::create(['number' => 2, 'area' => 'Teras', 'capacity' => 2]);
        $res = Reservation::create([
            'code' => 'R2001', 'customer_id' => $customer->id, 'table_id' => $t1->id,
            'name' => 'Tomi', 'party_size' => 2, 'arrival_at' => now()->addMinutes(30), 'status' => 'aktif',
        ]);

        $this->actingAs($cashier, 'cashier')->get(route('kasir.meja'))->assertOk();

        // Walk-in blocked on reserved table
        $this->actingAs($cashier, 'cashier')->post(route('kasir.meja.walkin', $t1), ['name' => 'Tamu'])->assertRedirect();
        $this->assertNull($t1->fresh()->occupied_at);

        // Arrive seats reservation
        $this->actingAs($cashier, 'cashier')->post(route('kasir.meja.arrive', $res))->assertRedirect();
        $this->assertSame('datang', $res->fresh()->status);
        $this->assertNotNull($t1->fresh()->occupied_at);

        // Calling arrive again does nothing
        $this->actingAs($cashier, 'cashier')->post(route('kasir.meja.arrive', $res))->assertRedirect();

        // Walk-in succeeds on free table and free clears it
        $this->actingAs($cashier, 'cashier')->post(route('kasir.meja.walkin', $t2), ['name' => 'Raka'])->assertRedirect();
        $this->assertSame('Raka', $t2->fresh()->occupied_name);
        $this->actingAs($cashier, 'cashier')->post(route('kasir.meja.free', $t2))->assertRedirect();
        $this->assertNull($t2->fresh()->occupied_at);
    }
}
