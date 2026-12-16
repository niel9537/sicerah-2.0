<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rad_opds', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 255)->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('rad_only')->default(false)->index();
            $table->foreignId('rad_opd_id')->nullable()->constrained('rad_opds')->restrictOnDelete();
        });

        Schema::create('rad_pgbpsdl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rad_opd_id')->constrained('rad_opds')->restrictOnDelete();
            $table->unsignedInteger('no_opd');
            $table->string('id_master', 30)->unique();
            foreach (\App\Models\RadIndicator::TEXT_FIELDS as $column => $label) {
                $table->longText($column)->nullable();
            }
            foreach (\App\Models\RadIndicator::VALUE_FIELDS as $column => $label) {
                $table->decimal($column, 18, 2)->nullable();
            }
            $table->unsignedInteger('revision')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rad_pgbpsdl');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rad_opd_id');
            $table->dropColumn('rad_only');
        });
        Schema::dropIfExists('rad_opds');
    }
};
