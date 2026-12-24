<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Stamp;
use App\Models\Voucher;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Stamp card digital.
 * - 1 stempel untuk setiap pesanan yang LUNAS dan SELESAI (kasir menekan "Sudah diambil/diantar")
 *   dengan total bayar (setelah voucher) >= minimal belanja.
 * - Setiap stamp_target stempel otomatis ditukar jadi 1 voucher hadiah sekali pakai.
 * Semua angka diambil dari tabel settings sehingga admin bisa mengubahnya tanpa mengubah kode.
 */
class LoyaltyService
{
    public function enabled(): bool { return Setting::get('stamp_enabled', '1') === '1'; }
    public function minSpend(): int { return max(0, Setting::int('stamp_min_spend', 350000)); }
    public function target(): int { return max(1, Setting::int('stamp_target', 8)); }
    public function rewardType(): string { return Setting::get('stamp_reward', 'free_drink') === 'discount' ? 'discount' : 'free_drink'; }
    public function rewardValue(): int { return max(0, Setting::int('stamp_reward_value', 25000)); }
    public function voucherDays(): int { return max(1, Setting::int('stamp_voucher_days', 30)); }

    public function rewardLabel(): string
    {
        return $this->rewardType() === 'discount' ? 'potongan ' . rp($this->rewardValue()) : 'gratis 1 minuman';
    }

    /** Ringkasan kartu stempel pelanggan untuk halaman Akun dan checkout. */
    public function card(Customer $c): array
    {
        $current = $c->stamps()->whereNull('voucher_id')->count();
        $target = $this->target();
        return [
            'enabled' => $this->enabled(),
            'current' => min($current, $target),
            'target' => $target,
            'left' => max(0, $target - $current),
            'min' => $this->minSpend(),
            'reward' => $this->rewardLabel(),
            'total_stamps' => $c->stamps()->count(),
            'vouchers' => $c->vouchers()->latest()->get(),
            'usable' => $c->vouchers()->usable()->orderBy('expires_at')->get(),
        ];
    }

    /** Apakah total ini mendapat stempel. */
    public function qualifies(int $total): bool
    {
        return $this->enabled() && $total >= $this->minSpend();
    }

    /**
     * Hitung potongan voucher untuk daftar item ([product, price, quantity]).
     * free_drink: harga satu minuman termahal. discount: nominal tetap. Tidak pernah melebihi subtotal.
     */
    public function discountFor(Voucher $v, Collection $lines): int
    {
        $subtotal = (int) $lines->sum(fn ($l) => $l['price'] * $l['quantity']);
        if ($v->type === 'discount') return min($subtotal, (int) $v->value);
        $drink = $lines->filter(fn ($l) => $l['product'] && ! $l['product']->isFood())->max('price');
        return min($subtotal, (int) ($drink ?? 0));
    }

    /**
     * Beri stempel untuk pesanan yang sudah selesai. Aman dipanggil berkali-kali:
     * order_id unik di tabel stamps, jadi klik ganda tidak menambah stempel.
     * Mengembalikan voucher baru kalau kartu penuh, atau null.
     */
    public function award(Order $order): ?Voucher
    {
        if (! $this->enabled() || ! $order->customer_id || ! $order->isPaid() || $order->order_status !== 'selesai') return null;
        if ((int) $order->total_price < $this->minSpend()) return null;

        return DB::transaction(function () use ($order) {
            Customer::whereKey($order->customer_id)->lockForUpdate()->first();
            if (Stamp::where('order_id', $order->id)->exists()) return null;
            try {
                Stamp::create(['customer_id' => $order->customer_id, 'order_id' => $order->id]);
            // @codeCoverageIgnoreStart
            } catch (QueryException $e) {
                return null; // sudah tercatat oleh permintaan lain yang bersamaan
            }
            // @codeCoverageIgnoreEnd
            return $this->redeemFullCard($order->customer_id);
        });
    }

    /** Kalau stempel aktif sudah mencapai target, tukar jadi voucher hadiah. */
    public function redeemFullCard(int $customerId): ?Voucher
    {
        $target = $this->target();
        $open = Stamp::where('customer_id', $customerId)->whereNull('voucher_id')->orderBy('id')->limit($target)->pluck('id');
        if ($open->count() < $target) return null;
        $voucher = Voucher::create([
            'customer_id' => $customerId, 'code' => $this->newCode(), 'type' => $this->rewardType(),
            'value' => $this->rewardType() === 'discount' ? $this->rewardValue() : 0,
            'status' => 'aktif', 'expires_at' => now()->addDays($this->voucherDays())->endOfDay(),
        ]);
        Stamp::whereIn('id', $open)->update(['voucher_id' => $voucher->id]);
        return $voucher;
    }

    /** Kembalikan voucher kalau pesanan yang memakainya batal sebelum dibayar. */
    public function release(Order $order): void
    {
        if (! $order->voucher_id) return;
        Voucher::whereKey($order->voucher_id)->where('used_order_id', $order->id)->where('status', 'dipakai')
            ->update(['status' => 'aktif', 'used_order_id' => null, 'used_at' => null]);
    }

    private function newCode(): string
    {
        do {
            $code = 'STAMP-' . strtoupper(Str::random(6));
        } while (Voucher::where('code', $code)->exists());
        return $code;
    }
}
