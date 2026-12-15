<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\IngredientStockLog;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IngredientController extends Controller
{
    public function index()
    {
        return view('admin.ingredients', [
            'ingredients' => Ingredient::with('products')->orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
            'logs' => IngredientStockLog::with('ingredient', 'actor')->latest()->limit(100)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $ingredient = Ingredient::create($data + ['stock' => 0]);

        return back()->with('flash', "Bahan {$ingredient->name} ditambahkan.");
    }

    public function update(Request $request, Ingredient $ingredient)
    {
        $ingredient->update($this->validated($request, $ingredient));

        return back()->with('flash', "Bahan {$ingredient->name} disimpan.");
    }

    private function validated(Request $request, ?Ingredient $ingredient = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:100|unique:ingredients,name' . ($ingredient ? ',' . $ingredient->id : ''),
            'unit' => 'required|string|max:20',
            'low_stock_threshold' => 'required|numeric|min:0|max:100000000',
            'cost_per_unit' => 'required|integer|min:0|max:1000000000',
        ]);
    }

    public function adjustStock(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate(['amount' => 'required|numeric|min:0.001|max:100000000', 'reason' => 'nullable|string|max:120']);
        $amount = round((float) $data['amount'], 3);

        DB::transaction(function () use ($request, $ingredient, $amount, $data) {
            Ingredient::whereKey($ingredient->id)->lockForUpdate()->first()->increment('stock', $amount);
            IngredientStockLog::create([
                'ingredient_id' => $ingredient->id,
                'actor_type' => $request->user()::class,
                'actor_id' => $request->user()->id,
                'change' => $amount,
                'reason' => trim($data['reason'] ?? '') ?: 'Stok masuk',
            ]);
        });

        return back()->with('flash', "Stok {$ingredient->name} ditambahkan.");
    }

    public function saveRecipe(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'amount_per_product' => 'required|numeric|gt:0|max:100000000',
        ]);

        $attributes = ['amount_per_product' => round((float) $data['amount_per_product'], 3)];
        if ($ingredient->products()->whereKey($data['product_id'])->exists()) {
            $ingredient->products()->updateExistingPivot($data['product_id'], $attributes);
        } else {
            $ingredient->products()->attach($data['product_id'], $attributes);
        }

        return back()->with('flash', 'Takaran bahan pada resep disimpan.');
    }

    public function removeRecipe(Ingredient $ingredient, Product $product)
    {
        $ingredient->products()->detach($product->id);

        return back()->with('flash', 'Bahan dihapus dari resep menu.');
    }
}