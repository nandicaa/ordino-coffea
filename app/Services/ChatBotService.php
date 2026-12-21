<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Ordino Bot: penjawab pertama di chat privat "Kasir / Barista" (seperti chat penjual di marketplace).
 * - Pelanggan/tamu yang membuka tab Kasir / Barista dilayani bot dulu (mode "bot").
 * - Tombol/perintah "Hubungkan ke staf" membuat bot menyambungkan pelanggan ke kasir/barista (mode "staff"):
 *   bot berhenti membalas, pesan masuk ke Inbox Pelanggan staf. Pelanggan bisa "Kembali ke bot".
 * - Mode disimpan sebagai pesan sistem penanda di thread (tanpa kolom/migrasi baru):
 *   sender_key "system:handoff" = tersambung ke staf, "system:bot" = kembali ke bot.
 * - Selama mode bot, tanya-jawab hanya terlihat oleh pelanggan (kolom visible_to), jadi Inbox staf tetap bersih.
 *   Saat disambungkan, beberapa tanya-jawab terakhir dibuka untuk staf sebagai konteks.
 * - Di ruang Umum bot tetap bisa dipanggil dengan "@bot" (jawaban hanya terlihat penanya);
 *   "@bot hubungkan ke staf" dari Umum langsung menyambungkan ke thread Kasir / Barista miliknya.
 * - Jawaban dasar dari aturan (FAQ). Gemini dipakai hanya untuk pertanyaan di luar aturan, kalau GEMINI_API_KEY diisi.
 *   Gemini tidak pernah menerima data pelanggan; hanya info kedai dan daftar menu.
 * - Kalau Gemini gagal atau batas habis, bot jatuh ke jawaban aturan dan menawarkan "hubungkan ke staf".
 */
class ChatBotService
{
    public const NAME = 'Ordino Bot';
    public const KEY = 'bot:ordino';
    public const ROLE = 'Bot';
    /** Penanda di teks balasan supaya tampilan chat memunculkan tombol ke chat staf. */
    public const HANDOFF_MARK = 'Sudah kuteruskan ke staf';
    public const MARK_STAFF = 'system:handoff';
    public const MARK_BOT = 'system:bot';
    /** Setelah sekian jam tanpa pesan, percakapan kembali dilayani bot (sesi baru). */
    public const STAFF_SESSION_HOURS = 3;

    /** Saran pertanyaan untuk pelanggan saat dilayani bot di tab Kasir / Barista. */
    public const BOT_PROMPTS = [
        'Jam buka hari ini?',
        'Status pesananku',
        'Rekomendasi menu sesuai cuaca',
        'Cara reservasi meja',
        'Hubungkan ke staf',
    ];

    public function enabled(): bool { return Setting::get('bot_enabled', '1') === '1'; }

    /** Pesan ini untuk bot? (@bot di awal atau di mana saja, atau /bot). */
    public function isForBot(string $body): bool
    {
        return (bool) preg_match('/(^|\s)[@\/]bot\b/i', $body);
    }

    /** Perintah pelanggan untuk minta disambungkan ke staf. */
    public function wantsStaff(string $body): bool
    {
        $q = Str::lower($this->stripMention($body));
        return (bool) preg_match('/\b(hubung\w*|sambung\w*|bicara|ngobrol|chat|tanya)\b.*\b(staf|staff|admin|kasir|barista|orang|manusia|cs)\b|\b(staf|staff|manusia|cs)\b/', $q);
    }

    /** Perintah pelanggan untuk kembali dilayani bot (saat tersambung ke staf). */
    public function wantsBot(string $body): bool
    {
        return (bool) preg_match('/^\s*(\/bot|@bot|kembali ke bot|balik ke bot)\s*$/i', $body);
    }

    /**
     * Mode thread privat pelanggan di tab Kasir / Barista: 'bot' atau 'staff'.
     * Staff kalau penanda terakhir = disambungkan, atau staf sudah membalas setelah penanda "kembali ke bot".
     * Otomatis kembali ke 'bot' kalau tidak ada pesan selama STAFF_SESSION_HOURS jam.
     */
    public function threadMode(string $threadKey): string
    {
        $base = ChatMessage::where('room', 'barista')->where('thread_key', $threadKey);
        $last = (clone $base)->latest('id')->first();
        if (! $last) return 'bot';
        if ($last->created_at && $last->created_at->lt(now()->subHours(self::STAFF_SESSION_HOURS))) return 'bot';

        $mark = (clone $base)->where(function ($w) use ($threadKey) {
            $w->whereIn('sender_key', [self::MARK_STAFF, self::MARK_BOT])
                ->orWhere(fn ($s) => $s->where('source', 'web')->whereNull('visible_to')->where('sender_key', '!=', $threadKey)
                    ->where(fn ($k) => $k->where('sender_key', 'like', 'cashier:%')->orWhere('sender_key', 'like', 'admin:%')));
        })->latest('id')->first();

        return ($mark && $mark->sender_key !== self::MARK_BOT) ? 'staff' : 'bot';
    }

    /** Pesan sapaan bot (tidak disimpan) untuk thread yang baru/sepi. */
    public function greetingPayload(array $me): array
    {
        $now = now();
        return [
            'id' => 0, 'sender_key' => self::KEY, 'mine' => false, 'can_edit' => false, 'can_delete' => false, 'edited' => false,
            'nickname' => self::NAME, 'role_label' => self::ROLE, 'room' => 'barista', 'thread_key' => $me['key'], 'topic' => 'umum',
            'body' => $this->intro($me), 'source' => 'bot', 'delivery_status' => 'delivered', 'tcp_synced' => true,
            'time' => $now->format('H:i'), 'date' => $now->format('d/m/Y'), 'reply_to' => null, 'reactions' => [],
            'is_bot' => true, 'only_me' => true, 'avatar' => null, 'virtual' => true,
        ];
    }

    /**
     * Sambungkan pelanggan ke staf: buka tanya-jawab bot 30 menit terakhir untuk staf sebagai konteks,
     * lalu tulis penanda "tersambung" yang terlihat oleh pelanggan dan staf.
     */
    public function connectToStaff(array $me, bool $fromUmum = false): ChatMessage
    {
        if ($fromUmum) {
            $asked = ChatMessage::where('room', 'umum')->where('sender_key', $me['key'])->where('visible_to', $me['key'])
                ->where('created_at', '>=', now()->subMinutes(30))->latest('id')->limit(5)->get()
                ->first(fn ($m) => ! $this->wantsStaff($m->body));
            $askedText = $asked ? $this->stripMention($asked->body) : '';
            // Dari ruang Umum: buat pesan pembuka atas nama pelanggan di thread privatnya supaya staf tahu siapa yang minta.
            ChatMessage::create([
                'sender_key' => $me['key'], 'nickname' => $me['nickname'], 'role_label' => $me['label'] ?? $me['role'],
                'room' => 'barista', 'thread_key' => $me['key'], 'topic' => 'umum',
                'body' => '(Dari ruang Umum) Halo, saya butuh bantuan staf.' . ($askedText !== '' ? ' Pertanyaan saya: ' . Str::limit($askedText, 300) : ''),
                'source' => 'web', 'delivery_status' => 'delivered', 'tcp_synced' => true,
            ]);
        }
        $recent = ChatMessage::where('room', 'barista')->where('thread_key', $me['key'])->where('visible_to', $me['key'])
            ->where('created_at', '>=', now()->subMinutes(30))->latest('id')->limit(6)->get();
        $topic = $recent->first(fn ($m) => $m->sender_key === $me['key'] && ! $this->wantsStaff($m->body));
        if ($recent->isNotEmpty()) {
            ChatMessage::whereIn('id', $recent->pluck('id'))->update(['visible_to' => null]);
        }
        $open = Setting::isOpenNow();
        $body = "Ordino Bot menyambungkan {$me['nickname']} ke Kasir / Barista."
            . ($topic ? ' Pertanyaan: "' . Str::limit($topic->body, 160) . '".' : '')
            . ($open ? ' Mohon tunggu, staf akan segera membalas.' : ' Kedai sedang tutup, staf akan membalas saat jam buka (' . Setting::get('hours') . ').');
        return $this->marker($me, self::MARK_STAFF, $body);
    }

    /** Pelanggan kembali dilayani bot. */
    public function backToBot(array $me): ChatMessage
    {
        return $this->marker($me, self::MARK_BOT, "{$me['nickname']} kembali dilayani Ordino Bot. Staf tidak menerima pesan berikutnya sampai disambungkan lagi.");
    }

    private function marker(array $me, string $key, string $body): ChatMessage
    {
        return ChatMessage::create([
            'sender_key' => $key, 'nickname' => self::NAME, 'role_label' => 'Sistem', 'room' => 'barista',
            'thread_key' => $me['key'], 'topic' => 'umum', 'body' => $body,
            'source' => 'system', 'delivery_status' => 'delivered', 'tcp_synced' => true,
        ]);
    }

    public function stripMention(string $body): string
    {
        return trim(preg_replace('/(^|\s)[@\/]bot\b[:,]?/i', ' ', $body));
    }

    /**
     * Jawab pertanyaan. $me = identitas chat penanya (key, nickname, role, id, is_guest).
     * Mengembalikan ['text' => ..., 'handoff' => bool, 'source' => 'rules'|'gemini'|'fallback'].
     */
    public function answer(string $question, array $me): array
    {
        $q = Str::lower($this->stripMention($question));
        $q = preg_replace('/\s+/', ' ', $q);

        if ($q === '' || preg_match('/^(halo|hai|hi|hello|pagi|siang|sore|malam|permisi|tolong|bantu)\b/', $q) && mb_strlen($q) < 25) {
            return $this->rules($this->intro($me));
        }
        if ($this->wantsStaff($question)) {
            return $this->handoff($question, $me);
        }
        if (preg_match('/\b(status|pesanan\w*|order\w*|sudah jadi|udah jadi|kapan jadi|berapa lama|eta)\b|#?od\d{3,}/', $q)) {
            return $this->rules($this->orderStatus($q, $me));
        }
        if (preg_match('/\b(reservasi|booking|book|pesan meja|tempat duduk|meja)\b/', $q)) {
            return $this->rules($this->reservation());
        }
        if (preg_match('/\b(jam|buka|tutup|operasional|libur)\b/', $q)) {
            return $this->rules($this->hours());
        }
        if (preg_match('/\b(stempel|stamp|voucher|promo|diskon|poin)\b/', $q)) {
            return $this->rules($this->stamps());
        }
        if (preg_match('/\b(bayar|pembayaran|qris|gopay|transfer|tunai|cash|va)\b/', $q)) {
            return $this->rules('Bisa bayar online (QRIS, GoPay, ShopeePay, Virtual Account, kartu) atau bayar di kasir (tunai/QRIS kedai). Selesaikan pembayaran dalam 15 menit supaya pesanan tidak batal otomatis. Pesanan mulai dibuat setelah lunas.');
        }
        if (preg_match('/\b(alamat|lokasi|dimana|di mana|maps|arah)\b/', $q)) {
            $addr = Setting::get('address');
            return $this->rules($addr ? "Ordino ada di {$addr}." : 'Alamat kedai belum diisi admin. Pilih "hubungkan ke staf" untuk bertanya langsung.');
        }
        if (preg_match('/\b(rekomendasi|rekomen|saran|enak|cocok|cuaca|hujan|panas|gerah|dingin|mendung|menu|minum|kopi)\b/', $q)) {
            return $this->rules($this->recommendation());
        }
        if (preg_match('/\b(antar|delivery|gofood|grabfood|kirim)\b/', $q)) {
            return $this->rules('Saat ini Ordino belum melayani pengantaran. Kamu bisa pesan lewat website lalu ambil di kasir, atau makan di tempat.');
        }

        // Di luar aturan: coba Gemini (kalau ada kunci), lalu jatuh ke jawaban cadangan.
        $ai = $this->gemini($this->stripMention($question), $me);
        if ($ai !== null) {
            if (str_contains($ai, '[STAF]')) return $this->handoff($question, $me);
            return ['text' => $ai, 'handoff' => false, 'source' => 'gemini'];
        }
        return ['text' => 'Maaf, aku belum bisa menjawab itu. Aku bisa bantu soal jam buka, reservasi meja, status pesananmu, pembayaran, kartu stempel, dan rekomendasi menu. Atau pilih "hubungkan ke staf" supaya kasir/barista yang menjawab.', 'handoff' => false, 'source' => 'fallback'];
    }

    private function rules(string $text): array
    {
        return ['text' => $text, 'handoff' => false, 'source' => 'rules'];
    }

    private function intro(array $me): string
    {
        $name = Str::before($me['nickname'] ?? 'kak', ' ');
        return "Halo {$name}! Aku Ordino Bot, yang membalas duluan di sini. Tanya saja soal jam buka, reservasi meja, status pesananmu, pembayaran, kartu stempel, atau rekomendasi menu sesuai cuaca. Mau ngobrol langsung dengan kasir/barista? Tekan \"Hubungkan ke staf\", nanti aku sambungkan.";
    }

    private function hours(): string
    {
        $open = Setting::isOpenNow() ? 'Sekarang sedang buka.' : 'Sekarang sedang tutup.';
        $res = str_replace(':', '.', (string) Setting::get('res_open')) . ' sampai ' . str_replace(':', '.', (string) Setting::get('res_close'));
        return 'Jam buka: ' . Setting::get('hours') . ". {$open} Reservasi meja bisa untuk jam {$res}.";
    }

    private function reservation(): string
    {
        $hold = Setting::int('hold_minutes', 15);
        $res = str_replace(':', '.', (string) Setting::get('res_open')) . ' sampai ' . str_replace(':', '.', (string) Setting::get('res_close'));
        return "Cara reservasi: masuk ke akunmu, buka menu Reservasi, pilih tanggal, jumlah orang, area (Dalam/Teras), dan jam tiba (jam {$res}). Meja ditahan {$hold} menit dari jam tiba. Kamu juga bisa reservasi sekaligus saat checkout pesanan.";
    }

    private function stamps(): string
    {
        $l = app(LoyaltyService::class);
        if (! $l->enabled()) return 'Kartu stempel sedang tidak aktif. Pantau terus info promo dari kedai ya.';
        return 'Kartu stempel: dapat 1 stempel untuk setiap pesanan yang lunas dan selesai dengan total minimal ' . rp($l->minSpend()) . '. Kumpulkan ' . $l->target() . ' stempel untuk voucher ' . $l->rewardLabel() . '. Cek kartumu di halaman Akun saya, dan pilih voucher saat checkout.';
    }

    private function recommendation(): string
    {
        $products = Product::catalog()->with('groups.options')->get();
        $weatherSvc = app(WeatherService::class);
        $w = $weatherSvc->current();
        $list = $w ? $weatherSvc->recommend($products, $w, 3) : app(CoffeeMatcherService::class)->recommend($products, 'santai', 'bebas', 'bebas', 3);
        if (! $list) return 'Menu sedang habis semua. Coba lagi nanti ya.';
        $names = collect($list)->map(fn ($r) => $r['name'] . ' (' . rp($r['price']) . ')')->implode(', ');
        $lead = $w ? "{$w['label']} di {$w['city']}, {$w['temp']}°C. Cocok dengan {$w['title']}: " : 'Rekomendasi barista hari ini: ';
        return $lead . $names . '. Mau yang sesuai suasana hati? Coba fitur "Cari Sesuai Mood" di halaman Menu.';
    }

    /** Status pesanan: hanya pesanan milik akun penanya sendiri. */
    private function orderStatus(string $q, array $me): string
    {
        if (($me['role'] ?? '') !== 'Pelanggan' || empty($me['id'])) {
            return ($me['role'] ?? '') === 'Tamu'
                ? 'Untuk cek status pesanan, masuk dulu ke akunmu. Setelah masuk, tanya lagi "status pesananku", atau buka halaman Pesanan.'
                : 'Status pesanan pelanggan bisa dilihat di panel kasir/barista.';
        }
        $orders = Order::where('customer_id', $me['id']);
        if (preg_match('/#?(od\d{3,})/i', $q, $m)) {
            $o = (clone $orders)->where('order_code', strtoupper($m[1]))->first();
            if (! $o) return 'Aku tidak menemukan pesanan ' . strtoupper($m[1]) . ' di akunmu. Cek lagi nomornya di halaman Pesanan.';
            return $this->describe($o);
        }
        $active = (clone $orders)->whereNotIn('order_status', ['selesai', 'dibatalkan'])->latest('id')->limit(3)->get();
        if ($active->isEmpty()) {
            $last = (clone $orders)->latest('id')->first();
            return $last ? 'Tidak ada pesanan yang sedang berjalan. Pesanan terakhirmu ' . $this->describe($last) : 'Kamu belum punya pesanan. Yuk pesan dari halaman Menu!';
        }
        return $active->map(fn (Order $o) => $this->describe($o))->implode(' ');
    }

    private function describe(Order $o): string
    {
        $text = "#{$o->order_code}: " . $o->customerStageLabel();
        if ($o->payment_status === 'menunggu') $text .= ', bayar sebelum ' . $o->payment_expires_at->format('H.i');
        if (in_array($o->customerStage(), ['diterima', 'diracik'], true) && ($left = $o->etaMinutesLeft()) !== null) {
            $text .= $left > 0 ? ", perkiraan siap {$left} menit lagi" : ', sebentar lagi siap';
        }
        return $text . '.';
    }

    /** Minta disambungkan ke staf. Penyambungan sendiri dilakukan controller lewat connectToStaff(). */
    private function handoff(string $question, array $me): array
    {
        if (in_array($me['role'] ?? '', ['Admin', 'Barista'], true)) {
            return $this->rules('Kamu sudah staf. Pertanyaan pelanggan masuk ke tab Inbox Pelanggan.');
        }
        return ['text' => self::HANDOFF_MARK . '. Kamu sekarang tersambung ke Kasir / Barista.', 'handoff' => true, 'source' => 'rules'];
    }

    /** Balasan di ruang Umum setelah "@bot hubungkan ke staf": chat privat dengan staf dibuka di tab Kasir / Barista. */
    public function umumHandoffText(): string
    {
        return self::HANDOFF_MARK . '. Lanjutkan di tab "Kasir / Barista", kamu sudah tersambung dan staf akan membalas di sana.';
    }

    /** Jawaban Gemini untuk pertanyaan bebas. Null kalau tidak ada kunci, kena batas, atau gagal. */
    public function gemini(string $question, array $me): ?string
    {
        $key = config('services.gemini.key');
        if (! $key || $question === '') return null;
        // Batas per pengguna dan total per hari supaya kuota gratis tidak cepat habis.
        if (RateLimiter::tooManyAttempts('bot-ai:' . $me['key'], 5) || RateLimiter::tooManyAttempts('bot-ai:all', 200)) return null;
        RateLimiter::hit('bot-ai:' . $me['key'], 60);
        RateLimiter::hit('bot-ai:all', 86400);

        $menu = Product::catalog()->get()->map(fn ($p) => "- {$p->name} ({$p->category}, " . rp($p->price) . ($p->stock > 0 ? '' : ', habis') . ')')->implode("\n");
        $w = app(WeatherService::class)->current();
        $facts = implode("\n", [
            'Nama kedai: Ordino Coffee (specialty coffee).',
            'Jam buka: ' . Setting::get('hours') . '. Sekarang ' . (Setting::isOpenNow() ? 'buka' : 'tutup') . '.',
            'Alamat: ' . (Setting::get('address') ?: 'belum diisi'),
            'Reservasi meja lewat menu Reservasi, jam ' . Setting::get('res_open') . '-' . Setting::get('res_close') . ', meja ditahan ' . Setting::get('hold_minutes') . ' menit.',
            'Pembayaran: online (QRIS, e-wallet, VA, kartu) atau di kasir. Bayar dalam 15 menit. Tidak ada layanan antar.',
            'Kartu stempel: ' . $this->stamps(),
            $w ? "Cuaca sekarang di {$w['city']}: {$w['label']}, {$w['temp']}°C." : 'Cuaca: tidak tersedia.',
            "Menu:\n" . $menu,
        ]);
        $system = "Kamu Ordino Bot, asisten live chat kedai kopi Ordino Coffee. Jawab dalam bahasa Indonesia yang ramah, maksimal 3 kalimat, teks biasa tanpa markdown. "
            . "Jawab HANYA berdasarkan fakta di bawah. Jangan mengarang harga, promo, atau kebijakan. Kamu tidak punya akses ke data pesanan atau data pelanggan. "
            . "Kalau pertanyaan tidak bisa dijawab dari fakta ini, butuh tindakan staf, atau berupa keluhan, balas persis: [STAF]\n\nFakta:\n" . $facts;

        try {
            $model = config('services.gemini.model', 'gemini-3.5-flash-lite');
            $res = Http::timeout(config('services.gemini.timeout', 8))->withHeaders(['x-goog-api-key' => $key])->acceptJson()
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'systemInstruction' => ['parts' => [['text' => $system]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => Str::limit($question, 500)]]]],
                    'generationConfig' => ['maxOutputTokens' => 220, 'temperature' => 0.3],
                ]);
            if (! $res->successful()) {
                Log::info('Gemini bot gagal: HTTP ' . $res->status());
                return null;
            }
            $text = trim((string) collect($res->json('candidates.0.content.parts', []))->pluck('text')->implode(''));
            $text = trim(str_replace(['**', '__', '`'], '', $text));
            return $text !== '' ? Str::limit($text, 600) : null;
        } catch (Throwable $e) {
            Log::info('Gemini bot gagal: ' . $e->getMessage());
            return null;
        }
    }

    /** Simpan balasan bot yang hanya terlihat oleh penanya. */
    public function reply(array $me, string $text, ?int $replyToId = null, string $room = 'umum', ?string $threadKey = null): ChatMessage
    {
        return ChatMessage::create([
            'sender_key' => self::KEY, 'nickname' => self::NAME, 'role_label' => self::ROLE, 'room' => $room,
            'thread_key' => $threadKey, 'visible_to' => $me['key'], 'topic' => 'umum', 'body' => $text, 'reply_to_id' => $replyToId,
            'source' => 'bot', 'delivery_status' => 'delivered', 'tcp_synced' => true,
        ]);
    }
}
