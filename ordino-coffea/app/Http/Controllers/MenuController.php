<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $r)
    {
        $products = Product::catalog()->with('groups.options')->orderByRaw("CASE category WHEN 'Panas' THEN 1 WHEN 'Dingin' THEN 2 ELSE 3 END")->orderBy('id')->get();
        $cart = $r->user()?->isStaff() === false ? $r->user()->cartItems()->with('product.groups.options')->get() : collect();
        return view('menu', ['products' => $products, 'cart' => $cart, 'selected' => (int) $r->query('pilih')]);
    }
}
