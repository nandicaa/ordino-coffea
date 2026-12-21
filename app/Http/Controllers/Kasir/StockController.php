<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function index(Request $r)
    {
        $filter = (int) $r->query('menu');
        return view('stock', [
            'products' => Product::orderBy('category')->orderBy('name')->get(),
            'logs' => StockLog::with('product', 'actor')->when($filter, fn ($q) => $q->where('product_id', $filter))->latest()->limit(40)->get(),
            'filter' => $filter ? Product::withTrashed()->find($filter) : null,
            'isAdmin' => $r->user()->isAdmin(),
        ]);
    }

    public function add(Request $r, Product $product)
    {
        $n = (int) $r->validate(['n' => 'required|integer|min:1|max:10000'], ['n.*' => 'Tulis jumlah stok yang ditambahkan, minimal 1.'])['n'];
        DB::transaction(function () use ($product, $n, $r) {
            Product::whereKey($product->id)->lockForUpdate()->increment('stock', $n);
            StockLog::create(['product_id' => $product->id, 'actor_type' => $r->user()::class, 'actor_id' => $r->user()->id, 'change' => $n, 'reason' => 'Tambah stok']);
        });
        return back()->with('flash', "Stok {$product->name} jadi " . $product->fresh()->stock . '.');
    }

    public function threshold(Request $r, Product $product)
    {
        $v = (int) $r->validate(['low' => 'required|integer|min:0|max:10000'])['low'];
        $product->update(['low_stock_threshold' => $v]);
        return back()->with('flash', "Batas menipis {$product->name} disimpan.");
    }
}
