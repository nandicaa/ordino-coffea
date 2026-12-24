<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Setting;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TableController extends Controller
{
    public function index(Request $r)
    {
        return view('admin.tables', ['tables' => DiningTable::orderBy('number')->get(), 'edit' => $r->query('ubah') ? DiningTable::find($r->query('ubah')) : null, 'siteUrl' => Setting::get('site_url') ?: url('/')]);
    }

    public function store(Request $r)
    {
        $d = $this->valid($r);
        DiningTable::create($d);
        return redirect()->route('admin.meja')->with('flash', "Meja {$d['number']} ditambahkan.");
    }

    public function update(Request $r, DiningTable $table)
    {
        $table->update($this->valid($r, $table->id));
        return redirect()->route('admin.meja')->with('flash', "Meja {$table->number} disimpan.");
    }

    private function valid(Request $r, ?int $ignore = null): array
    {
        $d = $r->validate(['number' => ['required', 'integer', 'min:1', Rule::unique('tables', 'number')->ignore($ignore)], 'area' => 'required|in:Dalam,Teras', 'capacity' => 'required|integer|min:1|max:50'], ['number.unique' => 'Nomor meja itu sudah dipakai.']);
        return $d + ['is_reservable' => $r->boolean('is_reservable')];
    }

    public function destroy(DiningTable $table)
    {
        if ($table->reservations()->where('status', 'aktif')->exists()) return back()->with('flash', "Meja {$table->number} masih punya reservasi aktif. Batalkan atau pindahkan dulu reservasinya.");
        if ($table->reservations()->exists()) {
            $table->update(['is_reservable' => false]);
            return back()->with('flash', "Meja {$table->number} punya riwayat reservasi, jadi dijadikan tidak bisa direservasi saja.");
        }
        $table->delete();
        return back()->with('flash', 'Meja dihapus.');
    }

    public function settings(Request $r)
    {
        $d = $r->validate(['hold_minutes' => 'required|integer|min:1|max:120', 'res_open' => 'required|date_format:H:i', 'res_close' => 'required|date_format:H:i|after:res_open', 'hours' => 'nullable|string|max:120', 'address' => 'nullable|string|max:200', 'site_url' => 'nullable|url|max:200'],
            ['res_close.after' => 'Jam selesai reservasi harus setelah jam mulai.', 'site_url.url' => 'Alamat website harus diawali https://']);
        Setting::put(array_map(fn ($v) => $v ?? '', $d));
        return back()->with('flash', 'Aturan disimpan.');
    }

    /** Lokasi kafe untuk cuaca (Open-Meteo) dan batas suhu panas/dingin. */
    public function weather(Request $r, \App\Services\WeatherService $weather)
    {
        $d = $r->validate([
            'weather_city' => 'required|string|max:60', 'weather_lat' => 'nullable|numeric|between:-90,90', 'weather_lon' => 'nullable|numeric|between:-180,180',
            'weather_hot' => 'required|integer|min:20|max:45', 'weather_cold' => 'required|integer|min:0|max:30',
        ], ['weather_city.required' => 'Isi nama kota lokasi kafe.']);
        if ($d['weather_cold'] >= $d['weather_hot']) return back()->withInput()->withErrors(['weather_cold' => 'Batas dingin harus lebih rendah dari batas panas.']);
        $S = \App\Models\Setting::class;
        $missing = ($d['weather_lat'] ?? null) === null || ($d['weather_lon'] ?? null) === null;
        $sameCoords = ! $missing && (float) $d['weather_lat'] === (float) $S::get('weather_lat') && (float) $d['weather_lon'] === (float) $S::get('weather_lon');
        $cityChanged = trim($d['weather_city']) !== $S::get('weather_city');
        if ($missing || ($cityChanged && $sameCoords)) {
            // Koordinat kosong, atau kota diganti tanpa mengubah koordinat: cari otomatis dari nama kota.
            $hit = $weather->geocode($d['weather_city']);
            if ($hit) { $d['weather_lat'] = $hit['lat']; $d['weather_lon'] = $hit['lon']; }
            elseif ($missing || $cityChanged) {
                return back()->withInput()->withErrors(['weather_city' => 'Kota itu tidak bisa dicari otomatis. Isi lintang dan bujur sendiri (lihat di Google Maps: klik kanan lokasi kafe).']);
            }
        }
        $weather->forget();
        \App\Models\Setting::put(['weather_enabled' => $r->boolean('weather_enabled') ? '1' : '0', 'weather_city' => trim($d['weather_city']),
            'weather_lat' => (string) round((float) $d['weather_lat'], 4), 'weather_lon' => (string) round((float) $d['weather_lon'], 4),
            'weather_hot' => (string) $d['weather_hot'], 'weather_cold' => (string) $d['weather_cold']]);
        $now = $weather->current();
        return back()->with('flash', 'Lokasi cuaca disimpan. ' . ($now ? "Sekarang: {$now['label']}, {$now['temp']}°C di {$now['city']}." : 'Cuaca belum bisa diambil saat ini; beranda memakai rekomendasi biasa.'));
    }

    public function qr()
    {
        return $this->renderQr(Setting::get('site_url') ?: url('/'), 'qr-meja-ordino.svg');
    }

    public function tableQr(DiningTable $table)
    {
        $base = rtrim(Setting::get('site_url') ?: url('/'), '/');
        return $this->renderQr($base . '/menu?meja=' . $table->number, "qr-meja-{$table->number}.svg");
    }

    private function renderQr(string $url, string $filename)
    {
        $svg = (new QRCode(new QROptions(['outputInterface' => \chillerlan\QRCode\Output\QRMarkupSVG::class, 'outputBase64' => false, 'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M, 'addQuietzone' => true])))->render($url);
        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => 'inline; filename="' . $filename . '"']);
    }
}
