<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planning_urusan_groups', function (Blueprint $table) {
            $table->unsignedTinyInteger('code')->primary();
        });
        Schema::table('urusan', function (Blueprint $table) {
            $table->unsignedTinyInteger('planning_group_code')->nullable();
            $table->foreign('planning_group_code')->references('code')->on('planning_urusan_groups');
        });
        foreach (DB::table('urusan')->get(['id', 'kode']) as $field) {
            if (preg_match('/^(\d)\.\d{2}$/', $field->kode ?? '', $code)) {
                DB::table('planning_urusan_groups')->insertOrIgnore(['code' => (int) $code[1]]);
                DB::table('urusan')->where('id', $field->id)->update(['planning_group_code' => (int) $code[1]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('urusan', function (Blueprint $table) {
            $table->dropForeign(['planning_group_code']);
            $table->dropColumn('planning_group_code');
        });
        Schema::dropIfExists('planning_urusan_groups');
    }
};
