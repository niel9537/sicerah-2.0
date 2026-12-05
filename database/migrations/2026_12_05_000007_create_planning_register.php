<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planning_documents', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->char('checksum', 64)->unique();
            $table->string('family', 10);
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('quarter');
            $table->string('version', 100);
            $table->string('owner')->nullable();
            $table->string('status', 20)->default('review');
            $table->json('reconciliation')->nullable();
            $table->timestamps();
            $table->index(['family', 'year', 'quarter', 'id'], 'planning_document_period_idx');
        });

        Schema::create('planning_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('planning_documents');
            $table->string('name', 31);
            $table->json('merges');
            $table->unsignedInteger('rows');
            $table->unsignedSmallInteger('columns');
            $table->unique(['document_id', 'name']);
        });

        Schema::create('planning_source_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sheet_id')->constrained('planning_sheets');
            $table->unsignedInteger('row_number');
            $table->string('classification', 24);
            $table->json('cells');
            $table->unique(['sheet_id', 'row_number']);
        });

        Schema::create('planning_opd_aliases', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('opd_id');
            $table->foreign('opd_id')->references('id')->on('opd');
            $table->char('name_key', 64)->unique();
            $table->string('source_name');
            $table->string('source_code', 32)->nullable()->unique();
            $table->foreignId('source_row_id')->constrained('planning_source_rows');
        });

        Schema::create('planning_scopes', function (Blueprint $table) {
            $table->id();
            $table->string('identity', 40)->unique();
            foreach (['urusan', 'program', 'kegiatan', 'subkegiatan'] as $master) {
                $table->unsignedInteger($master.'_id')->nullable()->unique();
                $table->foreign($master.'_id')->references('id')->on($master);
            }
        });

        Schema::create('planning_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scope_id')->constrained('planning_scopes');
            $table->text('name');
            $table->char('name_key', 64);
            $table->unique(['scope_id', 'name_key']);
        });

        Schema::create('planning_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scope_id')->constrained('planning_scopes');
            $table->text('name');
            $table->string('unit', 120)->nullable();
            $table->char('identity', 64);
            $table->string('direction', 12)->default('review');
            $table->string('aggregation', 12)->default('review');
            $table->unique(['scope_id', 'identity']);
        });

        Schema::create('planning_indicator_outcomes', function (Blueprint $table) {
            $table->foreignId('indicator_id')->constrained('planning_indicators');
            $table->foreignId('outcome_id')->constrained('planning_outcomes');
            $table->foreignId('source_row_id')->constrained('planning_source_rows');
            $table->primary(['indicator_id', 'outcome_id', 'source_row_id'], 'planning_indicator_outcome_pk');
        });

        foreach (['planning_performance' => ['indicator_id', 'planning_indicators'], 'planning_finance' => ['scope_id', 'planning_scopes']] as $name => [$key, $master]) {
            Schema::create($name, function (Blueprint $table) use ($name, $key, $master) {
                $table->id();
                $table->foreignId($key)->constrained($master);
                $table->foreignId('document_id')->constrained('planning_documents');
                $table->foreignId('source_row_id')->constrained('planning_source_rows');
                $table->string('source_column', 3);
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('quarter');
                $table->string('measure', 24);
                $table->decimal('value', 25, 8)->nullable();
                $table->string('value_status', 20);
                $table->unique(['document_id', $key, 'year', 'quarter', 'measure'], $name.'_document_value_uq');
                $table->index([$key, 'year', 'quarter', 'measure'], $name.'_lookup_idx');
            });
        }

        Schema::create('planning_validation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('planning_documents');
            $table->foreignId('source_row_id')->nullable()->constrained('planning_source_rows');
            $table->string('code', 48);
            $table->text('message');
            $table->index(['document_id', 'code']);
        });
    }

    public function down(): void
    {
        foreach (['validation', 'finance', 'performance', 'indicator_outcomes', 'indicators', 'outcomes', 'scopes', 'opd_aliases', 'source_rows', 'sheets', 'documents'] as $table) {
            Schema::dropIfExists('planning_'.$table);
        }
    }
};
