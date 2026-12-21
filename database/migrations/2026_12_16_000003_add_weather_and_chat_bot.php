<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rekomendasi menu sesuai cuaca (tag per menu) dan bot di live chat (pesan yang hanya terlihat oleh penanya). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->json('weather_tags')->nullable()->after('creamy_level'); // ["hujan","dingin"] cocok untuk cuaca apa
        });
        Schema::table('chat_messages', function (Blueprint $t) {
            $t->string('visible_to', 80)->nullable()->index()->after('thread_key'); // null = semua orang; diisi = hanya pemilik sender_key ini
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', fn (Blueprint $t) => $t->dropColumn('visible_to'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('weather_tags'));
    }
};
