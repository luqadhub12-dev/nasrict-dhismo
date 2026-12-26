<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Development-only GIS foundation.
     * Do not deploy/run this migration on production until PostGIS,
     * imagery licensing, and the production rollout are separately approved.
     */
    private function guardDevelopmentDatabase(): void
    {
        if (app()->environment() !== 'gis-dev') {
            throw new RuntimeException('NASRICT GIS migration is restricted to APP_ENV=gis-dev.');
        }

        if (config('database.default') !== 'pgsql') {
            throw new RuntimeException('NASRICT GIS migration requires PostgreSQL.');
        }

        $host = (string) config('database.connections.pgsql.host');
        if (! str_starts_with($host, 'ep-frosty-block-amx3z6kv.')) {
            throw new RuntimeException('NASRICT GIS migration stopped: database host is not the verified GIS development endpoint.');
        }

        // Laravel does not execute SELECT queries during migrate --pretend.
        // The live development connection and PostGIS were verified separately.
        if (DB::connection()->pretending()) {
            return;
        }

        $postgis = DB::selectOne("SELECT extversion FROM pg_extension WHERE extname = 'postgis'");
        if (! $postgis?->extversion) {
            throw new RuntimeException('PostGIS is not installed on this development database.');
        }
    }

    public function up(): void
    {
        $this->guardDevelopmentDatabase();

        if (! Schema::hasTable('gis_land_parcels')) {
            Schema::create('gis_land_parcels', function (Blueprint $table): void {
                $table->id();
                $table->uuid('parcel_ref')->unique();
                $table->string('source', 40)->default('field_survey');
                $table->string('status', 24)->default('draft')->index();
                $table->decimal('area_m2', 14, 2)->nullable();
                $table->decimal('center_lat', 10, 7)->nullable();
                $table->decimal('center_lng', 10, 7)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->json('survey_metadata')->nullable();
                $table->timestamps();
            });

            DB::statement('ALTER TABLE gis_land_parcels ADD COLUMN boundary geometry(MultiPolygon, 4326) NULL');
            DB::statement('CREATE INDEX gis_land_parcels_boundary_gix ON gis_land_parcels USING GIST (boundary)');
        }

        if (! Schema::hasColumn('building_houses', 'land_parcel_id')) {
            Schema::table('building_houses', function (Blueprint $table): void {
                $table->foreignId('land_parcel_id')->nullable()->constrained('gis_land_parcels')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('gis_building_footprints')) {
            Schema::create('gis_building_footprints', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('building_house_id')->nullable()->constrained('building_houses')->nullOnDelete();
                $table->foreignId('land_parcel_id')->nullable()->constrained('gis_land_parcels')->nullOnDelete();
                $table->string('source', 60)->default('google_open_buildings_v3');
                $table->string('source_id', 180)->nullable();
                $table->string('dataset_version', 40)->nullable();
                $table->date('imagery_date')->nullable();
                $table->decimal('confidence', 5, 4)->nullable();
                $table->decimal('area_m2', 14, 2)->nullable();
                $table->decimal('center_lat', 10, 7)->nullable();
                $table->decimal('center_lng', 10, 7)->nullable();
                $table->string('status', 24)->default('candidate')->index();
                $table->decimal('match_distance_m', 10, 2)->nullable();
                $table->decimal('match_score', 5, 4)->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('source_license', 80)->nullable();
                $table->text('source_attribution')->nullable();
                $table->json('detection_metadata')->nullable();
                $table->timestamps();
                $table->unique(['source', 'source_id'], 'gis_footprints_source_source_id_uq');
                $table->index(['status', 'confidence']);
                $table->index(['center_lat', 'center_lng']);
            });

            DB::statement('ALTER TABLE gis_building_footprints ADD COLUMN footprint geometry(MultiPolygon, 4326) NULL');
            DB::statement('CREATE INDEX gis_building_footprints_footprint_gix ON gis_building_footprints USING GIST (footprint)');
        }
    }

    public function down(): void
    {
        $this->guardDevelopmentDatabase();

        // This migration is development-only. Drop only its own GIS structures.
        Schema::dropIfExists('gis_building_footprints');

        if (Schema::hasColumn('building_houses', 'land_parcel_id')) {
            Schema::table('building_houses', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('land_parcel_id');
            });
        }

        Schema::dropIfExists('gis_land_parcels');
    }
};
