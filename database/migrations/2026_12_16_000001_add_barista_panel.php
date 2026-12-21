<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Panel barista terpisah dari panel kasir.
 * - cashiers.position: 'kasir' atau 'barista' (akun staf tetap satu tabel, perannya beda panel).
 * - orders: jejak waktu barista (diterima, mulai dibuat, selesai dibuat), kapan kasir mengabari pelanggan,
 *   barista yang menangani, dan estimasi lama pembuatan (menit).
 *
 * Alur order_status: baru -> diterima -> diracik -> jadi (selesai dibuat barista) -> siap (kasir mengabari pelanggan) -> selesai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cashiers', function (Blueprint $t) {
            $t->string('position', 20)->default('kasir')->after('shift');
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('barista_id')->nullable()->after('cashier_id')->constrained('cashiers')->nullOnDelete();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('prep_started_at')->nullable();
            $t->timestamp('barista_done_at')->nullable();
            $t->timestamp('customer_notified_at')->nullable();
            $t->unsignedSmallInteger('prep_minutes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('barista_id');
            $t->dropColumn(['accepted_at', 'prep_started_at', 'barista_done_at', 'customer_notified_at', 'prep_minutes']);
        });
        Schema::table('cashiers', function (Blueprint $t) {
            $t->dropColumn('position');
        });
    }
};
