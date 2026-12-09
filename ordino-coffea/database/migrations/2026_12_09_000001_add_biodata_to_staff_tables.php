<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cashiers', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('shift');
            $table->string('gender', 20)->nullable()->after('phone'); // Laki-laki, Perempuan
            $table->date('birth_date')->nullable()->after('gender');
            $table->string('address', 255)->nullable()->after('birth_date');
            $table->date('joined_at')->nullable()->after('address');
        });

        Schema::table('admins', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('address', 255)->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('cashiers', function (Blueprint $table) {
            $table->dropColumn(['phone', 'gender', 'birth_date', 'address', 'joined_at']);
        });
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn(['phone', 'address']);
        });
    }
};
