<?php

namespace Tests\Feature;

use App\Mail\ReceiptMail;
use App\Mail\TemporaryPasswordMail;
use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Ingredient;
use App\Models\IngredientStockLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\StaffGroupMember;
use App\Models\Stamp;
use App\Models\StockLog;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class HelpersMailNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_helpers_format_currency_variants_and_dates(): void
    {
        $this->assertSame('Rp 25.000', rp(25000));
        $this->assertSame('Rp 0', rp(null));
        $this->assertSame('Tanpa varian', variant_text(null));
        $this->assertSame('Tanpa varian', variant_text([]));
        $this->assertSame('Large, gula sedikit, tanpa es', variant_text([
            'Ukuran' => 'Large',
            'Gula' => 'Sedikit',
            'Es' => 'Tanpa',
        ]));
        $formatted = tgl('2026-12-24');
        $this->assertStringContainsString('2026', $formatted);
        $this->assertStringContainsString('Desember', $formatted);
    }

    public function test_mailables_and_reset_notification_render_properly(): void
    {
        $customer = Customer::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
        ]);
        $order = Order::create([
            'order_code' => 'OD9001',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => 'takeaway',
            'total_price' => 28000,
            'payment_method' => 'online',
            'payment_status' => 'lunas',
            'order_status' => 'baru',
            'payment_expires_at' => now()->addMinutes(15),
            'paid_at' => now(),
        ]);
        $product = Product::create(['name' => 'Latte', 'category' => 'Panas', 'price' => 28000, 'stock' => 10]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => 'Latte',
            'price' => 28000,
            'quantity' => 1,
            'options' => ['Ukuran' => 'Regular'],
        ]);

        $tmpMail = new TemporaryPasswordMail($customer, 'temp1234');
        $this->assertStringContainsString('Ordino Coffee', $tmpMail->envelope()->subject);
        $this->assertSame('mail.temporary-password', $tmpMail->content()->view);

        $receiptMail = new ReceiptMail($order->load('items', 'cashier'));
        $this->assertStringContainsString('OD9001', $receiptMail->envelope()->subject);
        $this->assertSame('mail.receipt', $receiptMail->content()->view);
        $attachments = $receiptMail->attachments();
        $this->assertCount(1, $attachments);

        Mail::fake();
        Mail::to($customer->email)->send($receiptMail);
        Mail::assertSent(ReceiptMail::class);

        $notif = new ResetPasswordNotification('tok123');
        $this->assertSame(['mail'], $notif->via($customer));
        $mailMsg = $notif->toMail($customer);
        $this->assertStringContainsString('Atur ulang kata sandi', $mailMsg->subject);
        $this->assertStringContainsString('tok123', $mailMsg->actionUrl);
    }

    public function test_auto_cancel_command_and_model_relations(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'a@ordino.test', 'password' => 'secret123']);
        $cashier = Cashier::create(['name' => 'Kasir', 'email' => 'k@ordino.test', 'password' => 'secret123', 'shift' => 'Pagi']);
        $customer = Customer::create(['name' => 'Siti', 'email' => 'siti@example.com', 'password' => 'secret123']);
        $table = DiningTable::create(['number' => 1, 'area' => 'Dalam', 'capacity' => 4]);
        $product = Product::create(['name' => 'Americano', 'category' => 'Panas', 'price' => 22000, 'stock' => 10]);
        $ingredient = Ingredient::create(['name' => 'Biji Kopi', 'unit' => 'gram', 'stock' => 500, 'low_stock_threshold' => 100, 'cost_per_unit' => 250]);
        $ingredient->products()->attach($product->id, ['amount_per_product' => 18]);

        $order = Order::create([
            'order_code' => 'OD9002',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => 'takeaway',
            'total_price' => 22000,
            'payment_method' => 'online',
            'payment_status' => 'menunggu',
            'order_status' => 'baru',
            'payment_expires_at' => now()->subMinutes(5),
        ]);
        $order->items()->create(['product_id' => $product->id, 'product_name' => 'Americano', 'price' => 22000, 'quantity' => 1]);

        $this->artisan('ordino:auto-cancel')->assertExitCode(0);
        $this->assertSame('kedaluwarsa', $order->fresh()->payment_status);

        $stockLog = StockLog::create([
            'product_id' => $product->id,
            'actor_type' => Admin::class,
            'actor_id' => $admin->id,
            'change' => 5,
            'reason' => 'Restok',
        ]);
        $this->assertSame($product->id, $stockLog->product->id);
        $this->assertSame($admin->id, $stockLog->actor->id);

        $ingLog = IngredientStockLog::create([
            'ingredient_id' => $ingredient->id,
            'actor_type' => Admin::class,
            'actor_id' => $admin->id,
            'change' => 100,
            'reason' => 'Restok bahan',
        ]);
        $this->assertSame($ingredient->id, $ingLog->ingredient->id);
        $this->assertSame($admin->id, $ingLog->actor->id);
        $this->assertSame(1, $ingredient->products()->count());
        $this->assertSame(1, $ingredient->stockLogs()->count());
        $this->assertFalse($ingredient->isLow());

        $member = StaffGroupMember::create([
            'cashier_id' => $cashier->id,
            'invited_by' => $admin->id,
        ]);
        $this->assertSame($cashier->id, $member->cashier->id);
        $this->assertSame($admin->id, $member->inviter->id);

        $stamp = Stamp::create([
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'earned_at' => now(),
        ]);
        $this->assertSame($customer->id, $stamp->customer->id);
        $this->assertSame($order->id, $stamp->order->id);

        $user = new User(['name' => 'Legacy', 'email' => 'legacy@example.com', 'password' => 'secret123']);
        $this->assertSame('Legacy', $user->name);
        $this->assertCount(0, $table->reservations);
    }
}
