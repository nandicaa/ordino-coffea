<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shift;
use App\Services\ChatBotService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TurnAllGreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (Setting::DEFAULTS as $k => $v) {
            Setting::firstOrCreate(['key' => $k], ['value' => $v]);
        }
    }

    public function test_auth_show_reset_and_admin_user_controller_full_coverage(): void
    {
        Storage::fake('public');

        $this->get(route('password.reset', ['token' => 'abc123', 'email' => 'tes@example.com']))->assertOk();

        $admin = Admin::create(['name' => 'Admin A', 'email' => 'aa@ordino.test', 'password' => 'secret123']);
        $other = Admin::create(['name' => 'Admin B', 'email' => 'ab@ordino.test', 'password' => 'secret123']);

        // Store duplicate email
        $this->actingAs($admin, 'admin')->post(route('admin.users.store'), [
            'name' => 'Dup', 'email' => 'ab@ordino.test', 'password' => 'secret123', 'role' => 'admin',
        ])->assertSessionHasErrors('email');

        // Store new admin with photo
        $this->actingAs($admin, 'admin')->post(route('admin.users.store'), [
            'name' => 'Admin C', 'email' => 'ac@ordino.test', 'password' => 'secret123', 'role' => 'admin',
            'photo' => UploadedFile::fake()->image('admin.jpg', 200, 200),
        ])->assertRedirect(route('admin.users'));

        // Update duplicate email
        $this->actingAs($admin, 'admin')->put(route('admin.users.update', ['admin', $other->id]), [
            'name' => 'Admin B', 'email' => 'aa@ordino.test',
        ])->assertSessionHasErrors('email');

        // Create & edit cashier with shift + delete cashier with shift attached to order
        $cashier = Cashier::create(['name' => 'Kasir S', 'email' => 'ks@ordino.test', 'password' => 'secret123', 'shift' => 'Pagi']);
        $this->actingAs($admin, 'admin')->get(route('admin.users', ['ubah' => 'cashier:' . $cashier->id]))->assertOk();
        $this->actingAs($admin, 'admin')->put(route('admin.users.update', ['cashier', $cashier->id]), [
            'name' => 'Kasir S2', 'email' => 'ks@ordino.test', 'shift' => 'Sore', 'position' => 'kasir',
            'photo' => UploadedFile::fake()->image('k.jpg', 200, 200),
        ])->assertRedirect(route('admin.users'));

        $shift = Shift::create(['cashier_id' => $cashier->id, 'opened_at' => now()->subHour(), 'opening_cash' => 50000]);
        $order = Order::create([
            'order_code' => 'OD9988', 'cashier_id' => $cashier->id, 'shift_id' => $shift->id,
            'customer_name' => 'Tamu', 'order_type' => 'takeaway', 'total_price' => 25000,
            'payment_method' => 'cashier', 'payment_status' => 'lunas', 'order_status' => 'selesai',
            'payment_expires_at' => now()->addMinutes(15), 'paid_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')->delete(route('admin.users.destroy', ['cashier', $cashier->id]))->assertRedirect(route('admin.users'));
        $this->assertNull($order->fresh()->shift_id);
        $this->assertNull(Cashier::find($cashier->id));
    }

    public function test_weather_service_and_chatbot_service_remaining_branches(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => fn () => throw new ConnectionException('network down'),
            'api.open-meteo.com/*' => Http::response(['current' => ['temperature_2m' => 25, 'weather_code' => 45]]),
        ]);

        $ws = app(WeatherService::class);
        $this->assertSame('Hujan petir', $ws->label(95));
        $this->assertSame('Berawan', $ws->label(77));
        $this->assertNull($ws->geocode('Jakarta'));

        $iced = Product::create(['name' => 'Es Latte', 'category' => 'Dingin', 'price' => 28000, 'stock' => 10, 'iced' => true]);
        $this->assertStringContainsString('Cocok dinikmati', $ws->reason($iced, ['key' => 'hujan', 'label' => 'Hujan', 'temp' => 22]));

        $bot = app(ChatBotService::class);
        $me = ['role' => 'customer', 'customer_id' => null, 'session_key' => 'guest:1', 'name' => 'Tamu'];
        $this->assertArrayHasKey('text', $bot->answer('halo', $me));
        $this->assertArrayHasKey('text', $bot->answer('cara bayar gimana?', $me));
        $this->assertArrayHasKey('text', $bot->answer('alamat kedai dimana?', $me));
        $this->assertArrayHasKey('text', $bot->answer('bisa antar delivery gofood?', $me));
        $this->assertArrayHasKey('text', $bot->answer('jam buka berapa?', $me));
        $this->assertArrayHasKey('text', $bot->answer('info stempel dan voucher', $me));
        $this->assertArrayHasKey('text', $bot->answer('cara reservasi meja', $me));
        $this->assertArrayHasKey('text', $bot->answer('status pesanan saya', $me));
        $this->assertArrayHasKey('text', $bot->answer('rekomendasi kopi enak', $me));

        $cust = Customer::create(['name' => 'Dodo', 'email' => 'dodo@example.com', 'password' => 'secret123']);
        $meAuth = ['role' => 'Pelanggan', 'id' => $cust->id, 'key' => 'customer:' . $cust->id, 'name' => 'Dodo'];
        $this->assertStringContainsString('tidak menemukan', strtolower($bot->answer('cek pesanan OD99999', $meAuth)['text']));

        // No active orders, 1 past order
        $past = Order::create([
            'order_code' => 'OD5501', 'customer_id' => $cust->id, 'customer_name' => 'Dodo',
            'order_type' => 'takeaway', 'total_price' => 28000, 'payment_method' => 'online',
            'payment_status' => 'lunas', 'order_status' => 'selesai', 'paid_at' => now(),
            'payment_expires_at' => now()->addMinutes(15),
        ]);
        $this->assertStringContainsString('OD5501', $bot->answer('status pesanan saya', $meAuth)['text']);
        $this->assertStringContainsString('OD5501', $bot->answer('cek pesanan OD5501', $meAuth)['text']);

        // Active order with ETA
        Order::create([
            'order_code' => 'OD5502', 'customer_id' => $cust->id, 'customer_name' => 'Dodo',
            'order_type' => 'takeaway', 'total_price' => 28000, 'payment_method' => 'online',
            'payment_status' => 'lunas', 'order_status' => 'diracik', 'paid_at' => now(),
            'prep_started_at' => now(), 'prep_minutes' => 10, 'payment_expires_at' => now()->addMinutes(15),
        ]);
        $this->assertStringContainsString('OD5502', $bot->answer('status pesanan saya', $meAuth)['text']);

        // Staff asking for handoff
        $meAdmin = ['role' => 'Admin', 'id' => 1, 'key' => 'admin:1', 'name' => 'Admin'];
        $this->assertStringContainsString('staf', strtolower($bot->answer('hubungkan ke staf', $meAdmin)['text']));

        // Gemini non-200 and exception branches
        config(['services.gemini.key' => 'fake-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([], 500)
                ->whenEmpty(fn () => throw new ConnectionException('timeout')),
        ]);
        $this->assertNull($bot->gemini('apakah ada wifi?', $meAuth));
        $this->assertNull($bot->gemini('apakah ada colokan?', $meAuth));
    }

    public function test_ensure_role_and_user_controller_direct_edge_cases(): void
    {
        $inactive = Customer::create(['name' => 'OffX', 'email' => 'offx@example.com', 'password' => 'secret123', 'is_active' => false]);
        $req = \Illuminate\Http\Request::create('/admin', 'GET');
        $req->setUserResolver(fn () => $inactive);
        $res = (new \App\Http\Middleware\EnsureRole())->handle($req, fn () => response('ok'), 'admin');
        $this->assertSame(302, $res->getStatusCode());

        $ctrl = app(\App\Http\Controllers\Admin\UserController::class);
        foreach (['toggle', 'destroy'] as $method) {
            try {
                $ctrl->$method($req, 'invalid', 1);
                $this->fail("Expected 404 for {$method}");
            } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) {
                $this->assertSame(404, $e->getStatusCode());
            }
        }
    }

    public function test_chat_bridge_service_format_and_ingest_branches(): void
    {
        $bridge = app(\App\Services\ChatBridgeService::class);

        $parent = \App\Models\ChatMessage::create([
            'sender_key' => 'guest:1', 'nickname' => 'Andi', 'role_label' => 'Tamu',
            'room' => 'umum', 'topic' => 'umum', 'body' => 'Halo semuanya', 'source' => 'web',
        ]);
        $child = \App\Models\ChatMessage::create([
            'sender_key' => 'guest:2', 'nickname' => 'Budi', 'role_label' => 'Tamu',
            'room' => 'barista', 'topic' => 'umum', 'reply_to_id' => $parent->id,
            'body' => 'Halo juga', 'source' => 'web',
        ]);
        $formatted = $bridge->formatOutgoing($child->load('replyTo'));
        $this->assertStringContainsString('#Barista', $formatted);
        $this->assertStringContainsString('balas @Andi', $formatted);

        $this->assertNull($bridge->ingestTcpLine('   '));
        $this->assertNull($bridge->ingestTcpLine('*** Ordino-Web bergabung ***'));
        $this->assertNull($bridge->ingestTcpLine('*** Ordino-Web keluar ***'));
        $this->assertNull($bridge->ingestTcpLine('baris tanpa format bracket'));
        $sysMsg = $bridge->ingestTcpLine('[SERVER] Maintenance sebentar');
        $this->assertNotNull($sysMsg);
        $this->assertSame('system', $sysMsg->source);
    }

    public function test_midtrans_service_sync_status_early_returns(): void
    {
        $mt = app(\App\Services\MidtransService::class);
        $svc = app(\App\Services\OrderService::class);

        config(['services.midtrans.server_key' => '']);
        $order = Order::create([
            'order_code' => 'ODMT1', 'customer_name' => 'Test',
            'order_type' => 'takeaway', 'total_price' => 20000,
            'payment_method' => 'cashier', 'payment_status' => 'lunas',
            'order_status' => 'baru', 'payment_expires_at' => now()->addMinutes(15),
        ]);
        $this->assertNull($mt->syncStatus($order, $svc));
    }

    public function test_tcp_chat_server_on_log_callback(): void
    {
        $logged = [];
        $server = new \App\Services\TcpChatServer(app(\App\Services\ChatBridgeService::class), '127.0.0.1', 0, null, false);
        $this->assertSame($server, $server->onLog(function (string $entry) use (&$logged) {
            $logged[] = $entry;
        }));
        $this->assertFalse($server->isRunning());
        $server->tick();
        $server->start();
        $server->start();
        $this->assertTrue($server->isRunning());
        $server->stop();
    }
}
