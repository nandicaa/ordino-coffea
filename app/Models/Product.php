<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    public const CATEGORIES = ['Panas', 'Dingin', 'Makanan'];
    protected $fillable = ['name', 'category', 'price', 'description', 'image', 'stock', 'low_stock_threshold', 'is_visible', 'iced', 'sugar_kind', 'layers', 'food_kind', 'caffeine_mg', 'calories_kcal', 'sugar_g', 'bitter_level', 'sweet_level', 'creamy_level', 'weather_tags'];
    protected $casts = ['weather_tags' => 'array', 'layers' => 'array', 'is_visible' => 'boolean', 'iced' => 'boolean', 'price' => 'integer', 'stock' => 'integer', 'low_stock_threshold' => 'integer', 'caffeine_mg' => 'integer', 'calories_kcal' => 'integer', 'sugar_g' => 'integer', 'bitter_level' => 'integer', 'sweet_level' => 'integer', 'creamy_level' => 'integer'];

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

    /** Hitung estimasi kafein (mg), gula (g), dan kalori (kkal) secara dinamis sesuai varian racikan. */
    public function estimateNutrition(array $options = []): array
    {
        $caff = (int) ($this->caffeine_mg ?? 0);
        $cal = (int) ($this->calories_kcal ?? 0);
        $sugar = (int) ($this->sugar_g ?? 0);

        if ($this->isFood()) {
            return ['caffeine' => $caff, 'calories' => $cal, 'sugar' => $sugar];
        }

        $size = $options['Ukuran'] ?? 'Regular';
        $gula = $options['Gula'] ?? 'Normal';
        $es = $options['Es'] ?? 'Normal';

        $sizeMult = $size === 'Large' ? 1.35 : 1.0;
        $calMult = $size === 'Large' ? 1.30 : 1.0;
        $sugarMult = $size === 'Large' ? 1.20 : 1.0;

        $baseSugar = (int) round($sugar * $sugarMult);
        $adjSugar = match ($gula) {
            'Sedikit' => (int) round($baseSugar * 0.5),
            'Tanpa' => $this->creamy_level >= 4 ? min(4, (int) round($baseSugar * 0.15)) : 0,
            default => $baseSugar,
        };
        $savedSugar = max(0, $baseSugar - $adjSugar);

        $iceBonus = 0;
        if ($this->iced && $this->creamy_level >= 3) {
            $iceBonus = $es === 'Tanpa' ? 28 : ($es === 'Sedikit' ? 14 : 0);
        }

        $adjCaff = (int) round($caff * $sizeMult);
        $adjCal = max(5, (int) round($cal * $calMult) - ($savedSugar * 4) + $iceBonus);

        return ['caffeine' => $adjCaff, 'calories' => $adjCal, 'sugar' => $adjSugar];
    }

    /** Data untuk gelas racikan & kalkulator nutrisi di JavaScript. */
    public function glassData(): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'price' => $this->price, 'image' => $this->imageUrl(),
            'food' => $this->isFood() ? ($this->food_kind ?: 'croissant') : '', 'iced' => $this->iced,
            'sugarKind' => $this->sugar_kind, 'layers' => $this->layers ?: [],
            'nutrition' => [
                'caffeine' => (int) ($this->caffeine_mg ?? 0),
                'calories' => (int) ($this->calories_kcal ?? 0),
                'sugar' => (int) ($this->sugar_g ?? 0),
                'bitter' => (int) ($this->bitter_level ?? 2),
                'sweet' => (int) ($this->sweet_level ?? 2),
                'creamy' => (int) ($this->creamy_level ?? 2),
            ],
            'groups' => $this->groups->where('is_active', true)->values()->map(fn ($g) => ['name' => $g->name, 'options' => $g->options->map(fn ($o) => ['name' => $o->name, 'extra' => $o->extra_price])->values()])->all(),
        ];
    }
}
