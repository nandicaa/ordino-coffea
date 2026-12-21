<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveActiveGuard;
use App\Models\Shift;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShiftController extends Controller
{
    public function open(Request $r)
    {
        $d = $r->validate(['cash' => 'required|integer|min:0'], ['cash.*' => 'Isi modal awal kas dengan angka. Tulis 0 kalau laci kosong.']);
        if (! $r->user()->openShift()) Shift::create(['cashier_id' => $r->user()->id, 'opened_at' => now(), 'opening_cash' => $d['cash']]);
        return redirect()->route('kasir.board')->with('flash', 'Shift dibuka.');
    }

    public function show(Request $r)
    {
        $u = $r->user();
        $shift = $u->openShift();
        $past = Shift::with('cashier')->whereNotNull('closed_at')->when(! $u->isAdmin(), fn ($q) => $q->where('cashier_id', $u->id))->latest('closed_at')->limit(10)->get();
        return view('kasir.shift', ['shift' => $shift, 'sum' => $shift?->summary(), 'past' => $past]);
    }

    public function close(Request $r)
    {
        $shift = $r->user()->openShift();
        if (! $shift) return redirect()->route('kasir.shift');
        $d = $r->validate(['counted' => 'required|integer|min:0', 'note' => 'nullable|string|max:500'], ['counted.*' => 'Isi jumlah uang yang kamu hitung di laci.']);
        $sum = $shift->summary();
        $diff = $d['counted'] - $sum['expected'];
        if ($diff !== 0 && ! trim($d['note'] ?? '')) return back()->withInput()->withErrors(['note' => 'Ada selisih ' . rp($diff) . '. Tulis alasannya dulu.']);
        $shift->update(['counted_cash' => $d['counted'], 'note' => $d['note'] ?? null, 'closed_at' => now()]);
        foreach (ResolveActiveGuard::GUARDS as $g) Auth::guard($g)->logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login')->with('flash', 'Shift ditutup. Laporan shift bisa diunduh setelah masuk lagi. Kasir berikutnya masuk dengan akunnya sendiri.');
    }

    public function pdf(Request $r, Shift $shift)
    {
        abort_unless($r->user()->isAdmin() || $shift->cashier_id === $r->user()->id, 404);
        return Pdf::loadView('pdf.shift', ['shift' => $shift->load('cashier'), 'sum' => $shift->summary()])->download("shift-{$shift->id}.pdf");
    }
}
