<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('renja_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('opd_id');
            $table->foreign('opd_id')->references('id')->on('opd');
            $table->unsignedSmallInteger('year');
            $table->string('title', 255);
            $table->string('status', 20)->default('draft');
            $table->json('content');
            $table->json('provenance');
            $table->unsignedInteger('revision')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['opd_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renja_documents');
    }
};
