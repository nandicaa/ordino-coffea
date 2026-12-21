<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\WeatherService;

class HomeController extends Controller
{
    public function index()
    {
        $hero = Product::catalog()->with('groups.options')->where('name', 'Es Kopi Susu')->first() ?? Product::catalog()->with('groups.options')->first();
        $favorites = Product::catalog()->with('groups.options')->withSum(['stockLogs as sold' => fn ($q) => $q->where('change', '<', 0)], 'change')
            ->orderBy('sold')->limit(4)->get();
        $weatherSvc = app(WeatherService::class);
        $weather = $weatherSvc->current();
        $weatherPicks = [];
        if ($weather) {
            $all = Product::catalog()->with('groups.options')->get()->keyBy('id');
            $weatherPicks = collect($weatherSvc->recommend($all->values(), $weather, 4))->map(fn ($r) => ['p' => $all[$r['id']], 'r' => $r])->all();
        }
        return view('home', compact('hero', 'favorites', 'weather', 'weatherPicks'));
    }
}
