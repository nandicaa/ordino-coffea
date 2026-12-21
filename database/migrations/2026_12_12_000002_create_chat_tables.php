<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->string('sender_key', 80)->index(); // e.g. admin:1, cashier:2, customer:5, guest:abc, tcp:Budi
            $t->string('nickname', 60);
            $t->string('role_label', 30)->default('Tamu'); // Admin, Barista, Pelanggan, Tamu, Desktop TCP, Sistem
            $t->string('topic', 20)->default('umum')->index(); // umum, racikan, pesanan, reservasi
            $t->text('body');
            $t->foreignId('reply_to_id')->nullable()->constrained('chat_messages')->nullOnDelete();
            $t->json('reactions')->nullable(); // {"☕":["sender_key1"],"👍":["sender_key2"]}
            $t->string('source', 20)->default('web'); // web, tcp_desktop, system
            $t->string('delivery_status', 20)->default('sent'); // sent, delivered
            $t->boolean('tcp_synced')->default(false)->index();
            $t->timestamps();
        });

        Schema::create('chat_presences', function (Blueprint $t) {
            $t->string('session_key', 80)->primary();
            $t->string('nickname', 60);
            $t->string('role_label', 30)->default('Tamu');
            $t->string('source', 20)->default('web'); // web, tcp_desktop
            $t->boolean('is_typing')->default(false);
            $t->timestamp('last_seen_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_presences');
        Schema::dropIfExists('chat_messages');
    }
};
