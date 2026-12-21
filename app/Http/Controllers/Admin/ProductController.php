<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public const LAYERS = ['espresso' => 'Espresso', 'crema' => 'Crema', 'water' => 'Air', 'milk' => 'Susu', 'milkpale' => 'Susu segar', 'foam' => 'Busa susu', 'aren' => 'Gula aren', 'caramel' => 'Saus karamel', 'matcha' => 'Matcha', 'syrup' => 'Gula', 'choco' => 'Cokelat'];

    public function index() { return view('admin.menu.index', ['products' => Product::with('groups')->orderBy('category')->orderBy('name')->get()]); }

    public function create()
    {
        $p = new Product(['category' => 'Panas', 'is_visible' => true, 'sugar_kind' => 'syrup', 'layers' => [['espresso', 24], ['milk', 48]], 'low_stock_threshold' => 10]);
        $groups = [['name' => 'Ukuran', 'is_active' => true, 'options' => [['name' => 'Regular', 'extra_price' => 0], ['name' => 'Large', 'extra_price' => 5000]]], ['name' => 'Gula', 'is_active' => true, 'options' => [['name' => 'Normal', 'extra_price' => 0], ['name' => 'Sedikit', 'extra_price' => 0], ['name' => 'Tanpa', 'extra_price' => 0]]]];
        return view('admin.menu.form', ['product' => $p, 'groups' => $groups, 'layerNames' => self::LAYERS]);
    }

    public function edit(Product $product)
    {
        $groups = $product->groups()->with('options')->get()->map(fn ($g) => ['name' => $g->name, 'is_active' => $g->is_active, 'options' => $g->options->map(fn ($o) => ['name' => $o->name, 'extra_price' => $o->extra_price])->all()])->all();
        return view('admin.menu.form', ['product' => $product, 'groups' => $groups, 'layerNames' => self::LAYERS]);
    }

    public function store(Request $r) { return $this->save($r, new Product()); }
    public function update(Request $r, Product $product) { return $this->save($r, $product); }

    private function save(Request $r, Product $p)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100', 'category' => ['required', Rule::in(Product::CATEGORIES)], 'price' => 'required|integer|min:1',
            'description' => 'nullable|string|max:120', 'stock' => $p->exists ? 'nullable' : 'required|integer|min:0', 'image' => 'nullable|image|max:2048',
            'sugar_kind' => 'nullable|in:syrup,aren,caramel', 'layers' => 'array', 'layers.*.kind' => ['required', Rule::in(array_keys(self::LAYERS))], 'layers.*.pct' => 'required|integer|min:0|max:92',
            'groups' => 'array', 'groups.*.name' => 'required|string|max:40', 'groups.*.is_active' => 'nullable|boolean', 'groups.*.options' => 'required|array|min:1',
            'groups.*.options.*.name' => 'required|string|max:40', 'groups.*.options.*.extra_price' => 'nullable|integer|min:0',
            'food_kind' => 'nullable|in:croissant,wrap,cake,cookie,toast',
            'caffeine_mg' => 'nullable|integer|min:0|max:600', 'calories_kcal' => 'nullable|integer|min:0|max:2000', 'sugar_g' => 'nullable|integer|min:0|max:200',
            'bitter_level' => 'nullable|integer|min:1|max:5', 'sweet_level' => 'nullable|integer|min:1|max:5', 'creamy_level' => 'nullable|integer|min:1|max:5',
            'weather_tags' => 'array', 'weather_tags.*' => Rule::in(array_keys(\App\Services\WeatherService::TAGS)),
        ], ['name.required' => 'Isi nama menu.', 'price.*' => 'Isi harga dengan angka, misalnya 24000.', 'groups.*.options.required' => 'Setiap grup varian butuh minimal satu pilihan.', 'groups.*.*.required' => 'Setiap grup varian dan pilihannya perlu nama.', 'image.*' => 'Foto harus gambar dengan ukuran di bawah 2 MB.']);

        DB::transaction(function () use ($r, $d, $p) {
            $isNew = ! $p->exists;
            $p->fill([
                'name' => $d['name'], 'category' => $d['category'], 'price' => $d['price'], 'description' => $d['description'] ?? null,
                'is_visible' => $r->boolean('is_visible'), 'iced' => $d['category'] !== 'Makanan' && $r->boolean('iced'), 'sugar_kind' => $d['sugar_kind'] ?? 'syrup',
                'layers' => $d['category'] === 'Makanan' ? [] : collect($d['layers'] ?? [])->map(fn ($l) => [$l['kind'], (int) $l['pct']])->values()->all(),
                'food_kind' => $d['category'] === 'Makanan' ? ($d['food_kind'] ?? 'croissant') : null,
                'caffeine_mg' => (int) ($d['caffeine_mg'] ?? 0), 'calories_kcal' => (int) ($d['calories_kcal'] ?? 0), 'sugar_g' => (int) ($d['sugar_g'] ?? 0),
                'bitter_level' => (int) ($d['bitter_level'] ?? 2), 'sweet_level' => (int) ($d['sweet_level'] ?? 2), 'creamy_level' => (int) ($d['creamy_level'] ?? 2),
                'weather_tags' => array_values(array_unique($d['weather_tags'] ?? [])) ?: null,
            ]);
            if ($isNew) $p->stock = (int) $d['stock'];
            if ($r->hasFile('image')) {
                if ($p->image) Storage::disk('public')->delete($p->image);
                $p->image = $r->file('image')->store('menu', 'public');
            } elseif ($r->boolean('remove_image') && $p->image) {
                Storage::disk('public')->delete($p->image);
                $p->image = null;
            }
            $p->save();
            $p->groups()->delete();
            foreach (array_values($d['groups'] ?? []) as $gi => $g) {
                $grp = $p->groups()->create(['name' => $g['name'], 'is_active' => ! empty($g['is_active']), 'sort' => $gi]);
                foreach (array_values($g['options']) as $oi => $o) $grp->options()->create(['name' => $o['name'], 'extra_price' => (int) ($o['extra_price'] ?? 0), 'sort' => $oi]);
            }
            if ($isNew && $p->stock > 0) StockLog::create(['product_id' => $p->id, 'actor_type' => $r->user()::class, 'actor_id' => $r->user()->id, 'change' => $p->stock, 'reason' => 'Stok awal']);
        });
        return redirect()->route('admin.menu.index')->with('flash', "Menu {$p->name} disimpan.");
    }

    public function toggle(Product $product)
    {
        $product->update(['is_visible' => ! $product->is_visible]);
        return back()->with('flash', $product->name . ($product->is_visible ? ' tampil lagi di katalog.' : ' disembunyikan dari katalog.'));
    }

    public function destroy(Product $product)
    {
        $product->update(['is_visible' => false]);
        $product->delete(); // soft delete: pesanan dan struk lama tetap utuh
        return redirect()->route('admin.menu.index')->with('flash', "{$product->name} dihapus dari katalog.");
    }
}
