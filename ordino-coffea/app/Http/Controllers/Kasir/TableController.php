<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Reservation;
use Illuminate\Http\Request;

class TableController extends Controller
{
    public function index()
    {
        $soon = Reservation::where('status', 'aktif')->whereBetween('arrival_at', [now()->subHours(1), now()->addHours(2)])->get()->keyBy('table_id');
        return view('kasir.tables', [
            'tables' => DiningTable::orderBy('number')->get(), 'soon' => $soon,
            'today' => Reservation::with('table')->whereDate('arrival_at', today())->orderBy('arrival_at')->get(),
        ]);
    }

    public function arrive(Reservation $reservation)
    {
        if ($reservation->status !== 'aktif') return back()->with('flash', 'Reservasi ini sudah tidak aktif.');
        $reservation->update(['status' => 'datang']);
        $reservation->table->update(['occupied_at' => now(), 'occupied_name' => $reservation->name]);
        return back()->with('flash', "Meja {$reservation->table->number} terisi atas nama {$reservation->name}.");
    }

    public function walkin(Request $r, DiningTable $table)
    {
        $reserved = Reservation::where('table_id', $table->id)->where('status', 'aktif')->whereBetween('arrival_at', [now()->subMinutes(15), now()->addHours(2)])->exists();
        if ($reserved) return back()->with('flash', "Meja {$table->number} sedang direservasi. Pilih meja lain untuk tamu tanpa reservasi.");
        $table->update(['occupied_at' => now(), 'occupied_name' => trim((string) $r->input('name')) ?: 'Tamu']);
        return back()->with('flash', "Meja {$table->number} terisi.");
    }

    public function free(DiningTable $table)
    {
        $table->update(['occupied_at' => null, 'occupied_name' => null]);
        return back()->with('flash', "Meja {$table->number} kosong lagi.");
    }
}
