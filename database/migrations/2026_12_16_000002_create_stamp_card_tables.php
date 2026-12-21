<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stamp card digital.
 * - stamps: 1 baris = 1 stempel. order_id UNIK sehingga satu pesanan tidak mungkin dapat stempel dua kali (aman dari klik ganda).
 *   voucher_id terisi saat stempel sudah ditukar menjadi voucher hadiah.
 * - vouchers: voucher hadiah sekali pakai milik pelanggan.
 * - orders.discount & orders.voucher_id: potongan voucher. total_price = jumlah yang dibayar (setelah potongan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $t->string('code', 20)->unique();
            $t->string('type', 20);                 // free_drink atau discount
            $t->unsignedInteger('value')->default(0); // nominal potongan untuk tipe discount
            $t->string('status', 20)->default('aktif'); // aktif, dipakai
            $t->dateTime('expires_at');
            $t->foreignId('used_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $t->dateTime('used_at')->nullable();
            $t->timestamps();
            $t->index(['customer_id', 'status']);
        });

        Schema::create('stamps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $t->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $t->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $t->timestamps();
            $t->index(['customer_id', 'voucher_id']);
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->unsignedInteger('discount')->default(0)->after('total_price');
            $t->foreignId('voucher_id')->nullable()->after('discount')->constrained('vouchers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('voucher_id');
            $t->dropColumn('discount');
        });
        Schema::dropIfExists('stamps');
        Schema::dropIfExists('vouchers');
    }
};
