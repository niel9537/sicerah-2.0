<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planning_method_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->constrained('planning_indicators');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('previous');
            $table->json('current');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planning_method_updates');
    }
};
