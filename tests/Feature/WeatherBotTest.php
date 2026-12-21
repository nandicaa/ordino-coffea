<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ChatMessage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\WeatherService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherBotTest extends TestCase
{
    use RefreshDatabase;

    private Customer $sari;
    private Customer $budi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Cache::flush();
        config(['services.gemini.key' => null]);
        $this->sari = Customer::create(['name' => 'Sari Wulandari', 'email' => 'sari@test.id', 'wa' => '0812', 'password' => 'rahasia123']);
        $this->budi = Customer::create(['name' => 'Budi', 'email' => 'budi@test.id', 'wa' => '0813', 'password' => 'rahasia123']);
    }

    private function as($user, string $guard = 'customer'): static
    {
        $this->app['auth']->forgetGuards();
        return $this->actingAs($user, $guard);
    }

    private function fakeWeather(float $temp, int $code): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response(['current' => ['temperature_2m' => $temp, 'weather_code' => $code]])]);
    }

    private function ask(string $body): array
    {
        return $this->postJson(route('chat.send'), ['body' => $body, 'room' => 'umum'])->assertCreated()->json();
    }

    public function test_rainy_weather_shows_card_with_tagged_menu_first(): void
    {
        $this->fakeWeather(24, 63);
        $tagged = Product::where('category', 'Makanan')->firstOrFail();
        $tagged->update(['weather_tags' => ['hujan'], 'stock' => 50]);

        $res = $this->get('/')->assertOk()->assertSee('Rekomendasi Cuaca Hari Ini')->assertSee('Hujan di Jakarta, 24°C', false);
        $picks = $res->viewData('weatherPicks');
        $this->assertSame($tagged->id, $picks[0]['p']->id);
        // Tanpa tag: hujan memilih sajian hangat (bukan es).
        foreach (array_slice($picks, 1) as $w) $this->assertFalse($w['p']->iced);

        $this->get('/')->assertOk();
        Http::assertSentCount(1); // cache: API hanya dipanggil sekali
    }

    public function test_hot_weather_picks_iced_and_threshold_is_adjustable(): void
    {
        $this->fakeWeather(33, 1);
        $w = app(WeatherService::class)->current();
        $this->assertSame('panas', $w['key']);
        $picks = app(WeatherService::class)->recommend(Product::catalog()->get(), $w, 3);
        foreach ($picks as $p) $this->assertTrue(Product::find($p['id'])->iced);

        Setting::put(['weather_hot' => '35']);
        $this->assertSame('cerah', app(WeatherService::class)->classify(1, 33));
        $this->assertSame('mendung', app(WeatherService::class)->classify(3, 27));
    }

    public function test_weather_failure_falls_back_without_error(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response('down', 500)]);
        $this->get('/')->assertOk()->assertDontSee('Rekomendasi Cuaca Hari Ini')->assertSee('Menu Favorit Pelanggan');
        $this->getJson(route('menu.match', ['mood' => 'cuaca']))->assertOk()->assertJsonPath('weather', null)->assertJsonCount(3, 'results');
        $this->get(route('menu'))->assertOk()->assertDontSee('Cuaca hari ini')->assertDontSee('name="m_temp"', false);
        $this->getJson(route('menu.match', ['mood' => 'fokus']))->assertOk()->assertJsonPath('serve', 'bebas');
    }

    public function test_menu_shows_weather_and_recommends_automatically_without_manual_choice(): void
    {
        $this->fakeWeather(26, 3);
        $this->get(route('menu'))->assertOk()
            ->assertSee('Cuaca hari ini')->assertSee('26°C')->assertSee('Mendung')->assertSee('Minuman hangat')
            ->assertSee('data-apply-match', false)
            ->assertDontSee('name="m_temp"', false)->assertDontSee('data-mood="cuaca"', false);
        $this->getJson(route('menu.match', ['mood' => 'cuaca']))->assertOk()->assertJsonPath('weather.key', 'mendung')->assertJsonPath('weather.serve', 'panas');
        // Suasana hati lain juga otomatis mengikuti suhu cuaca (mendung -> sajian hangat), parameter temp diabaikan.
        $res = $this->getJson(route('menu.match', ['mood' => 'fokus', 'temp' => 'dingin']))->assertOk()->assertJsonPath('serve', 'panas');
        foreach ($res->json('results') as $r) $this->assertSame('Panas', $r['category']);
    }

    public function test_sunny_warm_day_recommends_cold_drinks(): void
    {
        $this->fakeWeather(30, 0);
        $w = app(WeatherService::class)->current();
        $this->assertSame('cerah', $w['key']);
        $this->assertSame('dingin', $w['serve']);
        $this->get(route('menu'))->assertOk()->assertSee('30°C')->assertSee('Minuman dingin');
        foreach (app(WeatherService::class)->recommend(Product::catalog()->get(), $w, 3) as $p) $this->assertTrue(Product::find($p['id'])->iced);
    }

    public function test_admin_sets_city_with_geocoding_and_tags_menu(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response(['results' => [['name' => 'Bandung', 'latitude' => -6.9175, 'longitude' => 107.6191]]]),
            'api.open-meteo.com/*' => Http::response(['current' => ['temperature_2m' => 21, 'weather_code' => 2]]),
        ]);
        $admin = Admin::firstOrFail();
        $this->as($admin, 'admin')->put(route('admin.settings.weather'), [
            'weather_enabled' => '1', 'weather_city' => 'Bandung', 'weather_lat' => Setting::get('weather_lat'), 'weather_lon' => Setting::get('weather_lon'), 'weather_hot' => '32', 'weather_cold' => '22',
        ])->assertRedirect()->assertSessionHas('flash');
        $this->assertSame('Bandung', Setting::get('weather_city'));
        $this->assertSame('-6.9175', Setting::get('weather_lat'));
        $this->assertSame('dingin', app(WeatherService::class)->current()['key']);

        $p = Product::where('category', 'Panas')->firstOrFail();
        $this->as($admin, 'admin')->get(route('admin.menu.edit', $p))->assertOk()->assertSee('Cocok untuk cuaca');
    }

    public function test_bot_answers_privately_to_asker_only(): void
    {
        $this->as($this->sari);
        $d = $this->ask('@bot jam buka hari ini?');
        $this->assertTrue($d['message']['only_me']);
        $this->assertTrue($d['bot_message']['is_bot']);
        $this->assertSame('Bot', $d['bot_message']['role_label']);
        $this->assertStringContainsString('Jam buka', $d['bot_message']['body']);

        $this->ask('halo semua'); // pesan biasa tetap publik
        $this->as($this->budi);
        $bodies = collect($this->getJson(route('chat.state', ['room' => 'umum']))->json('messages'))->pluck('body');
        $this->assertContains('halo semua', $bodies);
        $this->assertNotContains('@bot jam buka hari ini?', $bodies);
        $this->assertFalse($bodies->contains(fn ($b) => str_contains($b, 'Jam buka')));

        $this->as($this->sari);
        $mine = collect($this->getJson(route('chat.state', ['room' => 'umum']))->json('messages'))->pluck('body');
        $this->assertContains('@bot jam buka hari ini?', $mine);
        $this->assertSame(2, ChatMessage::whereNotNull('visible_to')->where('tcp_synced', true)->count());
    }

    public function test_bot_order_status_only_shows_own_orders(): void
    {
        $mk = fn (Customer $c, string $status) => tap(Order::create(['order_code' => 'TMP' . uniqid(), 'customer_id' => $c->id, 'customer_name' => $c->name, 'order_type' => 'takeaway', 'payment_method' => 'cashier',
            'payment_status' => 'lunas', 'paid_at' => now(), 'payment_expires_at' => now(), 'order_status' => $status, 'total_price' => 30000, 'status_changed_at' => now()]), fn ($o) => $o->update(['order_code' => 'OD' . str_pad((string) $o->id, 4, '0', STR_PAD_LEFT)]));
        $mine = $mk($this->sari, 'diterima');
        $theirs = $mk($this->budi, 'baru');

        $this->as($this->sari);
        $a = $this->ask('@bot status pesananku')['bot_message']['body'];
        $this->assertStringContainsString($mine->order_code, $a);
        $this->assertStringNotContainsString($theirs->order_code, $a);

        $b = $this->ask('@bot status #' . $theirs->order_code)['bot_message']['body'];
        $this->assertStringContainsString('tidak menemukan', $b);

        $this->app['auth']->forgetGuards();
        $guest = $this->postJson(route('chat.send'), ['body' => '@bot status pesanan', 'room' => 'umum'])->json('bot_message.body');
        $this->assertStringContainsString('masuk dulu', $guest);
    }

    public function test_bot_handoff_to_staff_and_recommendation(): void
    {
        $this->fakeWeather(25, 61);
        $this->as($this->sari);
        $this->assertStringContainsString('Hujan di Jakarta', $this->ask('@bot rekomendasi menu dong')['bot_message']['body']);

        $this->ask('@bot apakah bisa pesan kue ulang tahun custom?');
        $h = $this->ask('@bot hubungkan ke staf')['bot_message']['body'];
        $this->assertStringStartsWith('Sudah kuteruskan ke staf', $h);
        $fwd = ChatMessage::where('room', 'barista')->where('thread_key', 'customer:' . $this->sari->id)->where('sender_key', 'customer:' . $this->sari->id)->sole();
        $this->assertStringContainsString('kue ulang tahun', $fwd->body);
        $this->assertNull($fwd->visible_to);
        // Dari Umum pun pelanggan langsung tersambung ke staf di tab Kasir / Barista.
        $this->getJson(route('chat.state', ['room' => 'barista']))->assertJsonPath('chat_mode', 'staff');
    }

    public function test_unknown_question_uses_gemini_then_falls_back(): void
    {
        $this->as($this->sari);
        $this->assertStringContainsString('hubungkan ke staf', $this->ask('@bot apakah ada wifi?')['bot_message']['body']);

        config(['services.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Maaf, info wifi belum tersedia.']]]]]])]);
        $this->assertSame('Maaf, info wifi belum tersedia.', $this->ask('@bot apakah ada wifi?')['bot_message']['body']);
        Http::assertSent(fn ($req) => $req->hasHeader('x-goog-api-key', 'test-key') && ! str_contains($req->body(), 'sari@test.id'));

        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'quota'], 429)]);
        $this->assertStringContainsString('hubungkan ke staf', $this->ask('@bot parkir motor di mana?')['bot_message']['body']);
    }
}
