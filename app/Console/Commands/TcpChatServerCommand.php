<?php

namespace App\Console\Commands;

use App\Services\ChatBridgeService;
use App\Services\TcpChatServer;
use Illuminate\Console\Command;

/**
 * Menjalankan TCP Chat Server internal Ordino Coffee + Bridge 2-arah ke Web Barista Lounge
 * dalam satu perintah mandiri: `php artisan ordino:tcp-server`.
 */
class TcpChatServerCommand extends Command
{
    protected $signature = 'ordino:tcp-server
        {--host= : Alamat bind TCP (default 0.0.0.0)}
        {--port= : Port TCP (default 5050)}
        {--no-db-sync : Jalankan server TCP murni tanpa sinkronisasi database web}';

    protected $description = 'Menjalankan TCP Chat Server internal Ordino Coffee (multi-client + bridge 2-arah ke /chat)';

    public function handle(ChatBridgeService $bridge): int
    {
        $bind = (string) ($this->option('host') ?: config('chat.tcp_bind', '0.0.0.0'));
        $port = (int) ($this->option('port') ?: config('chat.tcp_port', 5050));
        $dbSync = ! (bool) $this->option('no-db-sync');

        $server = new TcpChatServer($bridge, $bind, $port, null, $dbSync);
        $server->onLog(fn (string $entry) => $this->line($entry));

        $shouldStop = false;
        if (function_exists('sapi_windows_set_ctrl_handler')) {
            @sapi_windows_set_ctrl_handler(function () use (&$shouldStop) {
                $shouldStop = true;
            }, true);
        }
        if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGINT, function () use (&$shouldStop) { $shouldStop = true; });
            pcntl_signal(SIGTERM, function () use (&$shouldStop) { $shouldStop = true; });
        }

        try {
            $server->start();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("Ordino TCP Chat Server aktif di {$bind}:{$server->port()} (Log: {$server->logFilePath()})");
        $this->comment('Tekan Ctrl+C untuk menghentikan server secara rapi.');

        try {
            while (! $shouldStop && $server->isRunning()) {
                $server->tick(100000);
            }
        } finally {
            $server->stop();
        }

        return self::SUCCESS;
    }
}
