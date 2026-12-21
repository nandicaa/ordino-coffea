<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReservationController extends Controller
{
    public function index(Request $r)
    {
        $mine = $r->user() && ! $r->user()->isStaff() ? $r->user()->reservations()->with('table')->latest('arrival_at')->limit(10)->get() : collect();
        return view('reservations', ['active' => $mine->where('status', 'aktif')->sortBy('arrival_at'), 'past' => $mine->where('status', '!=', 'aktif')->take(5)]);
    }

    public function availability(Request $r, ReservationService $res)
    {
        $d = $r->validate(['date' => 'required|date', 'area' => 'required|in:Dalam,Teras', 'party' => 'required|integer|min:1|max:100', 'time' => 'nullable|date_format:H:i']);
        $date = Carbon::parse($d['date'])->startOfDay();
        if ($date->lt(today())) return response()->json(['slots' => [], 'available' => false, 'message' => 'Tanggal itu sudah lewat.']);
        $at = ! empty($d['time']) ? Carbon::parse($d['date'] . ' ' . $d['time']) : null;
        return response()->json($res->availability($date, $d['area'], (int) $d['party'], $at));
    }

    public function store(Request $r, ReservationService $res)
    {
        $d = $r->validate(['date' => 'required|date', 'time' => 'required|date_format:H:i', 'area' => 'required|in:Dalam,Teras', 'party' => 'required|integer|min:1|max:100'], ['time.required' => 'Pilih jam tiba dulu.']);
        $at = Carbon::parse($d['date'] . ' ' . $d['time']);
        if (! $res->validSlot($at)) return back()->withInput()->withErrors(['time' => 'Jam itu tidak bisa dipilih. Pilih jam reservasi yang belum lewat.']);
        $rv = $res->create($r->user(), $r->user()->name, $d['area'], (int) $d['party'], $at);
        if (! $rv) return back()->withInput()->withErrors(['time' => 'Meja di jam itu baru saja terisi. Pilih jam atau area lain.']);
        return redirect()->route('reservasi.index')->with('flash', "Reservasi #{$rv->code} tersimpan, meja {$rv->table->number}.");
    }

    public function cancel(Request $r, Reservation $reservation)
    {
        abort_unless($reservation->customer_id === $r->user()->id, 404);
        if ($reservation->status !== 'aktif' || $reservation->arrival_at->isPast()) return back()->with('flash', 'Reservasi ini sudah tidak bisa dibatalkan.');
        $reservation->update(['status' => 'batal']);
        return back()->with('flash', 'Reservasi dibatalkan. Meja langsung dilepas.');
    }
}
