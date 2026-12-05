<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('citizen_proposals', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('title', 160);
            $table->string('category', 40);
            $table->string('village', 120);
            $table->string('district', 120);
            $table->text('description');
            $table->binary('evidence_photo')->nullable();
            $table->string('evidence_mime', 40)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();
        });
        Schema::create('citizen_proposal_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_proposal_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('body');
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citizen_proposal_comments');
        Schema::dropIfExists('citizen_proposals');
    }
};
