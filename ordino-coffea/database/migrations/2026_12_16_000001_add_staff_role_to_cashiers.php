<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cashiers', function (Blueprint $table) {
            $table->string('staff_role', 20)->default('cashier');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dateTime('estimated_ready_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cashiers', function (Blueprint $table) {
            $table->dropColumn('staff_role');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('estimated_ready_at');
        });
    }
};