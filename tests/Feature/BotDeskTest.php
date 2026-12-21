<?php

namespace Tests\Feature;

use App\Models\Cashier;
use App\Models\ChatMessage;
use App\Models\Customer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Ordino Bot sebagai penjawab pertama di tab Kasir / Barista, lalu menyambungkan ke staf. */
class BotDeskTest extends TestCase
{
    use RefreshDatabase;

    private Customer $sari;
    private Cashier $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Cache::flush();
        config(['services.gemini.key' => null]);
        Http::fake(['*' => Http::response([], 500)]);
        $this->sari = Customer::create(['name' => 'Sari Wulandari', 'email' => 'sari@test.id', 'wa' => '0812', 'password' => 'rahasia123']);
        $this->kasir = Cashier::where('email', 'barista@gmail.com')->firstOrFail();
    }

    private function as($user, string $guard): static
    {
        $this->app['auth']->forgetGuards();
        return $this->actingAs($user, $guard);
    }

    private function send(array $data): array
    {
        return $this->postJson(route('chat.send'), $data + ['room' => 'barista'])->assertCreated()->json();
    }

    private function staffThreads(): array
    {
        return $this->as($this->kasir, 'cashier')->getJson(route('chat.state', ['room' => 'barista']))->json('threads');
    }

    public function test_customer_desk_starts_with_bot_greeting_and_service_prompts(): void
    {
        $this->as($this->sari, 'customer');
        $d = $this->getJson(route('chat.state', ['room' => 'barista']))->assertOk()->json();
        $this->assertSame('bot', $d['chat_mode']);
        $this->assertContains('Hubungkan ke staf', $d['prompts']);
        $this->assertSame('Ordino Bot', end($d['messages'])['nickname']);
    }

    public function test_bot_answers_privately_and_staff_inbox_stays_empty(): void
    {
        $this->as($this->sari, 'customer');
        $d = $this->send(['body' => 'Jam buka hari ini?']);
        $this->assertStringStartsWith('Jam buka', $d['bot_message']['body']);
        $this->assertSame('bot', $d['chat_mode']);
        $this->assertSame([], $this->staffThreads());
    }

    public function test_handoff_connects_to_staff_bot_goes_quiet_and_back_to_bot(): void
    {
        $key = 'customer:' . $this->sari->id;
        $this->as($this->sari, 'customer');
        $this->send(['body' => 'Cara reservasi meja']);
        $this->send(['action' => 'handoff']);
        $this->assertSame('staff', $this->getJson(route('chat.state', ['room' => 'barista']))->json('chat_mode'));

        // Staf melihat thread (dengan konteks tanya-jawab bot) dan tanda "Minta staf".
        $threads = $this->staffThreads();
        $this->assertSame($key, $threads[0]['thread_key']);
        $this->assertSame('Sari Wulandari', $threads[0]['nickname']);
        $this->assertTrue($threads[0]['waiting']);

        // Saat tersambung, bot tidak membalas.
        $this->as($this->sari, 'customer');
        $d = $this->send(['body' => 'Jam buka hari ini?']);
        $this->assertNull($d['bot_message']);
        $this->assertSame(0, ChatMessage::where('thread_key', $key)->where('sender_key', 'bot:ordino')->where('id', '>', $d['message']['id'])->count());

        // Staf membalas -> tanda "Minta staf" hilang.
        $this->as($this->kasir, 'cashier')->send(['body' => 'Buka jam 10 kak', 'thread_key' => $key]);
        $this->assertFalse($this->staffThreads()[0]['waiting']);

        // Pelanggan kembali ke bot.
        $this->as($this->sari, 'customer');
        $this->assertSame('bot', $this->send(['action' => 'bot'])['chat_mode']);
        $this->assertStringStartsWith('Cara reservasi', $this->send(['body' => 'cara reservasi'])['bot_message']['body']);
    }

    public function test_typing_hubungkan_ke_staf_also_connects_and_guest_works(): void
    {
        $d = $this->send(['body' => 'Hubungkan ke staf']);
        $this->assertSame('staff', $d['chat_mode']);
        $this->assertCount(1, $this->staffThreads());
    }

    public function test_umum_keeps_bot_with_casual_prompts(): void
    {
        $this->as($this->sari, 'customer');
        $d = $this->getJson(route('chat.state', ['room' => 'umum']))->json();
        $this->assertNull($d['chat_mode']);
        $this->assertNotContains('@bot jam buka hari ini?', $d['prompts']);
        $r = $this->postJson(route('chat.send'), ['room' => 'umum', 'body' => '@bot jam buka?'])->assertCreated()->json();
        $this->assertTrue($r['message']['only_me']);
        $this->assertStringStartsWith('Jam buka', $r['bot_message']['body']);
    }
}
