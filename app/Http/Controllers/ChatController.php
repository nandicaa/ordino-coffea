<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\ChatMessage;
use App\Services\ChatBotService;
use App\Models\ChatPresence;
use App\Models\Customer;
use App\Models\StaffGroupMember;
use App\Services\ChatBridgeService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Mengelola Live Chat minimalis "Ordino Barista Lounge":
 * - /chat/umum      : Ruang publik (terhubung 2-arah ke TCP Chat Server internal)
 * - /chat/barista   : Pelanggan -> dijawab Ordino Bot dulu, lalu bot menyambungkan ke Kasir/Barista; Barista -> inbox Pelanggan; Admin -> privat 1-on-1 ke Kasir terpilih
 * - /chat/admin     : Pelanggan -> privat ke Admin; Admin -> inbox Pelanggan; Barista -> privat 1-on-1 dengan Admin
 * - /chat/grup-staf : Grup internal khusus Admin & para Kasir/Barista yang diundang (Admin bisa invite kasir baru)
 */
class ChatController extends Controller
{
    private function identity(Request $r): array
    {
        $u = $r->user();
        if ($u) {
            $role = $u->isAdmin() ? 'Admin' : ($u->isCashier() ? 'Barista' : 'Pelanggan');
            return [
                'id' => (int) $u->id,
                'key' => $u->roleKey() . ':' . $u->id,
                'nickname' => $u->name,
                'role' => $role,
                'label' => $u->isCashier() ? $u->roleLabel() : $role, // label tampilan: Kasir atau Barista
                'is_guest' => false,
            ];
        }

        if (! $r->session()->has('chat_guest_id')) {
            $code = strtoupper(Str::random(4));
            $r->session()->put('chat_guest_id', 'guest:' . strtolower($code) . '-' . Str::random(4));
            $r->session()->put('chat_guest_nick', 'Tamu-' . $code);
        }

        return [
            'id' => null,
            'key' => (string) $r->session()->get('chat_guest_id'),
            'nickname' => (string) $r->session()->get('chat_guest_nick', 'Tamu'),
            'role' => 'Tamu',
            'is_guest' => true,
        ];
    }

    private function validRoom(?string $room): string
    {
        $allowed = ['umum', 'barista', 'admin', 'grup-staf'];
        $key = strtolower((string) $room);
        return in_array($key, $allowed, true) ? $key : 'umum';
    }

    /** Daftar tab ruang yang tampil sesuai peran (Admin, Barista, atau Pelanggan/Tamu). */
    public static function visibleRoomsForRole(string $role): array
    {
        $cfg = config('chat.rooms', []);

        if ($role === 'Admin') {
            return [
                'umum' => $cfg['umum'],
                'barista' => [
                    'label' => 'Privat Kasir',
                    'private' => true,
                    'desc' => 'Hubungi kasir/barista secara privat 1-on-1 (hanya terlihat oleh Admin & kasir terpilih).',
                    'prompts' => [],
                ],
                'grup-staf' => $cfg['grup-staf'],
            ];
        }

        if ($role === 'Barista') {
            return [
                'umum' => $cfg['umum'],
                'barista' => [
                    'label' => 'Inbox Pelanggan',
                    'private' => true,
                    'desc' => 'Obrolan privat masuk dari pelanggan & tamu.',
                    'prompts' => [],
                ],
                'admin' => [
                    'label' => 'Privat Admin',
                    'private' => true,
                    'desc' => 'Obrolan privat 1-on-1 dengan Admin (tidak terlihat oleh kasir lain maupun pelanggan).',
                    'prompts' => [
                        'Halo Admin, izin lapor update operasional shift hari ini.',
                        'Admin, stok bahan kopi perlu restock segera.',
                    ],
                ],
                'grup-staf' => $cfg['grup-staf'],
            ];
        }

        return [
            'umum' => $cfg['umum'],
            'barista' => $cfg['barista'],
        ];
    }

    private function isCashierInvited(?int $cashierId): bool
    {
        if (! $cashierId) {
            return false;
        }
        return StaffGroupMember::where('cashier_id', $cashierId)->exists();
    }

    /** Daftar anggota Grup Staf & daftar kasir yang belum diundang. */
    private function staffGroupPayload(): array
    {
        $admins = Admin::orderBy('name')->get()->map(fn (Admin $a) => [
            'id' => $a->id,
            'name' => $a->name,
            'role' => 'Admin',
            'avatar' => $a->photoUrl(),
            'removable' => false,
        ])->all();

        $memberIds = StaffGroupMember::pluck('cashier_id')->all();
        $allCashiers = Cashier::orderBy('name')->get();

        $invitedCashiers = $allCashiers
            ->whereIn('id', $memberIds)
            ->map(fn (Cashier $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'shift' => $c->shift ?: 'Reguler',
                'role' => 'Kasir',
                'avatar' => $c->photoUrl(),
                'removable' => true,
            ])->values()->all();

        $invitable = $allCashiers
            ->whereNotIn('id', $memberIds)
            ->map(fn (Cashier $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'shift' => $c->shift ?: 'Reguler',
                'email' => $c->email,
                'avatar' => $c->photoUrl(),
            ])->values()->all();

        return [
            'members' => array_merge($admins, $invitedCashiers),
            'invitable' => $invitable,
        ];
    }

    /** Daftar semua kasir untuk DM privat 1-on-1 dari Admin (bisa langsung chat kasir baru walau belum ada pesan). */
    private function listCashierDmThreads(): array
    {
        $rows = ChatMessage::where('room', 'staff_dm')
            ->whereNotNull('thread_key')
            ->orderByDesc('id')
            ->get();

        $stats = [];
        foreach ($rows as $m) {
            $tk = (string) $m->thread_key;
            if (! isset($stats[$tk])) {
                $stats[$tk] = [
                    'count' => 0,
                    'last_id' => (int) $m->id,
                    'last_body' => mb_strimwidth($m->body, 0, 70, '…'),
                    'last_time' => $m->created_at?->format('H:i') ?? '',
                ];
            }
            $stats[$tk]['count']++;
        }

        return Cashier::orderBy('name')->get()->map(function (Cashier $c) use ($stats) {
            $tk = 'cashier:' . $c->id;
            $stat = $stats[$tk] ?? null;
            return [
                'thread_key' => $tk,
                'nickname' => $c->name,
                'role_label' => $c->positionLabel() . ($c->shift ? ' · ' . $c->shift : ''),
                'count' => (int) ($stat['count'] ?? 0),
                'last_body' => $stat['last_body'] ?? 'Belum ada pesan — klik untuk mulai obrolan privat',
                'last_time' => $stat['last_time'] ?? '',
                'last_id' => (int) ($stat['last_id'] ?? 0),
            ];
        })->sortByDesc('last_id')->values()->map(function ($row) {
            unset($row['last_id']);
            return $row;
        })->all();
    }

    /** Daftar percakapan privat masuk dari pelanggan/tamu untuk Admin (/chat/admin) atau Barista (/chat/barista). */
    private function listCustomerThreads(string $storageRoom): array
    {
        $rows = ChatMessage::where('room', $storageRoom)
            ->whereNotNull('thread_key')
            ->whereNull('visible_to') // tanya-jawab pelanggan dengan bot tidak masuk Inbox staf
            ->orderByDesc('id')
            ->get();

        $grouped = [];
        $decided = [];
        foreach ($rows as $m) {
            $tk = (string) $m->thread_key;
            if (! isset($grouped[$tk])) {
                $grouped[$tk] = [
                    'thread_key' => $tk,
                    'nickname' => $m->nickname,
                    'role_label' => $m->role_label,
                    'last_body' => mb_strimwidth($m->body, 0, 70, '…'),
                    'last_time' => $m->created_at?->format('H:i') ?? '',
                    'count' => 0,
                    'owner_found' => false,
                    'waiting' => false, // true = bot baru menyambungkan dan belum dibalas staf
                ];
            }
            $grouped[$tk]['count']++;
            if (! isset($decided[$tk])) {
                $isStaffMsg = $m->source === 'web' && (str_starts_with((string) $m->sender_key, 'cashier:') || str_starts_with((string) $m->sender_key, 'admin:'));
                if ($m->sender_key === ChatBotService::MARK_STAFF) {
                    $grouped[$tk]['waiting'] = true;
                    $decided[$tk] = true;
                } elseif ($m->sender_key === ChatBotService::MARK_BOT || $isStaffMsg) {
                    $decided[$tk] = true;
                }
            }
            if (! $grouped[$tk]['owner_found'] && $m->sender_key === $tk) {
                $grouped[$tk]['nickname'] = $m->nickname;
                $grouped[$tk]['role_label'] = $m->role_label;
                $grouped[$tk]['owner_found'] = true;
            }
        }

        return array_values(array_map(function ($item) {
            unset($item['owner_found']);
            return $item;
        }, $grouped));
    }

    /**
     * Petakan tab URL (umum / barista / admin / grup-staf) + peran pengguna ->
     * storage_room, thread_key, hak akses, daftar thread, dan info grup staf.
     */
    private function resolveContext(string $roomTab, array $me, ?string $requestedThread = null): array
    {
        $base = [
            'room_tab' => $roomTab,
            'storage_room' => 'umum',
            'is_private' => false,
            'is_handler' => false,
            'is_group' => false,
            'can_access' => true,
            'can_manage_group' => false,
            'active_thread' => null,
            'threads' => [],
            'thread_label' => 'Inbox Privat',
            'group' => null,
            'chat_mode' => null, // khusus pelanggan di tab Kasir / Barista: 'bot' atau 'staff'
        ];

        // 1. Ruang Publik Umum
        if ($roomTab === 'umum') {
            return $base;
        }

        // 2. Grup Staf (Khusus Admin + Kasir yang sudah diundang)
        if ($roomTab === 'grup-staf') {
            $base['storage_room'] = 'grup-staf';
            $base['is_private'] = true;
            $base['is_group'] = true;

            if ($me['role'] === 'Admin') {
                $base['can_manage_group'] = true;
                $base['group'] = $this->staffGroupPayload();
                return $base;
            }

            if ($me['role'] === 'Barista') {
                $invited = $this->isCashierInvited($me['id']);
                $base['can_access'] = $invited;
                $base['group'] = $invited ? $this->staffGroupPayload() : null;
                return $base;
            }

            $base['can_access'] = false;
            return $base;
        }

        // 3. Tab "barista":
        //    - Admin      -> Privat 1-on-1 ke Kasir terpilih (storage_room = 'staff_dm')
        //    - Barista    -> Inbox privat dari Pelanggan/Tamu (storage_room = 'barista')
        //    - Pelanggan  -> Privat 1-on-1 dengan Barista (storage_room = 'barista')
        if ($roomTab === 'barista') {
            $base['is_private'] = true;

            if ($me['role'] === 'Admin') {
                $threads = $this->listCashierDmThreads();
                $validKeys = array_column($threads, 'thread_key');
                $req = trim((string) $requestedThread);
                $base['storage_room'] = 'staff_dm';
                $base['is_handler'] = true;
                $base['threads'] = $threads;
                $base['thread_label'] = 'Pilih Kasir';
                $base['active_thread'] = ($req !== '' && in_array($req, $validKeys, true)) ? $req : ($validKeys[0] ?? null);
                return $base;
            }

            if ($me['role'] === 'Barista') {
                $threads = $this->listCustomerThreads('barista');
                $validKeys = array_column($threads, 'thread_key');
                $req = trim((string) $requestedThread);
                $base['storage_room'] = 'barista';
                $base['is_handler'] = true;
                $base['threads'] = $threads;
                $base['thread_label'] = 'Inbox Pelanggan';
                $base['active_thread'] = ($req !== '' && in_array($req, $validKeys, true)) ? $req : ($validKeys[0] ?? null);
                return $base;
            }

            $base['storage_room'] = 'barista';
            $base['active_thread'] = $me['key'];
            $bot = app(ChatBotService::class);
            $base['chat_mode'] = $bot->enabled() ? $bot->threadMode($me['key']) : 'staff';
            return $base;
        }

        // 4. Tab "admin" (khusus Barista untuk chat privat 1-on-1 dengan Admin):
        $base['is_private'] = true;
        if ($me['role'] === 'Barista') {
            $base['storage_room'] = 'staff_dm';
            $base['active_thread'] = $me['key'];
            return $base;
        }

        $base['can_access'] = false;
        return $base;
    }

    public function index(Request $r, ChatBridgeService $bridge, ?string $room = null)
    {
        $activeRoom = $this->validRoom($room ?: $r->query('room'));
        $me = $this->identity($r);
        $this->touchPresence($me, false);

        $rooms = self::visibleRoomsForRole($me['role']);
        if (! isset($rooms[$activeRoom])) {
            if ($me['role'] === 'Admin' && $activeRoom === 'admin') {
                return redirect()->route('chat.room', 'barista');
            }
            abort(403, 'Ruang ini tidak tersedia untuk akun kamu.');
        }

        $requestedThread = trim((string) $r->query('thread', ''));
        $ctx = $this->resolveContext($activeRoom, $me, $requestedThread);
        // Untuk Admin/Barista di Inbox Pelanggan / Privat Kasir, mulai dari Daftar Nama kecuali ?thread= dibuka
        $initialThread = ($ctx['is_handler'] && ! $ctx['is_group'])
            ? ($requestedThread !== '' && $ctx['active_thread'] === $requestedThread ? $requestedThread : '')
            : ($ctx['active_thread'] ?? '');

        return view('chat', [
            'me' => $me,
            'tcp' => $bridge->status(true),
            'activeRoom' => $activeRoom,
            'roomInfo' => $rooms[$activeRoom],
            'rooms' => $rooms,
            'reactions' => config('chat.reactions'),
            'ctx' => $ctx,
            'initialThread' => $initialThread,
            'prompts' => $this->promptsFor($activeRoom, $ctx, $rooms),
        ]);
    }

    /** Polling state real-time per ruang dengan isolasi privasi penuh. */
    public function state(Request $r, ChatBridgeService $bridge)
    {
        $me = $this->identity($r);
        $active = $r->boolean('active', true);

        if ($active) {
            $this->touchPresence($me, null);
        }

        ChatPresence::where('source', 'web')->where('last_seen_at', '<', now()->subSeconds(45))->delete();
        ChatPresence::where('source', 'tcp_client')->where('last_seen_at', '<', now()->subMinutes(15))->delete();
        ChatPresence::whereIn('nickname', ['Ordino-Web', 'Ordino-Web-Bridge'])->delete();

        $roomTab = $this->validRoom($r->query('room', 'umum'));
        $visibleRooms = self::visibleRoomsForRole($me['role']);
        if (! isset($visibleRooms[$roomTab])) {
            return response()->json(['error' => 'Ruang ini tidak tersedia untuk akun kamu.'], 403);
        }

        $topic = (string) $r->query('topic', 'semua');
        $q = trim((string) $r->query('q', ''));
        $limit = min(150, max(20, (int) $r->query('limit', 100)));
        $ctx = $this->resolveContext($roomTab, $me, (string) $r->query('thread', ''));

        $messages = [];
        $canFetch = $ctx['can_access'] && (! $ctx['is_private'] || $ctx['is_group'] || $ctx['active_thread'] !== null);
        if ($canFetch) {
            $query = ChatMessage::with('replyTo')
                ->where('room', $ctx['storage_room'])
                ->visibleFor($me['key'])
                ->when($ctx['is_private'] && ! $ctx['is_group'], fn ($qb) => $qb->where('thread_key', $ctx['active_thread']))
                ->when($topic !== '' && $topic !== 'semua', fn ($qb) => $qb->where('topic', $topic))
                ->when($q !== '', fn ($qb) => $qb->where(function ($sub) use ($q) {
                    $sub->where('body', 'like', "%{$q}%")->orWhere('nickname', 'like', "%{$q}%");
                }))
                ->latest('id')
                ->limit($limit);

            $isAdmin = $me['role'] === 'Admin';
            $messages = $query->get()->reverse()->values()->map(fn (ChatMessage $m) => $m->toLoungeArray($me['key'], $isAdmin))->all();
        }

        // Pelanggan di tab Kasir / Barista yang sedang dilayani bot: tampilkan sapaan bot kalau percakapan baru/sepi.
        if ($ctx['chat_mode'] === 'bot' && $q === '') {
            $lastAt = ChatMessage::where('room', 'barista')->where('thread_key', $me['key'])->max('created_at');
            if (! $lastAt || now()->diffInHours($lastAt, true) >= ChatBotService::STAFF_SESSION_HOURS) {
                $messages[] = app(ChatBotService::class)->greetingPayload($me);
            }
        }

        // Lampirkan URL foto profil untuk setiap pengirim pesan & daftar thread inbox (tanpa N+1)
        $avatarKeys = array_merge(
            array_column($messages, 'sender_key'),
            array_column($ctx['threads'], 'thread_key')
        );
        $avatars = $this->resolveAvatarMap($avatarKeys);
        foreach ($messages as &$mItem) {
            $mItem['avatar'] = $avatars[$mItem['sender_key']] ?? null;
        }
        unset($mItem);
        foreach ($ctx['threads'] as &$tItem) {
            $tItem['avatar'] = $avatars[$tItem['thread_key']] ?? null;
        }
        unset($tItem);

        $cashierInGroup = $me['role'] === 'Barista' && $this->isCashierInvited($me['id']);
        $latestId = (int) (ChatMessage::visibleFor($me['key'])->where(function ($qb) use ($me, $cashierInGroup) {
            $qb->where('room', 'umum')
                ->orWhere('thread_key', $me['key']);
            if ($me['role'] === 'Admin') {
                $qb->orWhereIn('room', ['staff_dm', 'grup-staf']);
            }
            if ($me['role'] === 'Barista') {
                $qb->orWhere('room', 'barista');
                if ($cashierInGroup) {
                    $qb->orWhere('room', 'grup-staf');
                }
            }
        })->max('id') ?? 0);

        $presences = ChatPresence::orderBy('role_label')->orderBy('nickname')->get();
        $onlineUsers = $presences->map(fn (ChatPresence $p) => [
            'key' => $p->session_key,
            'nickname' => $p->nickname,
            'role_label' => $p->role_label,
            'source' => $p->source,
            'mine' => $p->session_key === $me['key'],
        ])->values()->all();

        $typingUsers = $presences
            ->filter(fn (ChatPresence $p) => $p->is_typing && $p->session_key !== $me['key'] && $p->last_seen_at && $p->last_seen_at->gt(now()->subSeconds(8)))
            ->map(fn (ChatPresence $p) => $p->nickname . ' (' . $p->role_label . ')')
            ->values()->all();

        return response()->json([
            'tcp' => $bridge->status(false),
            'me' => $me,
            'room' => $roomTab,
            'storage_room' => $ctx['storage_room'],
            'is_private' => $ctx['is_private'],
            'is_handler' => $ctx['is_handler'],
            'is_group' => $ctx['is_group'],
            'can_access' => $ctx['can_access'],
            'can_manage_group' => $ctx['can_manage_group'],
            'active_thread' => $ctx['active_thread'],
            'thread_label' => $ctx['thread_label'],
            'threads' => $ctx['threads'],
            'group' => $ctx['group'],
            'chat_mode' => $ctx['chat_mode'],
            'prompts' => $this->promptsFor($roomTab, $ctx, $visibleRooms),
            'latest_id' => $latestId,
            'messages' => $messages,
            'online_users' => $onlineUsers,
            'typing_users' => $typingUsers,
        ]);
    }

    /** Saran pesan cepat: saat dilayani bot, saran pertanyaan layanan; saat tersambung staf, saran pesan ke staf. */
    private function promptsFor(string $roomTab, array $ctx, array $rooms): array
    {
        if ($ctx['chat_mode'] === 'bot') {
            return ChatBotService::BOT_PROMPTS;
        }
        return $rooms[$roomTab]['prompts'] ?? [];
    }

    /** Kirim pesan baru ke ruang publik, thread privat, atau Grup Staf. */
    public function store(Request $r, ChatBridgeService $bridge)
    {
        $topics = array_keys(config('chat.topics', ['umum' => 'Umum']));
        $data = $r->validate([
            'body' => 'required_without:action|nullable|string|max:600',
            'action' => ['nullable', Rule::in(['handoff', 'bot'])], // handoff = hubungkan ke staf, bot = kembali ke bot
            'room' => ['nullable', Rule::in(['umum', 'barista', 'admin', 'grup-staf'])],
            'thread_key' => 'nullable|string|max:80',
            'topic' => ['nullable', Rule::in($topics)],
            'reply_to_id' => 'nullable|integer|exists:chat_messages,id',
        ], [
            'body.required' => 'Tulis pesan dulu sebelum mengirim.',
            'body.max' => 'Pesan maksimal 600 karakter.',
        ]);

        $me = $this->identity($r);
        $this->touchPresence($me, false);

        $roomTab = $data['room'] ?? 'umum';
        $ctx = $this->resolveContext($roomTab, $me, $data['thread_key'] ?? null);

        if (! $ctx['can_access']) {
            return response()->json(['error' => 'Kamu tidak memiliki akses ke ruang ini.'], 403);
        }

        $storageRoom = $ctx['storage_room'];
        $threadKey = $ctx['active_thread'];

        if ($ctx['is_private'] && ! $ctx['is_group'] && $threadKey === null) {
            return response()->json([
                'error' => $storageRoom === 'staff_dm'
                    ? 'Belum ada akun kasir yang bisa dihubungi.'
                    : 'Belum ada pesan masuk dari pengguna untuk dibalas.',
            ], 422);
        }

        $replyToId = $data['reply_to_id'] ?? null;
        if ($replyToId) {
            $target = ChatMessage::find($replyToId);
            if (! $target || $target->room !== $storageRoom || ($ctx['is_private'] && ! $ctx['is_group'] && $target->thread_key !== $threadKey)) {
                $replyToId = null;
            }
        }

        $topic = $data['topic'] ?? ($storageRoom === 'barista' ? 'pesanan' : 'umum');
        $bot = app(ChatBotService::class);
        $action = $data['action'] ?? null;
        $body = trim((string) ($data['body'] ?? ''));

        // Pelanggan/tamu di tab Kasir / Barista: bot menjawab dulu, lalu menyambungkan ke staf.
        if ($ctx['chat_mode'] !== null && $bot->enabled()) {
            return $this->storeCustomerDesk($r, $me, $bot, $ctx['chat_mode'], $action, $body, $replyToId ? (int) $replyToId : null, $topic, $bridge);
        }
        if ($action !== null || $body === '') {
            return response()->json(['error' => 'Tulis pesan dulu sebelum mengirim.'], 422);
        }

        // "@bot" di ruang Umum: tanya-jawab dengan bot hanya terlihat oleh penanya dan tidak dikirim ke TCP.
        $forBot = $storageRoom === 'umum' && $bot->enabled() && $bot->isForBot($body);

        $msg = ChatMessage::create([
            'sender_key' => $me['key'],
            'nickname' => $me['nickname'],
            'role_label' => $me['label'] ?? $me['role'],
            'room' => $storageRoom,
            'thread_key' => $threadKey,
            'visible_to' => $forBot ? $me['key'] : null,
            'topic' => $topic,
            'body' => $body,
            'reply_to_id' => $replyToId,
            'source' => 'web',
            'delivery_status' => 'sent',
            'tcp_synced' => $forBot, // pesan privat bot tidak pernah dikirim ke client TCP
        ]);
        $msg->load('replyTo');

        $botPayload = null;
        if ($forBot) {
            $msg->update(['delivery_status' => 'delivered']);
            $ans = $bot->answer($body, $me);
            if (! empty($ans['handoff'])) {
                $bot->connectToStaff($me, true); // sambungkan ke thread privat Kasir / Barista miliknya
                $ans['text'] = $bot->umumHandoffText();
            }
            $botPayload = $bot->reply($me, $ans['text'], $msg->id)->load('replyTo')->toLoungeArray($me['key']);
        } else {
            $pushed = $bridge->pushMessage($msg);
            $msg->refresh()->load('replyTo');
            if ($pushed && $msg->delivery_status === 'sent' && ($ctx['is_private'] || $bridge->isBridgeActive())) {
                $msg->delivery_status = 'delivered';
            }
        }

        $payload = $msg->toLoungeArray($me['key'], $me['role'] === 'Admin');
        $payload['avatar'] = $r->user()?->photoUrl();

        return response()->json([
            'message' => $payload,
            'bot_message' => $botPayload,
            'active_thread' => $threadKey,
            'tcp' => $bridge->status(false),
        ], 201);
    }

    /**
     * Pesan pelanggan/tamu di tab Kasir / Barista.
     * - Mode bot  : pesan & jawaban bot hanya terlihat pelanggan. "Hubungkan ke staf" menyambungkan ke kasir/barista.
     * - Mode staff: pesan biasa ke Inbox Pelanggan staf, bot diam. "Kembali ke bot" mengembalikan ke bot.
     */
    private function storeCustomerDesk(Request $r, array $me, ChatBotService $bot, string $mode, ?string $action, string $body, ?int $replyToId, string $topic, ChatBridgeService $bridge)
    {
        $thread = $me['key'];
        $save = fn (bool $private) => ChatMessage::create([
            'sender_key' => $me['key'], 'nickname' => $me['nickname'], 'role_label' => $me['label'] ?? $me['role'],
            'room' => 'barista', 'thread_key' => $thread, 'visible_to' => $private ? $me['key'] : null,
            'topic' => $topic, 'body' => $body, 'reply_to_id' => $replyToId,
            'source' => 'web', 'delivery_status' => 'delivered', 'tcp_synced' => true,
        ]);
        $done = function (?ChatMessage $msg, ?ChatMessage $botMsg, string $newMode) use ($r, $me, $bridge, $thread) {
            $payload = null;
            if ($msg) {
                $payload = $msg->refresh()->load('replyTo')->toLoungeArray($me['key']);
                $payload['avatar'] = $r->user()?->photoUrl();
            }
            return response()->json([
                'message' => $payload,
                'bot_message' => $botMsg?->load('replyTo')->toLoungeArray($me['key']),
                'chat_mode' => $newMode,
                'refresh' => true,
                'active_thread' => $thread,
                'tcp' => $bridge->status(false),
            ], 201);
        };

        // Tombol "Hubungkan ke staf" / "Kembali ke bot"
        if ($action === 'handoff' || ($mode === 'bot' && $body !== '' && $bot->wantsStaff($body))) {
            $msg = $body !== '' ? $save(true) : null; // dibuka untuk staf oleh connectToStaff()
            if ($mode === 'staff') return $done($msg, null, 'staff');
            return $done($msg, $bot->connectToStaff($me), 'staff');
        }
        if ($action === 'bot' || ($mode === 'staff' && $bot->wantsBot($body))) {
            if ($mode === 'bot') return $done(null, null, 'bot');
            return $done(null, $bot->backToBot($me), 'bot');
        }
        if ($body === '') {
            return response()->json(['error' => 'Tulis pesan dulu sebelum mengirim.'], 422);
        }

        if ($mode === 'staff') {
            return $done($save(false), null, 'staff');
        }

        // Mode bot: simpan pertanyaan (privat), lalu bot menjawab.
        $msg = $save(true);
        $ans = $bot->answer($body, $me);
        if (! empty($ans['handoff'])) {
            return $done($msg, $bot->connectToStaff($me), 'staff');
        }
        return $done($msg, $bot->reply($me, $ans['text'], $msg->id, 'barista', $thread), 'bot');
    }

    /** Edit isi pesan chat (hanya boleh dilakukan oleh pengirim pesan sendiri). */
    public function updateMessage(Request $r, ChatMessage $message)
    {
        $me = $this->identity($r);

        if ($message->source === 'system' || ! $this->canAccessMessage($message, $me) || $message->sender_key !== $me['key']) {
            return response()->json(['error' => 'Kamu hanya bisa mengedit pesan milikmu sendiri.'], 403);
        }

        $data = $r->validate([
            'body' => 'required|string|max:600',
        ], [
            'body.required' => 'Isi pesan tidak boleh kosong.',
            'body.max' => 'Pesan maksimal 600 karakter.',
        ]);

        $newBody = trim($data['body']);
        if ($newBody !== $message->body) {
            $message->update([
                'body' => $newBody,
                'edited_at' => now(),
            ]);
        }
        $message->load('replyTo');

        $payload = $message->toLoungeArray($me['key'], $me['role'] === 'Admin');
        $avatars = $this->resolveAvatarMap([$message->sender_key]);
        $payload['avatar'] = $avatars[$message->sender_key] ?? null;

        return response()->json(['message' => $payload]);
    }

    /** Hapus pesan chat (boleh dilakukan oleh pengirim pesan sendiri atau Admin). */
    public function destroyMessage(Request $r, ChatMessage $message)
    {
        $me = $this->identity($r);
        $isAdmin = $me['role'] === 'Admin';

        if (! $this->canAccessMessage($message, $me) || ($message->sender_key !== $me['key'] && ! $isAdmin)) {
            return response()->json(['error' => 'Kamu tidak memiliki izin untuk menghapus pesan ini.'], 403);
        }

        $id = $message->id;
        ChatMessage::where('reply_to_id', $id)->update(['reply_to_id' => null]);
        $message->delete();

        return response()->json(['ok' => true, 'deleted_id' => $id]);
    }

    /** Admin mengundang kasir (termasuk kasir baru) ke Grup Staf. */
    public function inviteToGroup(Request $r)
    {
        $u = $r->user();
        if (! $u || ! $u->isAdmin()) {
            return response()->json(['error' => 'Hanya Admin yang dapat mengundang kasir ke Grup Staf.'], 403);
        }

        $data = $r->validate([
            'cashier_id' => 'required|integer|exists:cashiers,id',
        ]);

        $cashier = Cashier::findOrFail($data['cashier_id']);
        $member = StaffGroupMember::firstOrCreate(
            ['cashier_id' => $cashier->id],
            ['invited_by' => $u->id, 'joined_at' => now()]
        );

        if ($member->wasRecentlyCreated) {
            ChatMessage::create([
                'sender_key' => 'system:group',
                'nickname' => 'Grup Staf',
                'role_label' => 'Sistem',
                'room' => 'grup-staf',
                'thread_key' => null,
                'topic' => 'umum',
                'body' => "{$u->name} mengundang {$cashier->name} (Kasir) ke Grup Staf.",
                'source' => 'system',
                'delivery_status' => 'delivered',
                'tcp_synced' => true,
            ]);
        }

        return response()->json([
            'ok' => true,
            'invited' => ['id' => $cashier->id, 'name' => $cashier->name],
            'group' => $this->staffGroupPayload(),
        ], $member->wasRecentlyCreated ? 201 : 200);
    }

    /** Admin mengeluarkan kasir dari Grup Staf. */
    public function removeFromGroup(Request $r, Cashier $cashier)
    {
        $u = $r->user();
        if (! $u || ! $u->isAdmin()) {
            return response()->json(['error' => 'Hanya Admin yang dapat mengelola anggota Grup Staf.'], 403);
        }

        $deleted = StaffGroupMember::where('cashier_id', $cashier->id)->delete();
        if ($deleted > 0) {
            ChatMessage::create([
                'sender_key' => 'system:group',
                'nickname' => 'Grup Staf',
                'role_label' => 'Sistem',
                'room' => 'grup-staf',
                'thread_key' => null,
                'topic' => 'umum',
                'body' => "{$u->name} mengeluarkan {$cashier->name} dari Grup Staf.",
                'source' => 'system',
                'delivery_status' => 'delivered',
                'tcp_synced' => true,
            ]);
        }

        return response()->json([
            'ok' => true,
            'group' => $this->staffGroupPayload(),
        ]);
    }

    /** Toggle reaksi cepat (emoji) dengan pengecekan privasi pesan. */
    public function react(Request $r, ChatMessage $message)
    {
        $allowed = config('chat.reactions', ['☕', '👍', '🔥', '❤️']);
        $data = $r->validate(['emoji' => ['required', 'string', Rule::in($allowed)]]);
        $me = $this->identity($r);

        if (! $this->canAccessMessage($message, $me)) {
            return response()->json(['error' => 'Akses ditolak untuk pesan privat ini.'], 403);
        }

        $reactions = is_array($message->reactions) ? $message->reactions : [];
        $list = is_array($reactions[$data['emoji']] ?? null) ? $reactions[$data['emoji']] : [];

        if (in_array($me['key'], $list, true)) {
            $list = array_values(array_filter($list, fn ($k) => $k !== $me['key']));
        } else {
            $list[] = $me['key'];
        }

        if (count($list) > 0) {
            $reactions[$data['emoji']] = $list;
        } else {
            unset($reactions[$data['emoji']]);
        }

        $message->update(['reactions' => $reactions]);
        $message->load('replyTo');

        $payload = $message->toLoungeArray($me['key'], $me['role'] === 'Admin');
        $avatars = $this->resolveAvatarMap([$message->sender_key]);
        $payload['avatar'] = $avatars[$message->sender_key] ?? null;

        return response()->json(['message' => $payload]);
    }

    private function canAccessMessage(ChatMessage $m, array $me): bool
    {
        if ($m->visible_to !== null && $m->visible_to !== $me['key']) {
            return false; // pesan bot privat milik orang lain
        }
        $room = $m->room ?: 'umum';
        if ($room === 'umum') {
            return true;
        }
        if ($room === 'grup-staf') {
            return $me['role'] === 'Admin' || ($me['role'] === 'Barista' && $this->isCashierInvited($me['id']));
        }
        if ($room === 'staff_dm') {
            return $me['role'] === 'Admin' || $m->thread_key === $me['key'];
        }
        if ($room === 'admin') {
            return $me['role'] === 'Admin' || $m->thread_key === $me['key'];
        }
        if ($room === 'barista') {
            return $me['role'] === 'Barista' || $m->thread_key === $me['key'];
        }
        return false;
    }

    /** Perbarui status sedang mengetik pengguna. */
    public function typing(Request $r)
    {
        $me = $this->identity($r);
        $this->touchPresence($me, $r->boolean('typing'));
        return response()->json(['ok' => true]);
    }

    /** Ganti nickname untuk pengunjung mode Tamu. */
    public function nickname(Request $r)
    {
        $me = $this->identity($r);
        if (! $me['is_guest']) {
            return response()->json(['error' => 'Nama pengguna login diambil otomatis dari akun.'], 422);
        }
        $data = $r->validate(['nickname' => 'required|string|min:2|max:30']);
        $nick = preg_replace('/[\r\n\[\]]+/', '', trim($data['nickname']));
        $r->session()->put('chat_guest_nick', $nick);
        $me['nickname'] = $nick;
        $this->touchPresence($me, false);

        return response()->json(['me' => $me]);
    }

    /** Coba hubungkan ulang ke TCP Chat Server dan sinkronkan pesan publik (umum) yang tertunda. */
    public function reconnect(Request $r, ChatBridgeService $bridge)
    {
        $status = $bridge->status(true);
        $synced = 0;

        if ($status['online'] && ! $status['bridge_active']) {
            $unsynced = ChatMessage::with('replyTo')
                ->where('source', 'web')
                ->where('room', 'umum')
                ->where('tcp_synced', false)
                ->latest('id')
                ->limit(5)
                ->get()
                ->reverse();

            foreach ($unsynced as $msg) {
                if ($bridge->sendDirect($msg)) {
                    $synced++;
                }
            }
        }

        return response()->json([
            'tcp' => $status,
            'synced_count' => $synced,
        ]);
    }

    /** Unduh/ekspor riwayat percakapan ruang terpilih dengan tetap menjaga privasi. */
    public function export(Request $r)
    {
        $me = $this->identity($r);
        $format = strtolower((string) $r->query('format', 'txt'));
        $roomTab = $this->validRoom($r->query('room', 'umum'));
        $ctx = $this->resolveContext($roomTab, $me, (string) $r->query('thread', ''));

        if (! $ctx['can_access']) {
            abort(403, 'Akses ditolak.');
        }

        $rows = collect();
        if (! $ctx['is_private'] || $ctx['is_group'] || $ctx['active_thread'] !== null) {
            $rows = ChatMessage::with('replyTo')
                ->where('room', $ctx['storage_room'])
                ->visibleFor($me['key'])
                ->when($ctx['is_private'] && ! $ctx['is_group'], fn ($qb) => $qb->where('thread_key', $ctx['active_thread']))
                ->orderBy('id')
                ->get();
        }

        $stamp = now()->format('Ymd-Hi');

        if ($format === 'json') {
            $payload = $rows->map(fn (ChatMessage $m) => $m->toLoungeArray($me['key']))->values()->all();
            return response()->json($payload, 200, [
                'Content-Disposition' => "attachment; filename=\"ordino-chat-{$roomTab}-{$stamp}.json\"",
            ]);
        }

        $lines = [
            '====================================================',
            'ORDINO COFFEE — LIVE CHAT (' . strtoupper($roomTab) . ($ctx['is_private'] ? ' · PRIVAT' : ' · PUBLIK') . ')',
            'Diekspor: ' . now()->format('d/m/Y H:i:s'),
            'Total pesan: ' . $rows->count(),
            '====================================================',
            '',
        ];

        foreach ($rows as $m) {
            $reply = $m->replyTo ? ' (membalas ' . $m->replyTo->nickname . ': "' . mb_strimwidth($m->replyTo->body, 0, 50, '…') . '")' : '';
            $lines[] = sprintf(
                '[%s] [#%s] [%s · %s]%s %s',
                $m->created_at?->format('d/m/Y H:i') ?? '-',
                $m->room ?: 'umum',
                $m->nickname,
                $m->role_label,
                $reply,
                $m->body
            );
        }

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"ordino-chat-{$roomTab}-{$stamp}.txt\"",
        ]);
    }

    private function touchPresence(array $me, ?bool $typing): void
    {
        $existing = ChatPresence::find($me['key']);
        ChatPresence::updateOrCreate(
            ['session_key' => $me['key']],
            [
                'nickname' => mb_substr($me['nickname'], 0, 60),
                'role_label' => $me['label'] ?? $me['role'],
                'source' => 'web',
                'is_typing' => $typing ?? ($existing?->is_typing ?? false),
                'last_seen_at' => now(),
            ]
        );
    }

    /** Petakan key akun (admin:1, cashier:2, customer:3) ke URL foto profilnya secara batch. */
    private function resolveAvatarMap(array $keys): array
    {
        $byType = ['admin' => [], 'cashier' => [], 'customer' => []];
        foreach (array_unique(array_filter($keys)) as $k) {
            [$type, $id] = array_pad(explode(':', (string) $k, 2), 2, null);
            if (isset($byType[$type]) && is_numeric($id)) {
                $byType[$type][] = (int) $id;
            }
        }

        $map = [];
        $models = ['admin' => Admin::class, 'cashier' => Cashier::class, 'customer' => Customer::class];
        foreach ($models as $type => $model) {
            if (! $byType[$type]) continue;
            $rows = $model::whereIn('id', $byType[$type])->whereNotNull('photo')->get(['id', 'photo']);
            foreach ($rows as $row) {
                $map["{$type}:{$row->id}"] = asset($row->photo);
            }
        }

        return $map;
    }
}
