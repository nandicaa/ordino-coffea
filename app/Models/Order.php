<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['arrival_at' => 'datetime', 'payment_expires_at' => 'datetime', 'paid_at' => 'datetime', 'status_changed_at' => 'datetime', 'receipt_emailed_at' => 'datetime', 'accepted_at' => 'datetime', 'prep_started_at' => 'datetime', 'barista_done_at' => 'datetime', 'customer_notified_at' => 'datetime', 'prep_minutes' => 'integer', 'total_price' => 'integer', 'discount' => 'integer'];

    public function items() { return $this->hasMany(OrderItem::class); }
    public function customer() { return $this->belongsTo(Customer::class, 'customer_id'); }
    public function user() { return $this->belongsTo(Customer::class, 'customer_id'); }
    public function cashier() { return $this->belongsTo(Cashier::class, 'cashier_id'); }
    public function voucher() { return $this->belongsTo(Voucher::class); }
    public function stamp() { return $this->hasOne(Stamp::class); }
    public function subtotal(): int { return (int) $this->total_price + (int) $this->discount; }
    public function barista() { return $this->belongsTo(Cashier::class, 'barista_id'); }
    public function table() { return $this->belongsTo(DiningTable::class, 'table_id'); }
    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function shift() { return $this->belongsTo(Shift::class); }

    public function isPaid(): bool { return $this->payment_status === 'lunas'; }

    /** Tahap untuk staf: menunggu, baru, diterima, diracik, jadi, siap, selesai, dibatalkan. */
    public function stage(): string
    {
        if ($this->order_status === 'dibatalkan') return 'dibatalkan';
        return $this->isPaid() ? $this->order_status : 'menunggu';
    }

    /**
     * Tahap yang dilihat pelanggan. "jadi" (barista selesai, belum dikabari kasir) tetap tampil sebagai "diracik":
     * pelanggan baru melihat "siap" setelah kasir memberi update.
     */
    public function customerStage(): string
    {
        $s = $this->stage();
        return $s === 'jadi' ? 'diracik' : $s;
    }

    public function stageLabel(): string
    {
        return match ($this->stage()) {
            'menunggu' => $this->payment_method === 'cashier' ? 'Menunggu bayar di kasir' : 'Menunggu bayar',
            'baru' => 'Menunggu diterima barista', 'diterima' => 'Diterima barista', 'diracik' => 'Sedang dibuat',
            'jadi' => 'Selesai dibuat barista', 'siap' => 'Siap, pelanggan dikabari', 'selesai' => 'Selesai',
            'dibatalkan' => $this->payment_status === 'kedaluwarsa' ? 'Dibatalkan, waktu bayar habis' : 'Dibatalkan',
            default => ucfirst($this->stage()),
        };
    }

    public function customerStageLabel(): string
    {
        return match ($this->customerStage()) {
            'baru' => 'Dibayar, menunggu barista', 'diterima' => 'Diterima barista', 'diracik' => 'Sedang dibuat',
            'siap' => 'Siap', default => $this->stageLabel(),
        };
    }

    public function stageTone(): string
    {
        return ['menunggu' => 'car', 'baru' => 'ok', 'diterima' => 'car', 'diracik' => 'car', 'jadi' => 'ok', 'siap' => 'ok', 'selesai' => 'mu', 'dibatalkan' => 'err'][$this->stage()] ?? 'mu';
    }

    public function customerStageTone(): string
    {
        return $this->stage() === 'jadi' ? 'car' : $this->stageTone();
    }

    /** Status pembuatan singkat untuk panel kasir. */
    public function prepLabel(): string
    {
        return match ($this->stage()) {
            'baru' => 'Menunggu diterima barista',
            'diterima' => 'Diterima' . ($this->barista ? ' ' . \Illuminate\Support\Str::before($this->barista->name, ' ') : ' barista') . ', antre dibuat',
            'diracik' => 'Sedang diproses' . ($this->barista ? ' oleh ' . \Illuminate\Support\Str::before($this->barista->name, ' ') : ''),
            default => $this->stageLabel(),
        };
    }

    /** Perkiraan jam selesai: dihitung dari mulai dibuat (atau diterima) ditambah estimasi menit. */
    public function etaAt(): ?\Illuminate\Support\Carbon
    {
        if (! $this->prep_minutes) return null;
        $from = $this->prep_started_at ?? $this->accepted_at;
        return $from ? $from->copy()->addMinutes($this->prep_minutes) : null;
    }

    /** Sisa menit menuju estimasi selesai (bisa negatif kalau lewat). */
    public function etaMinutesLeft(): ?int
    {
        $eta = $this->etaAt();
        return $eta ? (int) ceil(now()->diffInSeconds($eta, false) / 60) : null;
    }

    public function howText(): string
    {
        if ($this->order_type === 'takeaway') return 'Bawa pulang, ambil di kasir';
        if ($this->reservation_id) return 'Makan di tempat, reservasi meja ' . $this->table_number . ($this->arrival_at ? ', tiba ' . $this->arrival_at->format('H.i') : '');
        if ($this->table_number) return 'Makan di tempat, meja ' . $this->table_number . ', dipesan dari meja';
        return 'Makan di tempat, tanpa reservasi' . ($this->arrival_at ? ', tiba sekitar ' . $this->arrival_at->format('H.i') : '');
    }
}
