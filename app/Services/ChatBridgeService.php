<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\ChatPresence;
use Illuminate\Support\Facades\Cache;

/**
 * Bridge protokol TCP Socket (AF_INET, SOCK_STREAM, UTF-8 + newline \n)
 * untuk menghubungkan Live Chat Web Ordino Coffee dengan TCP Chat Server internal.
 */
class ChatBridgeService
{
    public const BRIDGE_HEARTBEAT_KEY = 'ordino.chat.bridge_heartbeat';
    public const TCP_STATUS_CACHE_KEY = 'ordino.chat.tcp_online';

    public function host(): string
    {
        return (string) config('chat.tcp_host', '127.0.0.1');
    }

    public function port(): int
    {
        return (int) config('chat.tcp_port', 5050);
    }

    public function timeout(): float
    {
        return (float) config('chat.connect_timeout', 0.4);
    }

    /** Framing pesan TCP: teks UTF-8 satu baris diakhiri newline (\n). */
    public function wire(string $text): string
    {
        $clean = str_replace(["\r\n", "\r", "\n"], ' ', trim($text));
        return $clean . "\n";
    }

    /** Format pesan web menjadi frame wire TCP standar: [Nickname] [#Ruang] isi pesan. */
    public function formatOutgoing(ChatMessage $msg): string
    {
        $parts = [];
        $room = $msg->room ?: 'umum';
        if ($room !== 'umum') {
            $parts[] = '#' . ucfirst($room);
        } elseif ($msg->topic && $msg->topic !== 'umum') {
            $parts[] = '#' . ucfirst($msg->topic);
        }
        if ($msg->replyTo) {
            $snippet = mb_strimwidth($msg->replyTo->body, 0, 40, '…');
            $parts[] = '(balas @' . $msg->replyTo->nickname . ': "' . $snippet . '")';
        }
        $parts[] = $msg->body;
        return '[' . $msg->nickname . '] ' . implode(' ', $parts);
    }

    /** Apakah TCP Server internal (`php artisan ordino:tcp-server`) atau bridge sedang aktif? */
    public function isBridgeActive(): bool
    {
        return (bool) Cache::get(self::BRIDGE_HEARTBEAT_KEY, false);
    }

    /** Cek ketersediaan TCP Chat Server tanpa error jika offline. */
    public function probeTcp(bool $fresh = false): bool
    {
        if (! $fresh && $this->isBridgeActive()) {
            return (bool) Cache::get(self::TCP_STATUS_CACHE_KEY, true);
        }

        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_client(
            sprintf('tcp://%s:%d', $this->host(), $this->port()),
            $errno,
            $errstr,
            $this->timeout()
        );

        if (is_resource($sock)) {
            @fclose($sock);
            Cache::put(self::TCP_STATUS_CACHE_KEY, true, 5);
            return true;
        }

        Cache::put(self::TCP_STATUS_CACHE_KEY, false, 5);
        return false;
    }

    /** Ringkasan status koneksi untuk header, widget floating, dan halaman /chat. */
    public function status(bool $fresh = false): array
    {
        if (! config('chat.tcp_enabled', true)) {
            return [
                'online' => true,
                'bridge_active' => false,
                'mode' => 'web_mode',
                'mode_label' => 'Live Chat Online (Mode Web)',
                'host' => $this->host(),
                'port' => $this->port(),
            ];
        }

        $bridge = $this->isBridgeActive();
        $online = $this->probeTcp($fresh);
        $mode = ! $online ? 'offline' : ($bridge ? 'bridge_2way' : 'direct_tcp');

        return [
            'online' => $online,
            'bridge_active' => $bridge,
            'mode' => $mode,
            'mode_label' => match ($mode) {
                'bridge_2way' => 'TCP Server Internal Aktif (Port ' . $this->port() . ')',
                'direct_tcp' => 'TCP Socket Langsung (Port ' . $this->port() . ')',
                default => 'TCP Server Offline (Mode Lokal)',
            },
            'host' => $this->host(),
            'port' => $this->port(),
        ];
    }

    /**
     * Teruskan pesan dari web ke TCP Chat Server.
     * Jika server internal/bridge aktif, daemon akan menyiarkan otomatis dalam ~120ms tanpa duplikasi.
     * Jika hanya socket TCP murni yang aktif, kirim langsung lewat socket singkat.
     */
    public function pushMessage(ChatMessage $msg): bool
    {
        // Ruang privat (admin / barista) atau mode web murni tidak disiarkan ke saluran publik TCP
        if (($msg->room ?: 'umum') !== 'umum' || ! config('chat.tcp_enabled', true)) {
            $msg->update(['tcp_synced' => true, 'delivery_status' => 'delivered']);
            return true;
        }

        if ($this->isBridgeActive()) {
            return (bool) Cache::get(self::TCP_STATUS_CACHE_KEY, true);
        }

        return $this->sendDirect($msg);
    }

    /** Kirim satu frame pesan langsung lewat TCP socket ke TCP Chat Server. */
    public function sendDirect(ChatMessage $msg): bool
    {
        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_client(
            sprintf('tcp://%s:%d', $this->host(), $this->port()),
            $errno,
            $errstr,
            $this->timeout()
        );

        if (! is_resource($sock)) {
            Cache::put(self::TCP_STATUS_CACHE_KEY, false, 5);
            return false;
        }

        try {
            stream_set_timeout($sock, 1);
            $join = $this->wire('*** ' . $msg->nickname . ' bergabung ***');
            $line = $this->wire($this->formatOutgoing($msg));
            $ok = @fwrite($sock, $join . $line) !== false;
            @fflush($sock);
            if ($ok) {
                $msg->update(['tcp_synced' => true, 'delivery_status' => 'delivered']);
                Cache::put(self::TCP_STATUS_CACHE_KEY, true, 5);
            }
            return $ok;
        // @codeCoverageIgnoreStart
        } catch (\Throwable $e) {
            return false;
        // @codeCoverageIgnoreEnd
        } finally {
            @fclose($sock);
        }
    }

    /**
     * Parse satu baris UTF-8 masuk dari TCP Chat Server dan simpan ke database web.
     * Menangani pesan [Nickname] teks, [SERVER] ..., dan *** Nickname bergabung/keluar ***.
     */
    public function ingestTcpLine(string $rawLine): ?ChatMessage
    {
        $line = trim($rawLine);
        if ($line === '') {
            return null;
        }

        $bridgeNick = (string) config('chat.bridge_nick', 'Ordino-Web');

        // 1. Notifikasi bergabung
        if (preg_match('/^\*\*\*\s+(.+?)\s+bergabung\s+\*\*\*$/u', $line, $m)) {
            $nick = trim($m[1]);
            if ($nick === '' || strcasecmp($nick, $bridgeNick) === 0 || strcasecmp($nick, 'Ordino-Web-Bridge') === 0) {
                return null;
            }
            ChatPresence::updateOrCreate(
                ['session_key' => 'tcp:' . mb_strtolower($nick)],
                ['nickname' => mb_substr($nick, 0, 60), 'role_label' => 'Client TCP', 'source' => 'tcp_client', 'is_typing' => false, 'last_seen_at' => now()]
            );
            return ChatMessage::create([
                'sender_key' => 'system:tcp',
                'nickname' => 'Sistem TCP',
                'role_label' => 'Sistem',
                'topic' => 'umum',
                'body' => "{$nick} bergabung lewat koneksi TCP.",
                'source' => 'system',
                'delivery_status' => 'delivered',
                'tcp_synced' => true,
            ]);
        }

        // 2. Notifikasi keluar
        if (preg_match('/^\*\*\*\s+(.+?)\s+keluar\s+\*\*\*$/u', $line, $m)) {
            $nick = trim($m[1]);
            if ($nick === '' || strcasecmp($nick, $bridgeNick) === 0 || strcasecmp($nick, 'Ordino-Web-Bridge') === 0) {
                return null;
            }
            ChatPresence::where('session_key', 'tcp:' . mb_strtolower($nick))->delete();
            return ChatMessage::create([
                'sender_key' => 'system:tcp',
                'nickname' => 'Sistem TCP',
                'role_label' => 'Sistem',
                'topic' => 'umum',
                'body' => "{$nick} keluar dari ruang obrolan.",
                'source' => 'system',
                'delivery_status' => 'delivered',
                'tcp_synced' => true,
            ]);
        }

        // 3. Pesan standar TCP: [Nickname] isi pesan
        if (preg_match('/^\[([^\]]+)\]\s*(.+)$/u', $line, $m)) {
            $nick = trim($m[1]);
            $body = trim($m[2]);
            // @codeCoverageIgnoreStart
            if ($body === '') {
                return null;
            }
            // @codeCoverageIgnoreEnd
            if (strtoupper($nick) === 'SERVER') {
                return ChatMessage::create([
                    'sender_key' => 'system:server',
                    'nickname' => 'TCP Server',
                    'role_label' => 'Sistem',
                    'topic' => 'umum',
                    'body' => $body,
                    'source' => 'system',
                    'delivery_status' => 'delivered',
                    'tcp_synced' => true,
                ]);
            }

            // Client TCP eksternal hanya masuk ke ruang publik 'umum' (tidak boleh masuk ruang privat)
            $room = 'umum';
            if (preg_match('/^#(admin|barista|kasir|umum)\b\s*/i', $body, $rm)) {
                $body = trim(substr($body, strlen($rm[0]))) ?: $body;
            }

            $topic = 'umum';
            if (preg_match('/^#(racikan|pesanan|reservasi)\b\s*/i', $body, $tm)) {
                $topic = strtolower($tm[1]);
                $body = trim(substr($body, strlen($tm[0]))) ?: $body;
            }

            // Cegah duplikasi jika pesan web yang sama baru saja dikirim & ter-echo lewat bridge
            $isEcho = ChatMessage::where('source', 'web')
                ->where('nickname', mb_substr($nick, 0, 60))
                ->where('body', $body)
                ->where('created_at', '>=', now()->subSeconds(30))
                ->exists();
            if ($isEcho) {
                return null;
            }

            ChatPresence::updateOrCreate(
                ['session_key' => 'tcp:' . mb_strtolower($nick)],
                ['nickname' => mb_substr($nick, 0, 60), 'role_label' => 'Client TCP', 'source' => 'tcp_client', 'is_typing' => false, 'last_seen_at' => now()]
            );

            return ChatMessage::create([
                'sender_key' => 'tcp:' . mb_strtolower($nick),
                'nickname' => mb_substr($nick, 0, 60),
                'role_label' => 'Client TCP',
                'room' => $room,
                'topic' => $topic,
                'body' => $body,
                'source' => 'tcp_client',
                'delivery_status' => 'delivered',
                'tcp_synced' => true,
            ]);
        }

        return null;
    }
}
