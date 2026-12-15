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
