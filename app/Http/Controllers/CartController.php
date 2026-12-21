<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function store(Request $r)
    {
        $data = $r->validate(['product_id' => 'required|integer', 'options' => 'array', 'options.*' => 'string|max:60', 'notes' => 'nullable|string|max:120']);
        $p = Product::catalog()->with('groups.options')->findOrFail($data['product_id']);
        $opts = $p->normalizeOptions($data['options'] ?? []);
        $notes = trim($data['notes'] ?? '') ?: null;
        $user = $r->user();
        $inCart = (int) $user->cartItems()->where('product_id', $p->id)->sum('quantity');
        if ($inCart + 1 > $p->stock) return back()->with('flash', $p->stock > 0 ? "Stok {$p->name} tinggal {$p->stock}." : "{$p->name} habis hari ini.");
        $same = $user->cartItems()->where('product_id', $p->id)->get()->first(fn ($c) => ($c->options ?? []) == $opts && $c->notes === $notes);
        $same ? $same->increment('quantity') : $user->cartItems()->create(['product_id' => $p->id, 'quantity' => 1, 'options' => $opts, 'notes' => $notes]);
        return redirect()->route('menu')->with('flash', "{$p->name} masuk ke pesanan.");
    }

    public function update(Request $r, Cart $cart)
    {
        abort_unless($cart->customer_id === $r->user()->id, 404);
        $delta = $r->input('delta') === '-1' ? -1 : 1;
        if ($delta > 0) {
            $inCart = (int) $r->user()->cartItems()->where('product_id', $cart->product_id)->sum('quantity');
            if ($inCart + 1 > $cart->product->stock) return back()->with('flash', "Stok {$cart->product->name} tinggal {$cart->product->stock}.");
        }
        $cart->quantity + $delta < 1 ? null : $cart->update(['quantity' => $cart->quantity + $delta]);
        return back();
    }

    public function destroy(Request $r, Cart $cart)
    {
        abort_unless($cart->customer_id === $r->user()->id, 404);
        $cart->delete();
        return back();
    }
}
