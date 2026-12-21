<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Mesin rekomendasi minuman/makanan berbasis Weighted Scoring (Multi-Criteria Decision).
 * Menghitung kemiripan vektor profil rasa & nutrisi menu (kafein, pahit, manis, creamy, suhu)
 * terhadap preferensi mood pelanggan dan menghasilkan saran racikan + estimasi nutrisi.
 */
class CoffeeMatcherService
{
    public const DAILY_CAFFEINE_LIMIT_MG = 400;

    public const MOODS = [
        'fokus' => [
            'label' => 'Fokus & Lembur',
            'desc' => 'Kafein kuat, rasa tegas agar tetap terjaga.',
            'target' => ['caffeine' => 5.0, 'bitter' => 4.5, 'sweet' => 1.5, 'creamy' => 1.8, 'iced' => 0.5, 'food' => 0.0],
            'weights' => ['caffeine' => 0.36, 'bitter' => 0.24, 'sweet' => 0.14, 'creamy' => 0.10, 'iced' => 0.04, 'food' => 0.12],
        ],
        'santai' => [
            'label' => 'Santai / Nugas Tenang',
            'desc' => 'Seimbang, creamy lembut, kafein sedang.',
            'target' => ['caffeine' => 3.0, 'bitter' => 2.4, 'sweet' => 3.0, 'creamy' => 4.4, 'iced' => 0.4, 'food' => 0.0],
            'weights' => ['caffeine' => 0.20, 'bitter' => 0.14, 'sweet' => 0.18, 'creamy' => 0.30, 'iced' => 0.06, 'food' => 0.12],
        ],
        'segar' => [
            'label' => 'Dingin & Segar',
            'desc' => 'Minuman es yang langsung menyegarkan.',
            'target' => ['caffeine' => 3.6, 'bitter' => 3.2, 'sweet' => 2.6, 'creamy' => 2.5, 'iced' => 1.0, 'food' => 0.0],
            'weights' => ['caffeine' => 0.14, 'bitter' => 0.12, 'sweet' => 0.12, 'creamy' => 0.10, 'iced' => 0.40, 'food' => 0.12],
        ],
        'manis' => [
            'label' => 'Manis & Creamy',
            'desc' => 'Kaya rasa susu, karamel, cokelat, atau gula aren.',
            'target' => ['caffeine' => 2.4, 'bitter' => 1.8, 'sweet' => 4.8, 'creamy' => 4.6, 'iced' => 0.6, 'food' => 0.0],
            'weights' => ['caffeine' => 0.08, 'bitter' => 0.12, 'sweet' => 0.36, 'creamy' => 0.30, 'iced' => 0.02, 'food' => 0.12],
        ],
        'ringan' => [
            'label' => 'Rendah Kafein',
            'desc' => 'Ramah lambung, nyaman diminum sore atau malam.',
            'target' => ['caffeine' => 0.8, 'bitter' => 1.8, 'sweet' => 4.0, 'creamy' => 4.5, 'iced' => 0.6, 'food' => 0.0],
            'weights' => ['caffeine' => 0.46, 'bitter' => 0.10, 'sweet' => 0.14, 'creamy' => 0.16, 'iced' => 0.02, 'food' => 0.12],
        ],
        'lapar' => [
            'label' => 'Teman Ngopi / Lapar',
            'desc' => 'Pastry hangat atau makanan pengganjal perut.',
            'target' => ['caffeine' => 0.0, 'bitter' => 1.0, 'sweet' => 2.0, 'creamy' => 2.5, 'iced' => 0.0, 'food' => 1.0],
            'weights' => ['caffeine' => 0.10, 'bitter' => 0.05, 'sweet' => 0.05, 'creamy' => 0.05, 'iced' => 0.05, 'food' => 0.70],
        ],
    ];

    /**
     * Kembalikan Top 3 rekomendasi menu sesuai mood, preferensi suhu, dan batas kafein.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recommend(Collection $products, string $mood, string $temp = 'bebas', string $caffPref = 'bebas', int $limit = 3, array $boostIds = []): array
    {
        $cfg = self::MOODS[$mood] ?? self::MOODS['santai'];
        $target = $cfg['target'];
        $w = $cfg['weights'];

        $pool = $products->filter(function (Product $p) use ($mood, $temp, $caffPref, $boostIds) {
            if ($p->stock <= 0) return false;
            if (in_array($p->id, $boostIds, true)) return true; // ditandai admin cocok untuk kondisi ini
            if ($mood !== 'lapar' && $temp === 'panas' && $p->category !== 'Panas') return false;
            if ($mood !== 'lapar' && $temp === 'dingin' && $p->category !== 'Dingin') return false;
            if ($caffPref === 'rendah' && $p->caffeine_mg > 30) return false;
            if ($caffPref === 'ringan' && $p->caffeine_mg > 90) return false;
            return true;
        });

        if ($pool->isEmpty()) {
            $pool = $products->where('stock', '>', 0);
        }

        $ranked = $pool->map(function (Product $p) use ($mood, $target, $w, $boostIds) {
            // Normalisasi kafein 0..160 mg ke skala 0..5 agar sejajar dengan skala rasa 1..5
            $caffScale = min(5.0, ($p->caffeine_mg / 160) * 5.0);
            $simCaff = 1 - abs($caffScale - $target['caffeine']) / 5.0;
            $simBit = 1 - abs($p->bitter_level - $target['bitter']) / 4.0;
            $simSwt = 1 - abs($p->sweet_level - $target['sweet']) / 4.0;
            $simCrm = 1 - abs($p->creamy_level - $target['creamy']) / 4.0;
            $simIce = 1 - abs(($p->iced ? 1.0 : 0.0) - $target['iced']);
            $simFood = 1 - abs(($p->isFood() ? 1.0 : 0.0) - $target['food']);

            $raw = ($simCaff * $w['caffeine'])
                + ($simBit * $w['bitter'])
                + ($simSwt * $w['sweet'])
                + ($simCrm * $w['creamy'])
                + ($simIce * $w['iced'])
                + ($simFood * $w['food']);

            $matchPct = (int) max(52, min(99, round($raw * 100) + (in_array($p->id, $boostIds, true) ? 12 : 0)));
            $suggested = $this->suggestOptions($p, $mood);
            $nut = $p->estimateNutrition($suggested);

            return [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category,
                'price' => $p->unitPrice($suggested),
                'image' => $p->imageUrl(),
                'match_pct' => $matchPct,
                'reason' => $this->buildReason($p, $mood, $nut),
                'suggested_options' => $suggested,
                'suggested_text' => variant_text($suggested),
                'nutrition' => $nut,
                'tagged' => in_array($p->id, $boostIds, true),
                'daily_caffeine_pct' => (int) min(100, round(($nut['caffeine'] / self::DAILY_CAFFEINE_LIMIT_MG) * 100)),
            ];
        })->sortByDesc(fn ($r) => ($r['tagged'] ? 1000 : 0) + $r['match_pct'])->values()->take($limit)->all();

        return $ranked;
    }

    private function suggestOptions(Product $p, string $mood): array
    {
        $desired = match ($mood) {
            'fokus' => ['Ukuran' => 'Large', 'Gula' => 'Tanpa', 'Es' => 'Sedikit'],
            'santai' => ['Ukuran' => 'Regular', 'Gula' => 'Sedikit', 'Es' => 'Normal'],
            'segar' => ['Ukuran' => 'Large', 'Gula' => 'Sedikit', 'Es' => 'Normal'],
            'manis' => ['Ukuran' => 'Regular', 'Gula' => 'Normal', 'Es' => 'Normal'],
            'ringan' => ['Ukuran' => 'Regular', 'Gula' => 'Sedikit', 'Es' => 'Normal'],
            'lapar' => ['Penyajian' => 'Hangatkan'],
            default => [],
        };

        return $p->normalizeOptions($desired);
    }

    private function buildReason(Product $p, string $mood, array $nut): string
    {
        return match ($mood) {
            'fokus' => "Kafein tinggi ({$nut['caffeine']} mg) dengan karakter pahit {$p->bitter_level}/5—pas untuk jaga fokus lembur.",
            'santai' => "Tekstur creamy {$p->creamy_level}/5 dengan kafein seimbang ({$nut['caffeine']} mg), nyaman untuk teman nugas.",
            'segar' => $p->iced
                ? "Disajikan dingin menyegarkan dengan {$nut['calories']} kkal dan gula {$nut['sugar']}g."
                : "Pilihan ringan dengan {$nut['calories']} kkal untuk menyegarkan suasana.",
            'manis' => "Profil manis {$p->sweet_level}/5 dan creamy {$p->creamy_level}/5—cocok buat kamu yang ingin rasa lembut memanjakan.",
            'ringan' => $nut['caffeine'] <= 20
                ? "Hampir bebas kafein ({$nut['caffeine']} mg), sangat aman diminum sore atau malam tanpa bikin deg-degan."
                : "Kafein ringan ({$nut['caffeine']} mg, {$this->pct($nut['caffeine'])}% batas harian), tetap lembut di lambung.",
            'lapar' => "Mengenyangkan ({$nut['calories']} kkal) dan cocok dipadukan dengan kopi favoritmu.",
            default => "Seimbang untuk dinikmati kapan saja ({$nut['caffeine']} mg kafein, {$nut['calories']} kkal).",
        };
    }

    private function pct(int $caff): int
    {
        return (int) round(($caff / self::DAILY_CAFFEINE_LIMIT_MG) * 100);
    }
}
