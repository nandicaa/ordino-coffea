<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cuaca di lokasi kafe dari Open-Meteo (gratis, tanpa API key) untuk rekomendasi menu.
 * Dipanggil dari server dan disimpan di cache 20 menit, jadi pengunjung tidak memanggil API langsung.
 * Kalau API gagal, semua method mengembalikan null / daftar kosong dan halaman tetap tampil normal.
 */
class WeatherService
{
    public const CACHE_MINUTES = 20;

    /** Tag "cocok untuk" yang bisa dipilih admin per menu. */
    public const TAGS = [
        'panas' => 'Cuaca panas / terik',
        'cerah' => 'Cerah',
        'mendung' => 'Mendung',
        'hujan' => 'Hujan',
        'dingin' => 'Dingin / sejuk',
    ];

    /**
     * Kondisi cuaca -> cara memakai mesin rekomendasi yang sudah ada (mood + suhu sajian).
     * hujan: hangat & manis, panas: dingin & segar, mendung: kopi susu / latte hangat.
     * Suhu sajian ('temp') dipilih otomatis dari cuaca, pengunjung tidak perlu memilih panas/dingin sendiri.
     */
    public const PLAN = [
        'hujan' => ['mood' => 'manis', 'temp' => 'panas', 'title' => 'menu hangat dan manis ini', 'icon' => '🌧️'],
        'dingin' => ['mood' => 'santai', 'temp' => 'panas', 'title' => 'menu hangat ini', 'icon' => '🌬️'],
        'mendung' => ['mood' => 'santai', 'temp' => 'panas', 'title' => 'kopi susu dan latte hangat ini', 'icon' => '☁️'],
        'cerah' => ['mood' => 'segar', 'temp' => 'dingin', 'title' => 'menu dingin yang segar ini', 'icon' => '🌤️'],
        'panas' => ['mood' => 'segar', 'temp' => 'dingin', 'title' => 'menu dingin yang menyegarkan ini', 'icon' => '☀️'],
    ];

    public function enabled(): bool { return Setting::get('weather_enabled', '1') === '1'; }
    public function city(): string { return Setting::get('weather_city') ?: 'Jakarta'; }

    /**
     * Cuaca sekarang: ['city','temp','code','label','key','icon'] atau null kalau mati / gagal.
     */
    public function current(): ?array
    {
        if (! $this->enabled()) return null;
        $lat = (float) Setting::get('weather_lat');
        $lon = (float) Setting::get('weather_lon');
        $cacheKey = 'ordino.weather.' . round($lat, 3) . ',' . round($lon, 3);

        $raw = Cache::get($cacheKey);
        if ($raw === null) {
            $raw = $this->fetch($lat, $lon);
            // Gagal disimpan sebentar (3 menit) supaya tidak memanggil API terus-menerus saat gangguan.
            Cache::put($cacheKey, $raw ?: false, now()->addMinutes($raw ? self::CACHE_MINUTES : 3));
        }
        if (! $raw) return null;

        $temp = (float) $raw['temp'];
        $key = $this->classify((int) $raw['code'], $temp);
        return [
            'city' => $this->city(), 'temp' => (int) round($temp), 'code' => (int) $raw['code'],
            'label' => $this->label((int) $raw['code']), 'key' => $key, 'icon' => self::PLAN[$key]['icon'],
            'title' => self::PLAN[$key]['title'],
            // Suhu sajian yang otomatis dipakai untuk rekomendasi: 'panas' (hangat) / 'dingin' / 'bebas'.
            'serve' => self::PLAN[$key]['temp'],
            'serve_label' => self::serveLabel(self::PLAN[$key]['temp']),
            'why' => $this->why($key, (int) round($temp)),
        ];
    }

    public static function serveLabel(string $temp): string
    {
        return match ($temp) {
            'panas' => 'Minuman hangat',
            'dingin' => 'Minuman dingin',
            default => 'Hangat atau dingin',
        };
    }

    /** Kalimat singkat kenapa suhu sajian itu yang dipilih. */
    public function why(string $key, int $temp): string
    {
        return match ($key) {
            'hujan' => 'Sedang hujan, jadi kami pilihkan minuman hangat supaya badan tetap nyaman.',
            'dingin' => "Udara sejuk {$temp}°C, minuman hangat paling pas sekarang.",
            'mendung' => 'Langit mendung dan teduh, enaknya kopi susu atau latte hangat.',
            'panas' => "Suhu sedang tinggi ({$temp}°C), kami pilihkan minuman dingin yang menyegarkan.",
            default => "Cuaca cerah {$temp}°C, minuman dingin yang segar paling cocok.",
        };
    }

    private function fetch(float $lat, float $lon): ?array
    {
        try {
            $res = Http::timeout(4)->acceptJson()->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $lat, 'longitude' => $lon, 'current' => 'temperature_2m,weather_code', 'timezone' => 'auto',
            ]);
            $cur = $res->successful() ? $res->json('current') : null;
            if (! is_array($cur) || ! isset($cur['temperature_2m'], $cur['weather_code'])) return null;
            return ['temp' => (float) $cur['temperature_2m'], 'code' => (int) $cur['weather_code']];
        } catch (Throwable $e) {
            Log::info('Cuaca Open-Meteo tidak bisa diambil: ' . $e->getMessage());
            return null;
        }
    }

    /** Kode cuaca WMO + suhu -> salah satu kunci TAGS. Batas suhu panas/dingin diatur admin. */
    public function classify(int $code, float $temp): string
    {
        $rain = ($code >= 51 && $code <= 67) || ($code >= 80 && $code <= 82) || $code >= 95;
        if ($rain) return 'hujan';
        if ($temp >= Setting::int('weather_hot', 32)) return 'panas';
        if ($temp <= Setting::int('weather_cold', 22)) return 'dingin';
        if (in_array($code, [2, 3, 45, 48], true)) return 'mendung';
        return 'cerah';
    }

    public function label(int $code): string
    {
        return match (true) {
            $code === 0 => 'Cerah',
            $code === 1 => 'Cerah berawan',
            $code === 2 => 'Berawan',
            $code === 3 => 'Mendung',
            in_array($code, [45, 48], true) => 'Berkabut',
            $code >= 51 && $code <= 57 => 'Gerimis',
            ($code >= 61 && $code <= 67) || ($code >= 80 && $code <= 82) => 'Hujan',
            $code >= 95 => 'Hujan petir',
            default => 'Berawan',
        };
    }

    /**
     * Rekomendasi menu untuk cuaca sekarang. Menu yang ditandai admin cocok untuk kondisi ini didahulukan,
     * sisanya dari aturan otomatis (sajian panas/dingin, rasa, nutrisi) lewat CoffeeMatcherService.
     */
    public function recommend(Collection $products, ?array $weather = null, int $limit = 4): array
    {
        $weather ??= $this->current();
        if (! $weather) return [];
        $plan = self::PLAN[$weather['key']];
        $tagged = $products->filter(fn (Product $p) => in_array($weather['key'], $p->weather_tags ?? [], true))->pluck('id')->all();
        $list = app(CoffeeMatcherService::class)->recommend($products, $plan['mood'], $plan['temp'], 'bebas', $limit, $tagged);
        $byId = $products->keyBy('id');
        return array_map(function ($r) use ($byId, $weather) {
            if ($p = $byId[$r['id']] ?? null) $r['reason'] = $this->reason($p, $weather, (bool) ($r['tagged'] ?? false));
            return $r;
        }, $list);
    }

    /** Alasan singkat yang menyebut cuaca, bukan suasana hati. */
    public function reason(Product $p, array $w, bool $tagged = false): string
    {
        $cuaca = mb_strtolower($w['label']);
        $taste = $p->sweet_level >= 4 ? ' Manisnya bikin nyaman.' : ($p->creamy_level >= 4 ? ' Teksturnya creamy dan lembut.' : ($p->bitter_level >= 4 ? ' Rasa kopinya tegas.' : ''));
        $base = match (true) {
            $p->isFood() => 'Pengganjal perut yang pas dinikmati saat ' . $cuaca . '.',
            in_array($w['key'], ['hujan', 'dingin', 'mendung'], true) && ! $p->iced => "Disajikan hangat, pas untuk cuaca {$cuaca} {$w['temp']}°C.",
            in_array($w['key'], ['panas', 'cerah'], true) && $p->iced => "Disajikan dingin, langsung menyegarkan di cuaca {$cuaca} {$w['temp']}°C.",
            default => "Cocok dinikmati saat cuaca {$cuaca}.",
        };
        return ($tagged ? 'Pilihan barista untuk cuaca ini. ' : '') . $base . $taste;
    }

    /** Cari lintang/bujur dari nama kota (Open-Meteo Geocoding). Null kalau tidak ketemu atau gagal. */
    public function geocode(string $city): ?array
    {
        try {
            $res = Http::timeout(5)->acceptJson()->get('https://geocoding-api.open-meteo.com/v1/search', ['name' => $city, 'count' => 1, 'language' => 'id']);
            $hit = $res->successful() ? ($res->json('results.0') ?? null) : null;
            return $hit ? ['lat' => (float) $hit['latitude'], 'lon' => (float) $hit['longitude'], 'name' => $hit['name'] ?? $city] : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public function forget(): void
    {
        Cache::forget('ordino.weather.' . round((float) Setting::get('weather_lat'), 3) . ',' . round((float) Setting::get('weather_lon'), 3));
    }
}
