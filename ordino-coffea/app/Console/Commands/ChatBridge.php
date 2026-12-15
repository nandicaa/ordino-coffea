<?php

namespace App\Console\Commands;

use App\Models\ChatMessage;
use App\Services\ChatBridgeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Opsional: Daemon TCP Bridge terpisah jika TCP Server dijalankan dengan --no-db-sync
 * atau di host/mesin lain. Untuk pemakaian standar, cukup jalankan `php artisan ordino:tcp-server`.
 */
class ChatBridge extends Command
{
    protected $signature = 'ordino:chat-bridge {--host= : Alamat TCP Chat Server} {--port= : Port TCP Chat Server}';
    protected $description = 'Daemon bridge 2-arah terpisah antara Web Ordino Coffee dan TCP Chat Server';

    public function handle(ChatBridgeService $bridge): int
    {
        $host = $this->option('host') ?: $bridge->host();
        $port = (int) ($this->option('port') ?: $bridge->port());
        $nick = (string) config('chat.bridge_nick', 'Ordino-Web');

        $this->info("Ordino TCP Chat Bridge dimulai -> target {$host}:{$port} sebagai {$nick}");

        while (true) {
            Cache::put(ChatBridgeService::BRIDGE_HEARTBEAT_KEY, true, 6);

            $errno = 0;
            $errstr = '';
            $sock = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 1.5);

            if (! is_resource($sock)) {
                Cache::put(ChatBridgeService::TCP_STATUS_CACHE_KEY, false, 5);
                $this->line('[' . now()->format('H:i:s') . "] Menunggu TCP Chat Server di {$host}:{$port}...");
                sleep(2);
                continue;
            }

            stream_set_blocking($sock, false);
            @fwrite($sock, $bridge->wire("*** {$nick} bergabung ***"));
            Cache::put(ChatBridgeService::TCP_STATUS_CACHE_KEY, true, 6);
            $this->info('[' . now()->format('H:i:s') . "] Terhubung ke TCP Chat Server ({$host}:{$port}).");

            $buffer = '';
            while (is_resource($sock) && ! feof($sock)) {
                Cache::put(ChatBridgeService::BRIDGE_HEARTBEAT_KEY, true, 6);
                Cache::put(ChatBridgeService::TCP_STATUS_CACHE_KEY, true, 6);

                $pending = ChatMessage::with('replyTo')
                    ->where('source', 'web')
                    ->where('room', 'umum')
                    ->where('tcp_synced', false)
                    ->orderBy('id')
                    ->limit(20)
                    ->get();

                foreach ($pending as $msg) {
                    $frame = $bridge->wire($bridge->formatOutgoing($msg));
                    $written = @fwrite($sock, $frame);
                    if ($written === false) {
                        break 2;
                    }
                    $msg->update(['tcp_synced' => true, 'delivery_status' => 'delivered']);
                    $this->line('[' . now()->format('H:i:s') . '] Web -> TCP: ' . trim($frame));
                }

                $read = [$sock];
                $write = null;
                $except = null;
                $ready = @stream_select($read, $write, $except, 0, 150000);
                if ($ready === false) {
                    break;
                }
                if ($ready > 0) {
                    $chunk = @fread($sock, 4096);
                    if ($chunk === '' || $chunk === false) {
                        if (feof($sock)) {
                            break;
                        }
                        continue;
                    }
                    $buffer .= $chunk;
                    while (($pos = strpos($buffer, "\n")) !== false) {
                        $line = rtrim(substr($buffer, 0, $pos), "\r");
                        $buffer = substr($buffer, $pos + 1);
                        if ($line !== '') {
                            $saved = $bridge->ingestTcpLine($line);
                            if ($saved) {
                                $this->line('[' . now()->format('H:i:s') . '] TCP -> Web: ' . $line);
                            }
                        }
                    }
                }
            }

            @fclose($sock);
            Cache::put(ChatBridgeService::TCP_STATUS_CACHE_KEY, false, 5);
            $this->warn('[' . now()->format('H:i:s') . '] Koneksi ke TCP Chat Server terputus. Mencoba menghubungkan ulang...');
            sleep(2);
        }
    }
}
