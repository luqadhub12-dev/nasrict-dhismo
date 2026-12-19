<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('building_houses', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable()->after('house_id');
            $table->unsignedInteger('sync_version')->default(1)->after('client_uuid');
            $table->unique('client_uuid', 'uq_building_houses_client_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('building_houses', function (Blueprint $table) {
            $table->dropUnique('uq_building_houses_client_uuid');
            $table->dropColumn(['client_uuid', 'sync_version']);
        });
    }
};
