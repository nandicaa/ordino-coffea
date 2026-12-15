<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedSmallInteger('caffeine_mg')->default(0)->after('food_kind');
            $table->unsignedSmallInteger('calories_kcal')->default(0)->after('caffeine_mg');
            $table->unsignedSmallInteger('sugar_g')->default(0)->after('calories_kcal');
            $table->unsignedTinyInteger('bitter_level')->default(2)->after('sugar_g');   // 1..5
            $table->unsignedTinyInteger('sweet_level')->default(2)->after('bitter_level'); // 1..5
            $table->unsignedTinyInteger('creamy_level')->default(2)->after('sweet_level'); // 1..5
        });

        // Isi profil rasa & nutrisi realistis untuk 10 menu awal yang sudah ada di database
        $profiles = [
            'Americano'         => ['caffeine_mg' => 150, 'calories_kcal' => 15,  'sugar_g' => 0,  'bitter_level' => 5, 'sweet_level' => 1, 'creamy_level' => 1],
            'Cappuccino'        => ['caffeine_mg' => 125, 'calories_kcal' => 135, 'sugar_g' => 10, 'bitter_level' => 3, 'sweet_level' => 2, 'creamy_level' => 4],
            'Latte'             => ['caffeine_mg' => 100, 'calories_kcal' => 170, 'sugar_g' => 14, 'bitter_level' => 2, 'sweet_level' => 3, 'creamy_level' => 5],
            'Caramel Macchiato' => ['caffeine_mg' => 95,  'calories_kcal' => 240, 'sugar_g' => 26, 'bitter_level' => 2, 'sweet_level' => 5, 'creamy_level' => 4],
            'Es Kopi Susu'      => ['caffeine_mg' => 130, 'calories_kcal' => 210, 'sugar_g' => 22, 'bitter_level' => 3, 'sweet_level' => 4, 'creamy_level' => 4],
            'Matcha Latte'      => ['caffeine_mg' => 65,  'calories_kcal' => 195, 'sugar_g' => 20, 'bitter_level' => 2, 'sweet_level' => 4, 'creamy_level' => 5],
            'Es Americano'      => ['caffeine_mg' => 150, 'calories_kcal' => 15,  'sugar_g' => 0,  'bitter_level' => 5, 'sweet_level' => 1, 'creamy_level' => 1],
            'Es Cokelat'        => ['caffeine_mg' => 15,  'calories_kcal' => 230, 'sugar_g' => 25, 'bitter_level' => 2, 'sweet_level' => 5, 'creamy_level' => 5],
            'Croissant'         => ['caffeine_mg' => 0,   'calories_kcal' => 280, 'sugar_g' => 8,  'bitter_level' => 1, 'sweet_level' => 2, 'creamy_level' => 3],
            'Chicken Wrap'      => ['caffeine_mg' => 0,   'calories_kcal' => 390, 'sugar_g' => 5,  'bitter_level' => 1, 'sweet_level' => 1, 'creamy_level' => 2],
        ];

        foreach ($profiles as $name => $vals) {
            DB::table('products')->where('name', $name)->update($vals);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['caffeine_mg', 'calories_kcal', 'sugar_g', 'bitter_level', 'sweet_level', 'creamy_level']);
        });
    }
};
