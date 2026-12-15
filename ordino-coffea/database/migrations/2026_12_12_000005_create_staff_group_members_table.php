<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashier_id')->unique()->constrained('cashiers')->cascadeOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_group_members');
    }
};
