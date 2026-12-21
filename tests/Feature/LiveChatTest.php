<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\ChatMessage;
use App\Models\ChatPresence;
use App\Models\Customer;
use App\Services\ChatBridgeService;
use App\Services\TcpChatServer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_pages_render_for_all_three_rooms_and_use_logged_in_account(): void
    {
        $this->get('/chat')
            ->assertOk()
            ->assertSee('Ruang Umum')
            ->assertSee('Kasir / Barista')
            ->assertDontSee('Ruang Admin');

        $this->get('/chat/umum')
            ->assertOk()
            ->assertSee('Ruang Umum');

        $this->get('/chat/barista')
            ->assertOk()
            ->assertSee('Ruang Kasir / Barista');

        // Tamu / Pelanggan tidak punya akses ke ruang Admin atau Grup Staf
        $this->get('/chat/admin')->assertForbidden();
        $this->get('/chat/grup-staf')->assertForbidden();

        $customer = Customer::create([
            'name' => 'Sari Wulandari',
            'email' => 'sari@test.id',
            'password' => 'rahasia123',
        ]);

        $this->actingAs($customer, 'customer')
            ->get('/chat/umum')
            ->assertOk()
            ->assertSee('Sari Wulandari');
        $this->actingAs($customer, 'customer')->get('/chat/admin')->assertForbidden();

        auth('customer')->logout();
        $cashier = Cashier::create([
            'name' => 'Aira Barista',
            'email' => 'aira@test.id',
            'password' => 'kasir123',
            'shift' => 'Malam',
        ]);

        $this->actingAs($cashier, 'cashier')
            ->get('/chat/admin')
            ->assertOk()
            ->assertSee('Privat Admin');

        $this->actingAs($cashier, 'cashier')
            ->get('/chat/state?room=barista')
            ->assertOk()
            ->assertJsonPath('room', 'barista')
            ->assertJsonPath('me.nickname', 'Aira Barista')
            ->assertJsonPath('me.role', 'Barista');

        // Admin hanya melihat Umum, Privat Kasir, dan Grup Staf (tanpa Inbox Pelanggan)
        auth('cashier')->logout();
        $admin = Admin::create([
            'name' => 'Admin Ordino',
            'email' => 'adm-rooms@test.id',
            'password' => 'admin123',
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/chat/barista')
            ->assertOk()
            ->assertSee('Privat Kasir')
            ->assertSee('Grup Staf')
            ->assertDontSee('Inbox Pelanggan');

        $this->actingAs($admin, 'admin')
            ->get('/chat/admin')
            ->assertRedirect(route('chat.room', 'barista'));
    }

    public function test_three_rooms_are_isolated_and_private_chats_never_leak(): void
    {
        config(['chat.tcp_port' => 59991, 'chat.connect_timeout' => 0.15]);

        $admin = Admin::create(['name' => 'Admin Ordino', 'email' => 'admin-chat@test.id', 'password' => 'admin123']);
        $barista = Cashier::create(['name' => 'Aira', 'email' => 'aira-priv@test.id', 'password' => 'kasir123', 'shift' => 'Pagi']);
        $raka = Customer::create(['name' => 'Raka', 'email' => 'raka@test.id', 'password' => 'rahasia123']);
        $dina = Customer::create(['name' => 'Dina', 'email' => 'dina@test.id', 'password' => 'rahasia123']);

        // Raka kirim pesan ke ruang publik Umum & privat ke Barista (ditolak bila coba kirim ke ruang Admin)
        $this->actingAs($raka, 'customer')
            ->postJson('/chat/messages', ['room' => 'umum', 'body' => 'Halo ruang umum'])
            ->assertCreated()
            ->assertJsonPath('message.room', 'umum');

        // Tab Kasir / Barista dilayani Ordino Bot dulu; Raka minta disambungkan ke staf.
        $this->actingAs($raka, 'customer')
            ->postJson('/chat/messages', ['room' => 'barista', 'action' => 'handoff'])
            ->assertCreated()
            ->assertJsonPath('chat_mode', 'staff');

        $baristaMsg = $this->actingAs($raka, 'customer')
            ->postJson('/chat/messages', ['room' => 'barista', 'body' => 'Es kopi susu less sugar ya'])
            ->assertCreated()
            ->assertJsonPath('message.room', 'barista')
            ->assertJsonPath('message.thread_key', 'customer:' . $raka->id)
            ->json('message.id');

        $this->actingAs($raka, 'customer')
            ->postJson('/chat/messages', ['room' => 'admin', 'body' => 'Coba chat admin'])
            ->assertForbidden();

        // 1. Ruang Umum HANYA berisi pesan umum (pesan privat ke Barista tidak tembus)
        $this->actingAs($dina, 'customer')
            ->getJson('/chat/state?room=umum')
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'Halo ruang umum');

        // 2. Pelanggan lain (Dina) tidak bisa melihat chat privat Raka ke Barista (walau coba inject ?thread=)
        $this->actingAs($dina, 'customer')
            ->getJson('/chat/state?room=barista&thread=customer:' . $raka->id)
            ->assertOk()
            ->assertJsonMissing(['thread_key' => 'customer:' . $raka->id])
            ->assertDontSee('Es kopi susu less sugar ya');

        // 3. Pelanggan lain tidak bisa memberi reaksi pada pesan privat Raka
        $this->actingAs($dina, 'customer')
            ->postJson("/chat/messages/{$baristaMsg}/react", ['emoji' => '👍'])
            ->assertForbidden();

        // 4. Barista melihat thread privat Raka di /chat/barista & membalas khusus ke Raka
        auth('customer')->logout();
        $this->actingAs($barista, 'cashier')
            ->getJson('/chat/state?room=barista')
            ->assertOk()
            ->assertJsonPath('is_handler', true)
            ->assertJsonCount(1, 'threads')
            ->assertJsonCount(2, 'messages') // penanda "tersambung ke staf" + pesan Raka
            ->assertJsonPath('messages.1.id', $baristaMsg);

        $this->actingAs($barista, 'cashier')
            ->postJson('/chat/messages', [
                'room' => 'barista',
                'thread_key' => 'customer:' . $raka->id,
                'body' => 'Siap kak Raka, less sugar ya!',
            ])
            ->assertCreated()
            ->assertJsonPath('message.thread_key', 'customer:' . $raka->id);

        // Raka menerima balasan Barista; Dina tetap 0 pesan
        auth('cashier')->logout();
        $this->actingAs($raka, 'customer')
            ->getJson('/chat/state?room=barista')
            ->assertOk()
            ->assertJsonCount(3, 'messages');

        // Dina hanya melihat sapaan Ordino Bot miliknya sendiri
        $this->actingAs($dina, 'customer')
            ->getJson('/chat/state?room=barista')
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.nickname', 'Ordino Bot')
            ->assertDontSee('less sugar');

        // 5. Admin di /chat/barista (Privat Kasir) tidak tercampur dengan chat pelanggan
        auth('customer')->logout();
        $this->actingAs($admin, 'admin')
            ->getJson('/chat/state?room=barista')
            ->assertOk()
            ->assertJsonPath('storage_room', 'staff_dm')
            ->assertJsonCount(0, 'messages');

        // 6. Ekspor ruang privat tetap terisolasi & anti-duplikasi echo TCP berfungsi
        auth('admin')->logout();
        $this->actingAs($raka, 'customer')
            ->get('/chat/export?room=barista&format=txt')
            ->assertOk()
            ->assertSee('Es kopi susu less sugar ya')
            ->assertDontSee('Halo ruang umum');

        $bridge = app(ChatBridgeService::class);
        $this->assertNull($bridge->ingestTcpLine('[Raka] Halo ruang umum'));
        $tcpMsg = $bridge->ingestTcpLine('[BudiTCP] #Admin Halo dari terminal TCP');
        $this->assertNotNull($tcpMsg);
        $this->assertSame('umum', $tcpMsg->room);
    }

    public function test_sending_message_persists_and_handles_offline_tcp_gracefully(): void
    {
        config(['chat.tcp_port' => 59992, 'chat.connect_timeout' => 0.15]);

        $customer = Customer::create([
            'name' => 'Nadia',
            'email' => 'nadia@test.id',
            'password' => 'rahasia123',
        ]);

        $res = $this->actingAs($customer, 'customer')
            ->postJson('/chat/messages', [
                'body' => 'Halo kak, Es Kopi Susu bisa less sugar?',
                'topic' => 'racikan',
            ]);

        $res->assertCreated()
            ->assertJsonPath('message.nickname', 'Nadia')
            ->assertJsonPath('message.role_label', 'Pelanggan')
            ->assertJsonPath('message.topic', 'racikan')
            ->assertJsonPath('message.delivery_status', 'sent')
            ->assertJsonPath('tcp.online', false);

        $this->assertDatabaseHas('chat_messages', [
            'nickname' => 'Nadia',
            'topic' => 'racikan',
            'body' => 'Halo kak, Es Kopi Susu bisa less sugar?',
            'tcp_synced' => false,
        ]);
    }

    public function test_quote_reply_and_emoji_reactions_toggle_cleanly(): void
    {
        config(['chat.tcp_port' => 59993, 'chat.connect_timeout' => 0.15]);

        $customer = Customer::create(['name' => 'Dimas', 'email' => 'dimas@test.id', 'password' => 'rahasia123']);
        $barista = Cashier::create(['name' => 'Ilham', 'email' => 'ilham@test.id', 'password' => 'kasir123', 'shift' => 'Pagi']);

        $first = $this->actingAs($customer, 'customer')
            ->postJson('/chat/messages', ['body' => 'Meja teras nomor 7 masih kosong?', 'topic' => 'reservasi'])
            ->assertCreated()
            ->json('message.id');

        $replyRes = $this->actingAs($barista, 'cashier')
            ->postJson('/chat/messages', [
                'body' => 'Masih kosong kak, silakan langsung reservasi ya!',
                'topic' => 'reservasi',
                'reply_to_id' => $first,
            ]);

        $replyRes->assertCreated()
            ->assertJsonPath('message.reply_to.id', $first)
            ->assertJsonPath('message.reply_to.nickname', 'Dimas');

        $replyId = $replyRes->json('message.id');

        $this->actingAs($customer, 'customer')
            ->postJson("/chat/messages/{$replyId}/react", ['emoji' => '☕'])
            ->assertOk()
            ->assertJsonPath('message.reactions.☕.count', 1)
            ->assertJsonPath('message.reactions.☕.mine', true);

        $this->actingAs($customer, 'customer')
            ->postJson("/chat/messages/{$replyId}/react", ['emoji' => '☕'])
            ->assertOk()
            ->assertJsonPath('message.reactions', []);
    }

    public function test_history_search_topic_filter_and_export_work(): void
    {
        ChatMessage::create([
            'sender_key' => 'customer:1', 'nickname' => 'Sari', 'role_label' => 'Pelanggan',
            'topic' => 'racikan', 'body' => 'Es Kopi Susu gula aren mantap', 'source' => 'web',
        ]);
        ChatMessage::create([
            'sender_key' => 'cashier:1', 'nickname' => 'Loisa', 'role_label' => 'Barista',
            'topic' => 'pesanan', 'body' => 'Pesanan #OD0010 sudah siap diambil', 'source' => 'web',
        ]);

        $this->getJson('/chat/state?q=OD0010')
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.nickname', 'Loisa');

        $this->getJson('/chat/state?topic=racikan')
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.topic', 'racikan');

        $this->get('/chat/export?format=txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('ORDINO COFFEE')
            ->assertSee('Es Kopi Susu gula aren mantap');

        $this->get('/chat/export?format=json')
            ->assertOk()
            ->assertJsonCount(2);
    }

    public function test_builtin_tcp_chat_server_handles_multi_client_broadcast_disconnect_and_web_sync(): void
    {
        $logFile = storage_path('logs/chat_tcp_test_' . uniqid() . '.log');
        $bridge = app(ChatBridgeService::class);
        $server = new TcpChatServer($bridge, '127.0.0.1', 0, $logFile, true);
        $server->start();

        $port = $server->port();
        $this->assertGreaterThan(0, $port);
        config(['chat.tcp_host' => '127.0.0.1', 'chat.tcp_port' => $port, 'chat.connect_timeout' => 0.5]);

        $c1 = null;
        $c2 = null;

        try {
            // 1. Dua client TCP terhubung bersamaan ke TcpChatServer bawaan Ordino
            $c1 = stream_socket_client("tcp://127.0.0.1:{$port}", $e1, $s1, 1.0);
            $c2 = stream_socket_client("tcp://127.0.0.1:{$port}", $e2, $s2, 1.0);
            $this->assertIsResource($c1);
            $this->assertIsResource($c2);
            stream_set_blocking($c1, false);
            stream_set_blocking($c2, false);

            fwrite($c1, "*** Budi bergabung ***\n");
            fwrite($c2, "*** Rina bergabung ***\n");
            for ($i = 0; $i < 4; $i++) $server->tick(20000);

            $nicks = array_column($server->clientsSnapshot(), 'nickname');
            $this->assertContains('Budi', $nicks);
            $this->assertContains('Rina', $nicks);

            // Kosongkan buffer join awal di client 2
            fread($c2, 4096);

            // 2. Client 1 kirim pesan -> di-broadcast ke Client 2 DAN otomatis masuk ke database web (/chat/state)
            fwrite($c1, "[Budi] #Racikan Es Kopi Susu satu ya!\n");
            for ($i = 0; $i < 4; $i++) $server->tick(20000);

            $c2Recv = (string) fread($c2, 4096);
            $this->assertStringContainsString("[Budi] #Racikan Es Kopi Susu satu ya!\n", $c2Recv);

            $this->getJson('/chat/state')
                ->assertOk()
                ->assertJsonPath('tcp.online', true)
                ->assertJsonPath('tcp.mode', 'bridge_2way');

            $this->assertDatabaseHas('chat_messages', [
                'nickname' => 'Budi',
                'role_label' => 'Client TCP',
                'topic' => 'racikan',
                'body' => 'Es Kopi Susu satu ya!',
                'source' => 'tcp_client',
            ]);

            // 3. Pesan dari Web (/chat/messages) -> disinkronkan & di-broadcast ke Client 1 & Client 2
            $webCustomer = Customer::create(['name' => 'Sari', 'email' => 'sari-tcp@test.id', 'password' => 'rahasia123']);
            $webRes = $this->actingAs($webCustomer, 'customer')
                ->postJson('/chat/messages', ['body' => 'Halo dari web Ordino!', 'topic' => 'pesanan'])
                ->assertCreated();

            usleep(140000); // melewati interval flushWebOutbox (120ms)
            for ($i = 0; $i < 3; $i++) $server->tick(20000);

            $c1WebRecv = (string) fread($c1, 4096);
            $c2WebRecv = (string) fread($c2, 4096);
            $this->assertStringContainsString("[Sari] #Pesanan Halo dari web Ordino!\n", $c1WebRecv);
            $this->assertStringContainsString("[Sari] #Pesanan Halo dari web Ordino!\n", $c2WebRecv);

            $webMsg = ChatMessage::find($webRes->json('message.id'));
            $this->assertTrue($webMsg->tcp_synced);
            $this->assertEquals('delivered', $webMsg->delivery_status);

            // 3b. Pesan privat ke Barista TIDAK boleh disiarkan ke client TCP publik
            $this->actingAs($webCustomer, 'customer')
                ->postJson('/chat/messages', ['room' => 'barista', 'body' => 'Rahasia khusus barista'])
                ->assertCreated();

            usleep(140000);
            for ($i = 0; $i < 3; $i++) $server->tick(20000);
            $this->assertStringNotContainsString('Rahasia khusus barista', (string) fread($c1, 4096));
            $this->assertStringNotContainsString('Rahasia khusus barista', (string) fread($c2, 4096));

            // 4. Client 1 disconnect -> terdeteksi server, Client 2 dapat notifikasi keluar, presence dihapus
            fclose($c1);
            $c1 = null;
            for ($i = 0; $i < 4; $i++) $server->tick(20000);

            $this->assertCount(1, $server->clientsSnapshot());
            $leaveRecv = (string) fread($c2, 4096);
            $this->assertStringContainsString("*** Budi keluar ***\n", $leaveRecv);
            $this->assertNull(ChatPresence::find('tcp:budi'));

            // 5. Graceful shutdown -> Client 2 menerima SHUTDOWN_NOTICE & log tercatat rapi
            $server->stop();
            usleep(20000);
            $shutdownRecv = (string) fread($c2, 4096);
            $this->assertStringContainsString(TcpChatServer::SHUTDOWN_NOTICE . "\n", $shutdownRecv);

            $this->assertFileExists($logFile);
            $logContent = file_get_contents($logFile);
            $this->assertStringContainsString('Server TCP Ordino dimulai', $logContent);
            $this->assertStringContainsString('[Budi] #Racikan Es Kopi Susu satu ya!', $logContent);
            $this->assertStringContainsString('WEB -> TCP | [Sari] #Pesanan Halo dari web Ordino!', $logContent);
            $this->assertStringContainsString('Server TCP Ordino dimatikan secara rapi', $logContent);
        } finally {
            if (is_resource($c1)) @fclose($c1);
            if (is_resource($c2)) @fclose($c2);
            $server->stop();
            @unlink($logFile);
        }
    }

    public function test_reconnect_syncs_pending_messages_when_tcp_comes_online(): void
    {
        config(['chat.tcp_port' => 59994, 'chat.connect_timeout' => 0.15]);
        $msg = ChatMessage::create([
            'sender_key' => 'guest:abc', 'nickname' => 'Tamu-TEST', 'role_label' => 'Tamu',
            'topic' => 'umum', 'body' => 'Pesan saat offline', 'source' => 'web',
            'delivery_status' => 'sent', 'tcp_synced' => false,
        ]);

        // Nyalakan TCP server murni (--no-db-sync) untuk uji direct reconnect sync
        $logFile = storage_path('logs/chat_tcp_rec_' . uniqid() . '.log');
        $server = new TcpChatServer(app(ChatBridgeService::class), '127.0.0.1', 0, $logFile, false);
        $server->start();
        config(['chat.tcp_host' => '127.0.0.1', 'chat.tcp_port' => $server->port(), 'chat.connect_timeout' => 0.5]);

        try {
            $this->postJson('/chat/reconnect')
                ->assertOk()
                ->assertJsonPath('tcp.online', true)
                ->assertJsonPath('synced_count', 1);

            $this->assertTrue($msg->fresh()->tcp_synced);
            $this->assertEquals('delivered', $msg->fresh()->delivery_status);
        } finally {
            $server->stop();
            @unlink($logFile);
        }
    }

    public function test_admin_can_dm_specific_cashier_and_manage_staff_group_invites(): void
    {
        config(['chat.tcp_port' => 59995, 'chat.connect_timeout' => 0.15]);

        $admin = Admin::create(['name' => 'Admin Ordino', 'email' => 'adm-grp@test.id', 'password' => 'admin123']);
        $aira = Cashier::create(['name' => 'Aira', 'email' => 'aira-grp@test.id', 'password' => 'kasir123', 'shift' => 'Pagi']);
        $ilham = Cashier::create(['name' => 'Ilham', 'email' => 'ilham-grp@test.id', 'password' => 'kasir123', 'shift' => 'Sore']);
        $cust = Customer::create(['name' => 'Sari', 'email' => 'sari-grp@test.id', 'password' => 'rahasia123']);

        // 1. Pelanggan dilarang masuk Grup Staf
        $this->actingAs($cust, 'customer')->get('/chat/grup-staf')->assertForbidden();
        $this->actingAs($cust, 'customer')->getJson('/chat/state?room=grup-staf')->assertForbidden();
        $this->actingAs($cust, 'customer')->postJson('/chat/grup-staf/invite', ['cashier_id' => $aira->id])->assertForbidden();
        auth('customer')->logout();

        // 2. Admin menghubungi kasir Aira secara privat 1-on-1 di tab /chat/barista (Privat Kasir)
        $this->actingAs($admin, 'admin')
            ->get('/chat/barista')
            ->assertOk()
            ->assertSee('Privat Kasir')
            ->assertSee('Grup Staf');

        $this->actingAs($admin, 'admin')
            ->getJson('/chat/state?room=barista')
            ->assertOk()
            ->assertJsonPath('storage_room', 'staff_dm')
            ->assertJsonCount(2, 'threads');

        $this->actingAs($admin, 'admin')
            ->postJson('/chat/messages', [
                'room' => 'barista',
                'thread_key' => 'cashier:' . $aira->id,
                'body' => 'Halo Aira, tolong cek stok susu oat ya.',
            ])
            ->assertCreated()
            ->assertJsonPath('message.room', 'staff_dm')
            ->assertJsonPath('message.thread_key', 'cashier:' . $aira->id);

        // Aira melihat DM privat dari Admin di tab /chat/admin & bisa membalas
        auth('admin')->logout();
        $this->actingAs($aira, 'cashier')
            ->getJson('/chat/state?room=admin')
            ->assertOk()
            ->assertJsonPath('storage_room', 'staff_dm')
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'Halo Aira, tolong cek stok susu oat ya.');

        $this->actingAs($aira, 'cashier')
            ->postJson('/chat/messages', ['room' => 'admin', 'body' => 'Siap pak, stok oat aman!'])
            ->assertCreated();

        // Ilham TIDAK bisa melihat DM privat antara Admin dan Aira
        $this->actingAs($ilham, 'cashier')
            ->getJson('/chat/state?room=admin&thread=cashier:' . $aira->id)
            ->assertOk()
            ->assertJsonCount(0, 'messages');

        // 3. Grup Staf: sebelum diundang, Aira belum punya akses dan tidak bisa mengirim pesan
        $this->actingAs($aira, 'cashier')
            ->getJson('/chat/state?room=grup-staf')
            ->assertOk()
            ->assertJsonPath('can_access', false)
            ->assertJsonCount(0, 'messages');

        $this->actingAs($aira, 'cashier')
            ->postJson('/chat/messages', ['room' => 'grup-staf', 'body' => 'Coba masuk tanpa undangan'])
            ->assertForbidden();

        // 4. Admin invite Aira ke Grup Staf lalu kirim pengumuman grup
        auth('cashier')->logout();
        $this->actingAs($admin, 'admin')
            ->postJson('/chat/grup-staf/invite', ['cashier_id' => $aira->id])
            ->assertCreated()
            ->assertJsonPath('invited.name', 'Aira');

        $this->actingAs($admin, 'admin')
            ->postJson('/chat/messages', ['room' => 'grup-staf', 'body' => 'Briefing tim shift pagi jam 08.00 ya!'])
            ->assertCreated();

        // Sekarang Aira bisa membuka & membalas di Grup Staf, sedangkan Ilham yang belum di-invite tetap terkunci
        auth('admin')->logout();
        $this->actingAs($aira, 'cashier')
            ->getJson('/chat/state?room=grup-staf')
            ->assertOk()
            ->assertJsonPath('can_access', true)
            ->assertJsonCount(2, 'messages'); // 1 notif sistem invite + 1 pesan briefing

        $this->actingAs($aira, 'cashier')
            ->postJson('/chat/messages', ['room' => 'grup-staf', 'body' => 'Siap hadir pak!'])
            ->assertCreated();

        $this->actingAs($ilham, 'cashier')
            ->getJson('/chat/state?room=grup-staf')
            ->assertOk()
            ->assertJsonPath('can_access', false)
            ->assertJsonCount(0, 'messages');

        // 5. Admin keluarkan Aira dari Grup Staf -> akses Aira kembali terkunci
        auth('cashier')->logout();
        $this->actingAs($admin, 'admin')
            ->deleteJson('/chat/grup-staf/members/' . $aira->id)
            ->assertOk();

        auth('admin')->logout();
        $this->actingAs($aira, 'cashier')
            ->getJson('/chat/state?room=grup-staf')
            ->assertOk()
            ->assertJsonPath('can_access', false);
    }

    public function test_users_can_edit_own_messages_and_delete_with_proper_permissions(): void
    {
        config(['chat.tcp_port' => 59997, 'chat.connect_timeout' => 0.15]);

        $raka = Customer::create(['name' => 'Raka', 'email' => 'raka-ed@test.id', 'password' => 'rahasia123']);
        $dina = Customer::create(['name' => 'Dina', 'email' => 'dina-ed@test.id', 'password' => 'rahasia123']);
        $admin = Admin::create(['name' => 'Admin Ordino', 'email' => 'adm-ed@test.id', 'password' => 'admin123']);

        $msgId = $this->actingAs($raka, 'customer')
            ->postJson('/chat/messages', ['room' => 'umum', 'body' => 'Pesan salah ketik'])
            ->assertCreated()
            ->assertJsonPath('message.can_edit', true)
            ->assertJsonPath('message.can_delete', true)
            ->assertJsonPath('message.edited', false)
            ->json('message.id');

        // Pelanggan lain tidak boleh mengedit atau menghapus pesan Raka
        $this->actingAs($dina, 'customer')
            ->patchJson("/chat/messages/{$msgId}", ['body' => 'Coba ubah'])
            ->assertForbidden();
        $this->actingAs($dina, 'customer')
            ->deleteJson("/chat/messages/{$msgId}")
            ->assertForbidden();

        // Raka mengedit pesannya sendiri
        $this->actingAs($raka, 'customer')
            ->patchJson("/chat/messages/{$msgId}", ['body' => 'Pesan sudah diperbaiki'])
            ->assertOk()
            ->assertJsonPath('message.body', 'Pesan sudah diperbaiki')
            ->assertJsonPath('message.edited', true);

        $this->assertDatabaseHas('chat_messages', ['id' => $msgId, 'body' => 'Pesan sudah diperbaiki']);

        // Raka menghapus pesannya sendiri
        $this->actingAs($raka, 'customer')
            ->deleteJson("/chat/messages/{$msgId}")
            ->assertOk()
            ->assertJsonPath('deleted_id', $msgId);

        $this->assertDatabaseMissing('chat_messages', ['id' => $msgId]);

        // Admin tidak bisa mengedit tulisan orang lain, tapi bisa menghapus untuk moderasi
        $msg2Id = $this->actingAs($dina, 'customer')
            ->postJson('/chat/messages', ['room' => 'umum', 'body' => 'Pesan untuk moderasi'])
            ->assertCreated()
            ->json('message.id');

        auth('customer')->logout();
        $this->actingAs($admin, 'admin')
            ->patchJson("/chat/messages/{$msg2Id}", ['body' => 'Diubah admin'])
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->deleteJson("/chat/messages/{$msg2Id}")
            ->assertOk();

        $this->assertDatabaseMissing('chat_messages', ['id' => $msg2Id]);
    }
}
