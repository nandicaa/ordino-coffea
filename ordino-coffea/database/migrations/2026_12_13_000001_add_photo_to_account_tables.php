<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['admins', 'cashiers', 'customers'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'photo')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('photo', 255)->nullable()->after('email');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['admins', 'cashiers', 'customers'] as $tableName) {
            if (Schema::hasColumn($tableName, 'photo')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('photo');
                });
            }
        }
    }
};
