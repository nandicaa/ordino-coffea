<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class AutoCancel extends Command
{
    protected $signature = 'ordino:auto-cancel';
    protected $description = 'Batalkan pembayaran yang lewat 15 menit dan reservasi yang tidak datang';

    public function handle(OrderService $orders): int
    {
        $r = $orders->autoCancel();
        $this->info("Pesanan dibatalkan: {$r['orders']}, reservasi tidak datang: {$r['reservations']}");
        return self::SUCCESS;
    }
}
