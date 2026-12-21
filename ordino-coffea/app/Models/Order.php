<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['arrival_at' => 'datetime', 'payment_expires_at' => 'datetime', 'paid_at' => 'datetime', 'status_changed_at' => 'datetime', 'estimated_ready_at' => 'datetime', 'receipt_emailed_at' => 'datetime', 'total_price' => 'integer'];

    public function items() { return $this->hasMany(OrderItem::class); }
    public function customer() { return $this->belongsTo(Customer::class, 'customer_id'); }
    public function user() { return $this->belongsTo(Customer::class, 'customer_id'); }
    public function cashier() { return $this->belongsTo(Cashier::class, 'cashier_id'); }
    public function table() { return $this->belongsTo(DiningTable::class, 'table_id'); }
    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function shift() { return $this->belongsTo(Shift::class); }

    public function isPaid(): bool { return $this->payment_status === 'lunas'; }

    /** Tahap gabungan untuk tampilan pelanggan, pembayaran menunggu atau tahap dapur aktif. */
    public function stage(): string
    {
        if ($this->order_status === 'dibatalkan') return 'dibatalkan';
        return $this->isPaid() ? $this->order_status : 'menunggu';
    }

    public function stageLabel(): string
    {
        return match ($this->stage()) {
            'menunggu' => $this->payment_method === 'cashier' ? 'Menunggu bayar di kasir' : 'Menunggu bayar',
            'baru' => 'Menunggu barista', 'diterima' => 'Diterima barista', 'diracik' => 'Sedang diracik',
            'barista_selesai' => 'Menunggu konfirmasi kasir', 'siap' => 'Siap', 'selesai' => 'Selesai',
            'dibatalkan' => $this->payment_status === 'kedaluwarsa' ? 'Dibatalkan, waktu bayar habis' : 'Dibatalkan',
        };
    }

    public function stageTone(): string
    {
        return ['menunggu' => 'car', 'baru' => 'ok', 'diterima' => 'car', 'diracik' => 'car', 'barista_selesai' => 'car', 'siap' => 'ok', 'selesai' => 'mu', 'dibatalkan' => 'err'][$this->stage()];
    }

    public function howText(): string
    {
        if ($this->order_type === 'takeaway') return 'Bawa pulang, ambil di kasir';
        if ($this->reservation_id) return 'Makan di tempat, reservasi meja ' . $this->table_number . ($this->arrival_at ? ', tiba ' . $this->arrival_at->format('H.i') : '');
        if ($this->table_number) return 'Makan di tempat, meja ' . $this->table_number . ', dipesan dari meja';
        return 'Makan di tempat, tanpa reservasi' . ($this->arrival_at ? ', tiba sekitar ' . $this->arrival_at->format('H.i') : '');
    }
}
