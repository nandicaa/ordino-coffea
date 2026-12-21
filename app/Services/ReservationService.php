<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\Customer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    /** Jarak minimal antar reservasi di meja yang sama. Lama makan tidak dibatasi, jadi ini batas aman. */
    public const GAP_MINUTES = 120;

    /** @return Collection<Carbon> jam reservasi per 30 menit pada tanggal itu */
    public function slots(Carbon $date): Collection
    {
        [$oh, $om] = array_map('intval', explode(':', Setting::get('res_open')));
        [$ch, $cm] = array_map('intval', explode(':', Setting::get('res_close')));
        $out = collect();
        for ($m = $oh * 60 + $om; $m <= $ch * 60 + $cm; $m += 30) $out->push($date->copy()->startOfDay()->addMinutes($m));
        return $out;
    }

    /** Meja kosong di area itu dengan kapasitas cukup pada jam itu, dari yang paling pas. */
    public function freeTables(string $area, int $party, Carbon $at, ?int $ignoreReservation = null): Collection
    {
        $today = $at->isToday();
        return DiningTable::query()
            ->where('is_reservable', true)->where('area', $area)->where('capacity', '>=', $party)
            ->when($today, fn ($q) => $q->whereNull('occupied_at'))
            ->whereDoesntHave('reservations', fn ($q) => $q->where('status', 'aktif')
                ->when($ignoreReservation, fn ($q) => $q->where('id', '!=', $ignoreReservation))
                ->whereBetween('arrival_at', [$at->copy()->subMinutes(self::GAP_MINUTES - 1), $at->copy()->addMinutes(self::GAP_MINUTES - 1)]))
            ->orderBy('capacity')->orderBy('number')->get();
    }

    /** Ketersediaan untuk form: tiap jam (penuh/lewat), status jam terpilih, dan saran. */
    public function availability(Carbon $date, string $area, int $party, ?Carbon $at): array
    {
        $now = now();
        $slots = $this->slots($date)->map(function (Carbon $t) use ($area, $party, $now) {
            $past = $t->lt($now->copy()->addMinutes(10));
            return ['time' => $t->format('H:i'), 'label' => $t->format('H.i'), 'past' => $past, 'full' => ! $past && $this->freeTables($area, $party, $t)->isEmpty()];
        })->values();
        $result = ['slots' => $slots, 'available' => null];
        if ($at) {
            $free = $this->freeTables($area, $party, $at);
            if ($free->isNotEmpty()) {
                $t = $free->first();
                $result['available'] = true;
                $result['message'] = "Meja tersedia: meja {$t->number}, " . mb_strtolower($t->area) . ", untuk {$t->capacity} orang";
            } else {
                $other = $area === 'Dalam' ? 'Teras' : 'Dalam';
                $near = $slots->filter(fn ($s) => ! $s['past'] && ! $s['full'])->sortBy(fn ($s) => abs(Carbon::parse($date->format('Y-m-d') . ' ' . $s['time'])->diffInMinutes($at, false)))->first();
                $result['available'] = false;
                $result['message'] = "Tidak tersedia untuk {$party} orang di " . mb_strtolower($area) . ' jam ' . $at->format('H.i') . '.';
                $result['other_area'] = $this->freeTables($other, $party, $at)->isNotEmpty() ? $other : null;
                $result['nearest'] = $near['time'] ?? null;
            }
        }
        return $result;
    }

    public function create(Customer $user, string $name, string $area, int $party, Carbon $at): ?Reservation
    {
        return DB::transaction(function () use ($user, $name, $area, $party, $at) {
            $table = $this->freeTables($area, $party, $at)->first();
            if (! $table) return null;
            DiningTable::whereKey($table->id)->lockForUpdate()->first();
            $r = Reservation::create(['code' => 'R-TMP', 'customer_id' => $user->id, 'name' => $name, 'table_id' => $table->id, 'party_size' => $party, 'arrival_at' => $at, 'status' => 'aktif']);
            $r->update(['code' => 'R-' . str_pad((string) $r->id, 4, '0', STR_PAD_LEFT)]);
            return $r;
        });
    }

    public function validSlot(Carbon $at): bool
    {
        return $at->gte(now()->addMinutes(10)) && $this->slots($at)->contains(fn ($s) => $s->eq($at));
    }
}
