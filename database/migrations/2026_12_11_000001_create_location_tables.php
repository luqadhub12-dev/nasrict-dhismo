<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keep this migration safe for databases where some location tables already exist.
        if (! Schema::hasTable('regions')) {
            Schema::create('regions', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('districts')) {
            Schema::create('districts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
                $table->string('name', 120);
                $table->string('code', 10)->unique();
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('districts', 'region_id')) {
            Schema::table('districts', function (Blueprint $table) {
                $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('sub_districts')) {
            Schema::create('sub_districts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('district_id')->constrained('districts')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('code', 10);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('laans')) {
            Schema::create('laans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sub_district_id')->constrained('sub_districts')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('code', 10);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->timestamps();
            });
        }

        // Populate the region picker without deleting or rewriting existing locations.
        $regionNames = [
            'Awdal', 'Bakool', 'Banaadir', 'Bari', 'Bay', 'Galgaduud', 'Gedo',
            'Hiiraan', 'Jubbada Dhexe', 'Jubbada Hoose', 'Mudug', 'Nugaal',
            'Sanaag', 'Shabeellaha Dhexe', 'Shabeellaha Hoose', 'Sool',
            'Togdheer', 'Woqooyi Galbeed',
        ];

        foreach ($regionNames as $name) {
            DB::table('regions')->insertOrIgnore([
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Older location tables did not store a region. Existing rows are retained and
        // assigned to Banaadir as the legacy default; the admin can correct the region later.
        if (Schema::hasColumn('districts', 'region_id')) {
            $banaadirId = DB::table('regions')->where('name', 'Banaadir')->value('id');
            if ($banaadirId) {
                DB::table('districts')->whereNull('region_id')->update(['region_id' => $banaadirId]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive. Location tables may already contain official data
        // and are referenced by registered buildings. Use an explicit, reviewed data migration
        // if a schema rollback is ever required.
    }
};
