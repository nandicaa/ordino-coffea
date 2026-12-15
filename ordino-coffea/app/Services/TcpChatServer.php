<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\ChatPresence;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Native PHP Multi-Client TCP Chat Server bawaan Ordino Coffee.
 *
 * Menggunakan AF_INET / SOCK_STREAM (stream_socket_server), framing UTF-8 + newline (\n),
 * serta I/O multiplexing non-blocking (stream_select) untuk melayani banyak client sekaligus,
 * mencatat log aktivitas ke storage/logs/chat_tcp.log, dan menyinkronkan pesan 2-arah
 * secara otomatis dengan database Live Chat "Ordino Barista Lounge".
 */
class TcpChatServer
{
    public const SHUTDOWN_NOTICE = '[SERVER] Server TCP Ordino akan dimatikan...';

    /** @var resource|null */
    private $serverSock = null;

    /** @var array<int, array{sock: resource, endpoint: string, nickname: string, buffer: string}> */
    private array $clients = [];

    private bool $running = false;
    private int $boundPort = 0;
    private float $lastDbSync = 0.0;

    /** @var callable|null */
    private $onLog = null;

    public function __construct(
        private readonly ChatBridgeService $bridge,
        private readonly string $bindHost = '0.0.0.0',
        private readonly int $port = 5050,
        private readonly ?string $logFile = null,
        private readonly bool $dbSync = true,
    ) {}

    public function onLog(callable $callback): self
    {
        $this->onLog = $callback;
        return $this;
    }

    public function isRunning(): bool
    {
        return $this->running && is_resource($this->serverSock);
    }

    public function port(): int
    {
        return $this->boundPort ?: $this->port;
    }

    public function logFilePath(): string
    {
        return $this->logFile ?: (string) config('chat.log_file', storage_path('logs/chat_tcp.log'));
    }

    /** Daftar ringkas client TCP aktif: [['id' => int, 'nickname' => string, 'endpoint' => string], ...]. */
    public function clientsSnapshot(): array
    {
        $out = [];
        foreach ($this->clients as $id => $rec) {
            $out[] = ['id' => $id, 'nickname' => $rec['nickname'], 'endpoint' => $rec['endpoint']];
        }
        return $out;
    }

    /** Membuka listening socket TCP non-blocking (AF_INET, SOCK_STREAM). */
    public function start(): void
    {
        if ($this->isRunning()) {
            return;
        }

        $context = stream_context_create([
            'socket' => ['so_reuseaddr' => true, 'backlog' => 64],
        ]);

        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_server(
            sprintf('tcp://%s:%d', $this->bindHost, $this->port),
            $errno,
            $errstr,
            STREAM_SERVER_BIND | STREAM_SERVER_LISTEN,
            $context
        );

        if (! is_resource($sock)) {
            throw new RuntimeException("Gagal memulai TCP Chat Server di {$this->bindHost}:{$this->port} ({$errstr}, kode {$errno}).");
        }

        stream_set_blocking($sock, false);
        $name = (string) stream_socket_get_name($sock, false);
        $parts = explode(':', $name);
        $this->boundPort = (int) end($parts);
        $this->serverSock = $sock;
        $this->running = true;

        $this->touchHeartbeat(true);
        $this->writeLog("Server TCP Ordino dimulai pada {$this->bindHost}:{$this->boundPort}");
    }

    /**
     * Satu siklus event loop non-blocking:
     * 1) Perbarui heartbeat status Online,
     * 2) Terima koneksi client baru & baca frame UTF-8 + \n lewat stream_select(),
     * 3) Sinkronkan pesan web pending (tcp_synced=false) ke semua client TCP.
     */
    public function tick(int $timeoutUs = 100000): void
    {
        if (! $this->isRunning()) {
            return;
        }

        $this->touchHeartbeat(true);

        $read = [$this->serverSock];
        foreach ($this->clients as $rec) {
            if (is_resource($rec['sock'])) {
                $read[] = $rec['sock'];
            }
        }

        $write = null;
        $except = null;
        $ready = @stream_select($read, $write, $except, 0, max(0, $timeoutUs));

        if ($ready !== false && $ready > 0) {
            foreach ($read as $sock) {
                if ($sock === $this->serverSock) {
                    $this->acceptPendingClients();
                } else {
                    $this->readFromClient($sock);
                }
            }
        }

        if ($this->dbSync && (microtime(true) - $this->lastDbSync) >= 0.12) {
            $this->lastDbSync = microtime(true);
            $this->flushWebOutbox();
        }
    }

    /** Mengirim frame UTF-8 + \n ke semua client aktif kecuali pengirim (bila diset). */
    public function broadcast(string $line, ?int $exceptId = null): void
    {
        $frame = $this->bridge->wire($line);
        $deadIds = [];

        foreach ($this->clients as $id => $rec) {
            if ($exceptId !== null && $id === $exceptId) {
                continue;
            }
            if (! is_resource($rec['sock'])) {
                $deadIds[] = $id;
                continue;
            }
            $written = @fwrite($rec['sock'], $frame);
            if ($written === false) {
                $deadIds[] = $id;
            }
        }

        foreach ($deadIds as $id) {
            $this->disconnectClient($id, false);
        }
    }

    /** Menghentikan server secara rapi: kirim notifikasi shutdown, tutup seluruh client & listener. */
    public function stop(): void
    {
        if (! $this->running && ! is_resource($this->serverSock)) {
            return;
        }

        $this->running = false;
        $notice = $this->bridge->wire(self::SHUTDOWN_NOTICE);

        foreach ($this->clients as $id => $rec) {
            if (is_resource($rec['sock'])) {
                @fwrite($rec['sock'], $notice);
                @stream_socket_shutdown($rec['sock'], STREAM_SHUT_RDWR);
                @fclose($rec['sock']);
            }
            unset($this->clients[$id]);
        }

        if (is_resource($this->serverSock)) {
            @fclose($this->serverSock);
        }
        $this->serverSock = null;

        if ($this->dbSync) {
            try {
                ChatPresence::where('source', 'tcp_client')->delete();
            } catch (\Throwable $e) {
            }
        }

        $this->touchHeartbeat(false);
        $this->writeLog('Server TCP Ordino dimatikan secara rapi. Semua koneksi ditutup.');
    }

    private function acceptPendingClients(): void
    {
        while (is_resource($this->serverSock)) {
            $conn = @stream_socket_accept($this->serverSock, 0, $peerName);
            if (! is_resource($conn)) {
                break;
            }
            stream_set_blocking($conn, false);
            $id = (int) $conn;
            $endpoint = $peerName ?: "client-{$id}";
            $this->clients[$id] = [
                'sock' => $conn,
                'endpoint' => $endpoint,
                'nickname' => $endpoint,
                'buffer' => '',
            ];
            $total = count($this->clients);
            $this->writeLog("{$endpoint} bergabung. Total client aktif: {$total}");
        }
    }

    /** @param resource $sock */
    private function readFromClient($sock): void
    {
        $id = (int) $sock;
        if (! isset($this->clients[$id])) {
            return;
        }

        $chunk = @fread($sock, 4096);
        if ($chunk === '' || $chunk === false) {
            if (! is_resource($sock) || feof($sock)) {
                $this->disconnectClient($id, true);
            }
            return;
        }

        $this->clients[$id]['buffer'] .= $chunk;

        while (isset($this->clients[$id]) && ($pos = strpos($this->clients[$id]['buffer'], "\n")) !== false) {
            $line = rtrim(substr($this->clients[$id]['buffer'], 0, $pos), "\r");
            $this->clients[$id]['buffer'] = substr($this->clients[$id]['buffer'], $pos + 1);
            if ($line !== '') {
                $this->handleClientLine($id, $line);
            }
        }
    }

    private function handleClientLine(int $id, string $line): void
    {
        if (! isset($this->clients[$id])) {
            return;
        }

        $endpoint = $this->clients[$id]['endpoint'];
        $nick = $this->extractNickname($line);
        if ($nick !== null && $this->clients[$id]['nickname'] !== $nick) {
            $this->clients[$id]['nickname'] = $nick;
        }

        $this->writeLog("{$endpoint} | {$line}");
        $this->broadcast($line, $id);

        // Jika baris ini adalah pesan keluar eksplisit, lepaskan koneksi secara rapi
        if (preg_match('/^\*\*\*\s+(.+?)\s+keluar\s+\*\*\*$/u', $line)) {
            if ($this->dbSync) {
                $this->bridge->ingestTcpLine($line);
            }
            $this->disconnectClient($id, false);
            return;
        }

        if ($this->dbSync) {
            $this->bridge->ingestTcpLine($line);
        }
    }

    private function disconnectClient(int $id, bool $announceLeave): void
    {
        if (! isset($this->clients[$id])) {
            return;
        }

        $rec = $this->clients[$id];
        unset($this->clients[$id]);

        if (is_resource($rec['sock'])) {
            @fclose($rec['sock']);
        }

        $total = count($this->clients);
        $this->writeLog("{$rec['endpoint']} ({$rec['nickname']}) keluar. Sisa client aktif: {$total}");

        if ($announceLeave && $rec['nickname'] !== $rec['endpoint']) {
            $leaveLine = "*** {$rec['nickname']} keluar ***";
            $this->broadcast($leaveLine);
            if ($this->dbSync) {
                $this->bridge->ingestTcpLine($leaveLine);
            }
        }
    }

    /** Ambil pesan web publik (ruang umum) yang belum disinkronkan lalu broadcast ke semua client TCP. */
    private function flushWebOutbox(): void
    {
        try {
            $pending = ChatMessage::with('replyTo')
                ->where('source', 'web')
                ->where('room', 'umum')
                ->where('tcp_synced', false)
                ->orderBy('id')
                ->limit(20)
                ->get();

            foreach ($pending as $msg) {
                $wireLine = $this->bridge->formatOutgoing($msg);
                $this->broadcast($wireLine);
                $msg->update(['tcp_synced' => true, 'delivery_status' => 'delivered']);
                $this->writeLog("WEB -> TCP | {$wireLine}");
            }
        } catch (\Throwable $e) {
            // Biarkan loop tetap hidup walau DB sempat sibuk
        }
    }

    private function extractNickname(string $line): ?string
    {
        if (preg_match('/^\*\*\*\s+(.+?)\s+bergabung\s+\*\*\*$/u', trim($line), $m)) {
            return trim($m[1]) ?: null;
        }
        if (preg_match('/^\[([^\]]+)\]\s*(.*)$/u', trim($line), $m)) {
            $candidate = trim($m[1]);
            if ($candidate !== '' && strtoupper($candidate) !== 'SERVER') {
                return $candidate;
            }
        }
        return null;
    }

    private function touchHeartbeat(bool $online): void
    {
        if (! $this->dbSync) {
            return;
        }
        try {
            if ($online) {
                Cache::put(ChatBridgeService::BRIDGE_HEARTBEAT_KEY, true, 6);
                Cache::put(ChatBridgeService::TCP_STATUS_CACHE_KEY, true, 6);
            } else {
                Cache::forget(ChatBridgeService::BRIDGE_HEARTBEAT_KEY);
                Cache::put(ChatBridgeService::TCP_STATUS_CACHE_KEY, false, 5);
            }
        } catch (\Throwable $e) {
        }
    }

    private function writeLog(string $message): void
    {
        $entry = '[' . now()->format('Y-m-d H:i:s') . '] ' . $message;
        $path = $this->logFilePath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($path, $entry . PHP_EOL, FILE_APPEND | LOCK_EX);

        if ($this->onLog !== null) {
            ($this->onLog)($entry);
        }
    }
}
