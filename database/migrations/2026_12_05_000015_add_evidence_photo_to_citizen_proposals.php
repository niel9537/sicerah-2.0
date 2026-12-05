<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('citizen_proposals', 'evidence_photo')) {
            if (DB::connection()->getDriverName() === 'mysql') {
                DB::statement('ALTER TABLE citizen_proposals ADD evidence_photo MEDIUMBLOB NULL AFTER description');
            } else {
                Schema::table('citizen_proposals', fn (Blueprint $table) => $table->binary('evidence_photo')->nullable()->after('description'));
            }
        } elseif (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE citizen_proposals MODIFY evidence_photo MEDIUMBLOB NULL');
        }
        if (!Schema::hasColumn('citizen_proposals', 'evidence_mime')) {
            Schema::table('citizen_proposals', fn (Blueprint $table) => $table->string('evidence_mime', 40)->nullable()->after('evidence_photo'));
        }
    }

    public function down(): void
    {
        Schema::table('citizen_proposals', function (Blueprint $table) {
            $table->dropColumn(['evidence_photo', 'evidence_mime']);
        });
    }
};
