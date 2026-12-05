<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planning_indicator_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->unique()->constrained('planning_indicators');
            $table->foreignId('canonical_id')->constrained('planning_indicators');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planning_indicator_mappings');
    }
};
