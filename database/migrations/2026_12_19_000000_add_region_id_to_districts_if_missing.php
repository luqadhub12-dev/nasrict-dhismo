<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('districts') || Schema::hasColumn('districts', 'region_id')) {
            return;
        }

        Schema::table('districts', function (Blueprint $table) {
            $table->foreignId('region_id')->nullable()->constrained('regions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Deliberately non-destructive. region_id may have been created manually in Neon
        // while repairing the deployed database before this migration was added.
    }
};
