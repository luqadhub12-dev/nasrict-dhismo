<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nasrict_registrations')) {
            return;
        }

        Schema::create('nasrict_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('client_ref', 80)->unique();
            $table->string('house_id', 80)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('record_type', 20)->nullable();
            $table->string('region', 120)->nullable();
            $table->string('district', 120)->nullable();
            $table->string('ward', 120)->nullable();
            $table->string('branch', 120)->nullable();
            $table->string('status', 20)->default('submitted')->index();
            // Complete form snapshot preserves fields and compressed photo data URLs from the current UI.
            $table->json('payload');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'updated_at']);
            $table->index(['district', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nasrict_registrations');
    }
};
