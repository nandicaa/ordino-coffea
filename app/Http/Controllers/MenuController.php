<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\DiningTable;
use App\Services\CoffeeMatcherService;
use App\Services\WeatherService;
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
        // Rekomendasi cuaca langsung dihitung saat halaman dibuka (tanpa pengunjung memilih panas / dingin).
        $weatherSvc = app(WeatherService::class);
        $weather = $weatherSvc->current();
        $weatherPicks = $weather ? $weatherSvc->recommend($products, $weather, 3) : [];
        return view('menu', [
            'products' => $products,
            'cart' => $cart,
            'selected' => (int) $r->query('pilih'),
            'moods' => CoffeeMatcherService::MOODS,
            'weather' => $weather,
            'weatherPicks' => $weatherPicks,
        ]);
    }

    /** Endpoint JSON untuk Coffee Mood Matcher berbasis Weighted Scoring. */
    public function match(Request $r, CoffeeMatcherService $matcher)
    {
        $mood = (string) $r->query('mood', 'santai');
        $caff = (string) $r->query('caffeine', 'bebas');
        $products = Product::catalog()->with('groups.options')->get();
        $weatherSvc = app(WeatherService::class);
        $weather = $weatherSvc->current();
        // Suhu sajian tidak lagi dipilih pengunjung: otomatis mengikuti cuaca hari ini (bebas kalau cuaca tidak tersedia).
        $temp = $weather['serve'] ?? 'bebas';

        if ($mood === 'cuaca') {
            // Cuaca tidak tersedia: jatuh ke rekomendasi suasana santai biasa.
            $results = $weather ? $weatherSvc->recommend($products, $weather, 3) : $matcher->recommend($products, 'santai', $temp, $caff, 3);
            return response()->json(['mood' => $mood, 'weather' => $weather, 'results' => $results]);
        }

        return response()->json([
            'mood' => $mood,
            'serve' => $temp,
            'results' => $matcher->recommend($products, $mood, $temp, $caff, 3),
        ]);
    }
}
