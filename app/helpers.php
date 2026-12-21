<?php

if (! function_exists('rp')) {
    function rp(int|float|null $n): string { return 'Rp ' . number_format((float) $n, 0, ',', '.'); }
}
if (! function_exists('variant_text')) {
    function variant_text(?array $opts): string
    {
        if (! $opts) return 'Tanpa varian';
        return collect($opts)->map(function ($v, $g) {
            $gl = mb_strtolower($g); $vl = mb_strtolower($v);
            if (in_array($gl, ['gula', 'es'], true)) return $vl === 'tanpa' ? 'tanpa ' . $gl : $gl . ' ' . $vl;
            return $v;
        })->implode(', ');
    }
}
if (! function_exists('tgl')) {
    function tgl($date): string { return \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('l, j F Y'); }
}
