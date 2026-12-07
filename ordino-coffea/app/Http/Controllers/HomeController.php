<?php

namespace App\Http\Controllers;

use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $hero = Product::catalog()->with('groups.options')->where('name', 'Es Kopi Susu')->first() ?? Product::catalog()->with('groups.options')->first();
        $favorites = Product::catalog()->with('groups.options')->withSum(['stockLogs as sold' => fn ($q) => $q->where('change', '<', 0)], 'change')
            ->orderBy('sold')->limit(4)->get();
        return view('home', compact('hero', 'favorites'));
    }
}
