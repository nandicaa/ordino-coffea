<?php

namespace App\Services;

use App\Mail\ReceiptMail;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\IngredientStockLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Voucher;
use App\Models\StockLog;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class OrderService
{
    public const PAY_MINUTES = 15;

    /**
     * Buat pesanan dari keranjang. $place berisi order_type, dine_how, table_id, table_number, reservation_id, arrival_at.
     * Melempar RuntimeException dengan pesan untuk pelanggan kalau stok tidak cukup.
     */
    public function createFromCart(Customer $user, array $place, string $payMethod, string $name, ?string $wa, ?string $note, ?int $voucherId = null): Order
    {
        return DB::transaction(function () use ($user, $place, $payMethod, $name, $wa, $note, $voucherId) {
            $cart = $user->cartItems()->with('product.groups.options')->get();
            if ($cart->isEmpty()) throw new RuntimeException('Keranjangmu kosong.');
            $need = [];
            foreach ($cart as $c) {
                $p = $c->product;
                if (! $p || $p->trashed() || ! $p->is_visible) throw new RuntimeException("Menu {$p?->name} sudah tidak tersedia. Hapus dari keranjang.");
                $need[$p->id] = ($need[$p->id] ?? 0) + $c->quantity;
            }
            foreach (Product::with('ingredients')->whereIn('id', array_keys($need))->get() as $p) {
                if ($p->stock < $need[$p->id]) throw new RuntimeException("Stok {$p->name} tinggal {$p->stock}. Kurangi jumlahnya atau hapus dari keranjang.");
                foreach ($p->ingredients as $ingredient) {
                    $required = round((float) $ingredient->pivot->amount_per_product * $need[$p->id], 3);
                    if ((float) $ingredient->stock < $required) {
                        throw new RuntimeException("Stok bahan {$ingredient->name} tidak cukup untuk {$p->name}.");
                    }
                }
            }
            $now = now();
            $arrival = $place['arrival_at'] ?? null;
            $base = $payMethod === 'cashier' && $arrival && $arrival->gt($now) ? $arrival : $now;
            $order = Order::create(array_merge($place, [
                'customer_id' => $user->id, 'order_code' => 'TMP' . uniqid(), 'customer_name' => $name, 'wa' => $wa, 'note' => $note,
                'payment_method' => $payMethod, 'payment_status' => 'menunggu', 'payment_expires_at' => $base->copy()->addMinutes(self::PAY_MINUTES),
                'order_status' => 'baru', 'total_price' => 0, 'status_changed_at' => $now,
            ]));
            $total = 0;
            foreach ($cart as $c) {
                $opts = $c->product->normalizeOptions($c->options ?? []);
                $price = $c->product->unitPrice($opts);
                $ingredientUsage = [];
                $ingredientCost = 0;
                foreach ($c->product->ingredients as $ingredient) {
                    $amount = (float) $ingredient->pivot->amount_per_product;
                    $ingredientUsage[] = ['id' => $ingredient->id, 'amount' => round($amount * $c->quantity, 3)];
                    $ingredientCost += $amount * $ingredient->cost_per_unit;
                }
                $order->items()->create([
                    'product_id' => $c->product_id, 'product_name' => $c->product->name, 'quantity' => $c->quantity,
                    'price' => $price, 'options' => $opts, 'notes' => $c->notes,
                    'ingredient_cost' => (int) round($ingredientCost), 'ingredient_usage' => $ingredientUsage,
                ]);
                $total += $price * $c->quantity;
            }
            $discount = 0;
            $voucher = null;
            if ($voucherId) {
                $voucher = Voucher::whereKey($voucherId)->where('customer_id', $user->id)->lockForUpdate()->first();
                if (! $voucher || ! $voucher->isUsable()) throw new RuntimeException('Voucher itu sudah tidak bisa dipakai. Pilih voucher lain atau lanjut tanpa voucher.');
                $lines = $cart->map(fn ($c) => ['product' => $c->product, 'price' => $c->product->unitPrice($c->product->normalizeOptions($c->options ?? [])), 'quantity' => $c->quantity]);
                $discount = app(LoyaltyService::class)->discountFor($voucher, $lines);
                if ($discount <= 0) throw new RuntimeException('Voucher gratis minuman hanya berlaku kalau ada minuman di pesanan.');
                $voucher->update(['status' => 'dipakai', 'used_order_id' => $order->id, 'used_at' => $now]);
            }
            $order->update(['total_price' => max(0, $total - $discount), 'discount' => $discount, 'voucher_id' => $voucher?->id, 'order_code' => 'OD' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) . '-' . $now->format('ymdHis')]);
            $user->cartItems()->delete();
            return $order->fresh('items');
        });
    }

    /** Tandai lunas sekali saja: kurangi stok, catat riwayat, masukkan ke shift, kirim struk kalau diminta. */
    public function markPaid(Order $order, string $channel, ?Authenticatable $cashier = null): bool
    {
        $done = DB::transaction(function () use ($order, $channel, $cashier) {
            $o = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($o->payment_status !== 'menunggu') return false;
            $isCashier = $cashier && $cashier->isCashier();
            $shift = $isCashier ? $cashier->openShift() : Shift::whereNull('closed_at')->latest('opened_at')->first();
            $o->update(['payment_status' => 'lunas', 'payment_channel' => $channel, 'paid_at' => now(), 'order_status' => 'baru', 'status_changed_at' => now(), 'cashier_id' => $isCashier ? $cashier->id : null, 'shift_id' => $shift?->id]);
            foreach ($o->items as $it) {
                $p = Product::withTrashed()->whereKey($it->product_id)->lockForUpdate()->first();
                $p->update(['stock' => max(0, $p->stock - $it->quantity)]);
                StockLog::create(['product_id' => $p->id, 'actor_type' => $cashier ? $cashier::class : null, 'actor_id' => $cashier?->id, 'change' => -$it->quantity, 'reason' => "Pesanan #{$o->order_code} lunas"]);
                foreach ($it->ingredient_usage ?? [] as $usage) {
                    $ingredient = Ingredient::whereKey($usage['id'])->lockForUpdate()->first();
                    if (! $ingredient) continue;
                    $amount = round((float) $usage['amount'], 3);
                    $ingredient->decrement('stock', $amount);
                    IngredientStockLog::create([
                        'ingredient_id' => $ingredient->id, 'actor_type' => $cashier ? $cashier::class : null,
                        'actor_id' => $cashier?->id, 'change' => -$amount, 'reason' => "Pesanan #{$o->order_code} lunas",
                    ]);
                }
            }
            return true;
        });
        if ($done) {
            $order->refresh();
            if ($order->user && $order->user->auto_receipt) $this->emailReceipt($order);
        }
        return $done;
    }

    public function emailReceipt(Order $order, ?string $to = null): bool
    {
        $to ??= $order->user?->email;
        if (! $to) return false;
        try {
            Mail::to($to)->send(new ReceiptMail($order));
            $order->update(['receipt_emailed_at' => now()]);
            return true;
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim struk', ['order' => $order->order_code, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public function advance(Order $order, string $from, string $to, array $extra = []): bool
    {
        return Order::whereKey($order->id)->where('payment_status', 'lunas')->where('order_status', $from)
            ->update(['order_status' => $to, 'status_changed_at' => now()] + $extra) === 1;
    }

    /** Estimasi awal lama pembuatan (menit): 3 menit persiapan + 2 menit per minuman + 3 menit per makanan, maksimal 45 menit. */
    public function estimateMinutes(Order $order): int
    {
        $order->loadMissing('items.product');
        $m = 3;
        foreach ($order->items as $it) {
            $m += $it->quantity * ($it->product && $it->product->isFood() ? 3 : 2);
        }
        return max(3, min(45, $m));
    }

    /* ---------- alur barista ---------- */

    /** Barista menerima pesanan dan menentukan estimasi waktu. */
    public function accept(Order $order, Authenticatable $barista, ?int $minutes = null): bool
    {
        $minutes = max(1, min(90, $minutes ?: $this->estimateMinutes($order)));
        return $this->advance($order, 'baru', 'diterima', ['accepted_at' => now(), 'barista_id' => $barista->isCashier() ? $barista->id : null, 'prep_minutes' => $minutes]);
    }

    /** Barista mulai membuat pesanan. Estimasi dihitung mulai saat ini. */
    public function startPrep(Order $order, Authenticatable $barista): bool
    {
        $extra = ['prep_started_at' => now()];
        if ($barista->isCashier()) $extra['barista_id'] = $barista->id;
        if (! $order->prep_minutes) $extra['prep_minutes'] = $this->estimateMinutes($order);
        return $this->advance($order, 'diterima', 'diracik', $extra);
    }

    /** Barista menambah estimasi waktu bila pembuatan butuh lebih lama. */
    public function extendPrep(Order $order, int $minutes = 5): bool
    {
        $current = $order->prep_minutes ?: $this->estimateMinutes($order);
        return Order::whereKey($order->id)->whereIn('order_status', ['diterima', 'diracik'])
            ->update(['prep_minutes' => min(120, $current + $minutes)]) === 1;
    }

    /** Barista selesai membuat. Pesanan pindah ke kasir, pelanggan belum dikabari. */
    public function finishPrep(Order $order): bool
    {
        return $this->advance($order, 'diracik', 'jadi', ['barista_done_at' => now()]);
    }

    /** Kasir mengabari pelanggan bahwa pesanan siap diambil atau diantar. */
    public function notifyCustomer(Order $order): bool
    {
        return $this->advance($order, 'jadi', 'siap', ['customer_notified_at' => now()]);
    }

    public function fail(Order $order, string $paymentStatus): void
    {
        $changed = Order::whereKey($order->id)->where('payment_status', 'menunggu')
            ->update(['payment_status' => $paymentStatus, 'order_status' => 'dibatalkan', 'status_changed_at' => now()]);
        if ($changed) app(LoyaltyService::class)->release($order->fresh()); // voucher bisa dipakai lagi
    }

    /** Kasir menandai pesanan sudah diambil/diantar. Stempel diberikan di sini (sekali per pesanan). */
    public function complete(Order $order): array
    {
        if (! $this->advance($order, 'siap', 'selesai')) return ['done' => false, 'stamp' => false, 'voucher' => null];
        $fresh = $order->fresh();
        $loyalty = app(LoyaltyService::class);
        $voucher = $loyalty->award($fresh);
        return ['done' => true, 'stamp' => $fresh->stamp()->exists(), 'voucher' => $voucher];
    }

    /** Dijalankan cron tiap menit: batalkan pembayaran lewat 15 menit dan reservasi yang tidak datang. */
    public function autoCancel(): array
    {
        $now = now();
        $orders = 0;
        Order::where('payment_status', 'menunggu')->where('payment_expires_at', '<', $now)->each(function (Order $o) use (&$orders) {
            $this->fail($o, $o->payment_method === 'online' ? 'kedaluwarsa' : 'gagal');
            $orders++;
        });
        $res = Reservation::where('status', 'aktif')->where('arrival_at', '<', $now->copy()->subMinutes(Setting::int('hold_minutes', 15)))->update(['status' => 'tidak_datang']);
        return ['orders' => $orders, 'reservations' => $res];
    }
}
