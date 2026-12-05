<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilot_data_sources', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->string('category', 50)->index();
            $table->text('title');
            $table->text('reference')->nullable();
            $table->string('version', 150);
            $table->char('sha256', 64)->nullable();
            $table->json('attributes');
        });

        Schema::create('pilot_data_records', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->foreignIdFor(\App\Models\User::class, 'reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_id', 32);
            $table->foreign('source_id')->references('id')->on('pilot_data_sources');
            $table->string('section', 40);
            $table->string('record_type', 60);
            $table->text('name');
            $table->unsignedSmallInteger('year')->nullable()->index();
            $table->string('region', 255)->nullable();
            $table->string('opd', 300)->nullable();
            $table->unsignedInteger('page')->nullable();
            $table->string('sheet', 100)->nullable();
            $table->unsignedInteger('source_row')->nullable();
            $table->string('verification_status', 32)->default('Belum diverifikasi');
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('is_public')->default(false);
            $table->json('metadata');
            $table->index(['section', 'year']);
            $table->index(['is_public', 'section', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilot_data_records');
        Schema::dropIfExists('pilot_data_sources');
    }
};
