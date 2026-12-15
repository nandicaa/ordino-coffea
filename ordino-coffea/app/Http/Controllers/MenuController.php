<?php

namespace App\Http\Controllers;

use App\Models\Product;
<<<<<<< HEAD
use App\Models\DiningTable;
=======
use App\Services\CoffeeMatcherService;
>>>>>>> aa9bb9f23f6305c269b7d801c8a1386d7f4b6c42
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $r)
    {
        if ($r->query->has('meja')) {
            $number = filter_var($r->query('meja'), FILTER_VALIDATE_INT);
            if ($number && DiningTable::where('number', $number)->exists()) {
                $r->session()->put('ordino_table_number', $number);
            } else {
                $r->session()->forget('ordino_table_number');
            }
        }
        $products = Product::catalog()->with('groups.options')->orderByRaw("CASE category WHEN 'Panas' THEN 1 WHEN 'Dingin' THEN 2 ELSE 3 END")->orderBy('id')->get();
        $cart = $r->user()?->isStaff() === false ? $r->user()->cartItems()->with('product.groups.options')->get() : collect();
        return view('menu', [
            'products' => $products,
            'cart' => $cart,
            'selected' => (int) $r->query('pilih'),
            'moods' => CoffeeMatcherService::MOODS,
        ]);
    }

    /** Endpoint JSON untuk Coffee Mood Matcher berbasis Weighted Scoring. */
    public function match(Request $r, CoffeeMatcherService $matcher)
    {
        $mood = (string) $r->query('mood', 'santai');
        $temp = (string) $r->query('temp', 'bebas');
        $caff = (string) $r->query('caffeine', 'bebas');
        $products = Product::catalog()->with('groups.options')->get();

        return response()->json([
            'mood' => $mood,
            'results' => $matcher->recommend($products, $mood, $temp, $caff, 3),
        ]);
    }
}
