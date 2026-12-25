<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'profile_photo_data')) {
            Schema::table('users', function (Blueprint $table) {
                $table->longText('profile_photo_data')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'assigned_district_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('assigned_district_id')
                    ->nullable()
                    ->constrained('districts')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('users', 'assigned_sub_district_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('assigned_sub_district_id')
                    ->nullable()
                    ->constrained('sub_districts')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Si ula kac ah looma tirtirayo xogta shaqaalaha.
    }
};
