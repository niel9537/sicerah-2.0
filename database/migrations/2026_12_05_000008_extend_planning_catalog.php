<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subkegiatan', function (Blueprint $table) {
            $table->text('nama')->nullable()->change();
            $table->index(['kegiatan_id', 'kode'], 'planning_subkegiatan_parent_code_idx');
        });
        Schema::table('kegiatan', function (Blueprint $table) {
            $table->index(['program_id', 'kode'], 'planning_kegiatan_parent_code_idx');
        });
        Schema::table('program', function (Blueprint $table) {
            $table->index(['opd_id', 'kode'], 'planning_program_owner_code_idx');
        });
        Schema::create('planning_public_content', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('title', 120);
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planning_public_content');
        Schema::table('subkegiatan', fn (Blueprint $table) => $table->dropIndex('planning_subkegiatan_parent_code_idx'));
        Schema::table('kegiatan', fn (Blueprint $table) => $table->dropIndex('planning_kegiatan_parent_code_idx'));
        Schema::table('program', fn (Blueprint $table) => $table->dropIndex('planning_program_owner_code_idx'));
    }
};
