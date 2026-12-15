<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    public const CATEGORIES = ['Panas', 'Dingin', 'Makanan'];
    protected $fillable = ['name', 'category', 'price', 'description', 'image', 'stock', 'low_stock_threshold', 'is_visible', 'iced', 'sugar_kind', 'layers', 'food_kind'];
    protected $casts = ['layers' => 'array', 'is_visible' => 'boolean', 'iced' => 'boolean', 'price' => 'integer', 'stock' => 'integer', 'low_stock_threshold' => 'integer'];

    public function groups() { return $this->hasMany(ProductOptionGroup::class)->orderBy('sort'); }
    public function activeGroups() { return $this->groups()->where('is_active', true)->with('options'); }
    public function ingredients() { return $this->belongsToMany(Ingredient::class, 'product_ingredients')->withPivot('amount_per_product')->withTimestamps(); }
    public function stockLogs() { return $this->hasMany(StockLog::class); }

    public function scopeCatalog($q) { return $q->where('is_visible', true); }
    public function isFood(): bool { return $this->category === 'Makanan'; }
    public function isLow(): bool { return $this->stock > 0 && $this->stock <= $this->low_stock_threshold; }
    public function imageUrl(): ?string
    {
        if (! $this->image) return null;
        if (is_file(public_path('uploads/' . $this->image))) return asset('uploads/' . $this->image);
        return asset('storage/' . $this->image);
    }

    /** Opsi yang valid dari input pelanggan: ['Ukuran' => 'Large', ...]. Pilihan tidak dikenal dibuang, grup kosong diisi pilihan pertama. */
    public function normalizeOptions(array $input): array
    {
        $out = [];
        foreach ($this->groups->where('is_active', true) as $g) {
            $names = $g->options->pluck('name')->all();
            if (! $names) continue;
            $v = $input[$g->name] ?? null;
            $out[$g->name] = in_array($v, $names, true) ? $v : $names[0];
        }
        return $out;
    }

    public function unitPrice(array $options): int
    {
        $p = $this->price;
        foreach ($this->groups->where('is_active', true) as $g) {
            $o = $g->options->firstWhere('name', $options[$g->name] ?? null);
            if ($o) $p += $o->extra_price;
        }
        return $p;
    }

    /** Data untuk gelas racikan di JavaScript. */
    public function glassData(): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'price' => $this->price, 'image' => $this->imageUrl(),
            'food' => $this->isFood() ? ($this->food_kind ?: 'croissant') : '', 'iced' => $this->iced,
            'sugarKind' => $this->sugar_kind, 'layers' => $this->layers ?: [],
            'groups' => $this->groups->where('is_active', true)->values()->map(fn ($g) => ['name' => $g->name, 'options' => $g->options->map(fn ($o) => ['name' => $o->name, 'extra' => $o->extra_price])->values()])->all(),
        ];
    }
}
