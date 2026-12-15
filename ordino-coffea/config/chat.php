<?php

return [
    'tcp_bind' => env('CHAT_TCP_BIND', '0.0.0.0'),
    'tcp_host' => env('CHAT_TCP_HOST', '127.0.0.1'),
    'tcp_port' => (int) env('CHAT_TCP_PORT', 5050),
    'connect_timeout' => (float) env('CHAT_TCP_TIMEOUT', 0.4),
    'bridge_nick' => env('CHAT_BRIDGE_NICK', 'Ordino-Web'),
    'log_file' => env('CHAT_TCP_LOG', storage_path('logs/chat_tcp.log')),
    'rooms' => [
        'umum' => [
            'label' => 'Umum',
            'private' => false,
            'desc' => 'Ruang publik bersama pelanggan, tamu, barista, admin, dan client TCP.',
            'prompts' => [
                'Rekomendasi kopi favorit hari ini apa ya?',
                'Jam buka kedai hari ini sampai jam berapa?',
            ],
        ],
        'barista' => [
            'label' => 'Kasir / Barista',
            'private' => true,
            'desc' => 'Obrolan privat langsung dengan Kasir / Barista seputar pesanan, racikan, atau reservasi.',
            'prompts' => [
                'Halo Barista, boleh bantu cek status pesanan saya?',
                'Kak, untuk racikan saya minta gula sedikit dan es normal ya.',
                'Halo, saya mau konfirmasi reservasi meja hari ini.',
            ],
        ],
        'grup-staf' => [
            'label' => 'Grup Staf',
            'private' => true,
            'staff_only' => true,
            'desc' => 'Grup internal khusus Admin dan para Kasir / Barista yang diundang.',
            'prompts' => [
                'Update shift hari ini: mesin espresso & stok bahan aman.',
                'Ada menu yang stoknya hampir habis, mohon dicek.',
            ],
        ],
    ],
    'topics' => [
        'umum' => 'Umum',
        'racikan' => 'Racikan',
        'pesanan' => 'Pesanan',
        'reservasi' => 'Reservasi',
    ],
    'reactions' => ['☕', '👍', '🔥', '❤️'],
];
