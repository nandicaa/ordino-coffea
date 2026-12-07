<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = ['hold_minutes' => '15', 'res_open' => '10:00', 'res_close' => '21:00', 'hours' => 'Setiap hari, 10.00 sampai 22.00', 'address' => '', 'site_url' => ''];

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = Cache::rememberForever('ordino.settings', fn () => static::query()->pluck('value', 'key')->all());
        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function int(string $key, int $default = 0): int { return (int) static::get($key, (string) $default); }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) static::updateOrCreate(['key' => $k], ['value' => $v]);
        Cache::forget('ordino.settings');
    }
}
