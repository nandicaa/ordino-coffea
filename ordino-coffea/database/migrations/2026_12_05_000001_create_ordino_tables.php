<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category', 20); // Panas, Dingin, Makanan
            $t->unsignedInteger('price');
            $t->string('description')->nullable();
            $t->string('image')->nullable();
            $t->integer('stock')->default(0);
            $t->unsignedInteger('low_stock_threshold')->default(10);
            $t->boolean('is_visible')->default(true);
            $t->boolean('iced')->default(false);
            $t->string('sugar_kind', 20)->default('syrup');
            $t->json('layers')->nullable();      // [["espresso",24],["milk",48]] dari bawah ke atas
            $t->string('food_kind', 20)->nullable(); // croissant, wrap
            $t->softDeletes();                   // menu dihapus = disembunyikan, struk lama tetap utuh
            $t->timestamps();
        });

        Schema::create('product_option_groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('product_options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('group_id')->constrained('product_option_groups')->cascadeOnDelete();
            $t->string('name');
            $t->unsignedInteger('extra_price')->default(0);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('carts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('quantity');
            $t->json('options')->nullable();
            $t->string('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('tables', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('number')->unique();
            $t->string('area', 20); // Dalam, Teras
            $t->unsignedSmallInteger('capacity');
            $t->boolean('is_reservable')->default(true);
            $t->timestamp('occupied_at')->nullable();
            $t->string('occupied_name')->nullable();
            $t->timestamps();
        });

        Schema::create('reservations', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('name');
            $t->foreignId('table_id')->constrained('tables');
            $t->unsignedSmallInteger('party_size');
            $t->dateTime('arrival_at');
            $t->string('status', 20)->default('aktif'); // aktif, datang, batal, tidak_datang
            $t->timestamps();
            $t->index(['table_id', 'status', 'arrival_at']);
        });

        Schema::create('shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cashier_id')->constrained('cashiers');
            $t->dateTime('opened_at');
            $t->dateTime('closed_at')->nullable();
            $t->unsignedBigInteger('opening_cash');
            $t->unsignedBigInteger('counted_cash')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('order_code', 20)->unique();
            $t->string('customer_name');
            $t->string('wa', 30)->nullable();
            $t->string('order_type', 20);   // dine_in, takeaway
            $t->string('dine_how', 20)->nullable(); // new, existing, walkin, seated
            $t->foreignId('table_id')->nullable()->constrained('tables')->nullOnDelete();
            $t->string('table_number', 10)->nullable();
            $t->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $t->dateTime('arrival_at')->nullable();
            $t->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('cashier_id')->nullable()->constrained('cashiers')->nullOnDelete();
            $t->string('payment_method', 20);  // online, cashier
            $t->string('payment_channel', 40)->nullable(); // QRIS, Tunai, QRIS kedai, bca_va, gopay ...
            $t->string('payment_status', 20)->default('menunggu'); // menunggu, lunas, gagal, kedaluwarsa
            $t->dateTime('payment_expires_at');
            $t->string('order_status', 20)->default('baru'); // baru, diracik, siap, selesai, dibatalkan
            $t->unsignedBigInteger('total_price');
            $t->string('note')->nullable();
            $t->string('snap_token')->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->dateTime('status_changed_at')->nullable();
            $t->dateTime('receipt_emailed_at')->nullable();
            $t->timestamps();
            $t->index(['payment_status', 'payment_expires_at']);
            $t->index(['order_status', 'paid_at']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->string('product_name');
            $t->unsignedInteger('quantity');
            $t->unsignedInteger('price');
            $t->json('options')->nullable();
            $t->string('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('stock_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->nullableMorphs('actor'); // App\Models\Admin atau App\Models\Cashier
            $t->integer('change');
            $t->string('reason');
            $t->timestamps();
        });

        Schema::create('payment_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('transaction_id', 100);
            $t->string('transaction_status', 40);
            $t->json('payload');
            $t->timestamps();
            $t->unique(['transaction_id', 'transaction_status']); // notifikasi ganda tidak diproses dua kali
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'payment_notifications', 'stock_logs', 'order_items', 'orders', 'shifts', 'reservations', 'tables', 'carts', 'product_options', 'product_option_groups', 'products'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
