<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Jadwalka hore (districts, sub_districts, laans) waa la haynayaa; kaliya ku dar xaddidaad
        // Avoid duplicate unique indexes when a previous deployment created them before failing.
        $laanIndexExists = collect(Schema::getIndexes('laans'))->contains(
            fn (array $index) => ($index['unique'] ?? false)
                && array_values($index['columns'] ?? []) === ['sub_district_id', 'code']
        );
        if (! $laanIndexExists) {
            Schema::table('laans', fn (Blueprint $t) => $t->unique(['sub_district_id', 'code'], 'uq_laan_code'));
        }
        $wardIndexExists = collect(Schema::getIndexes('sub_districts'))->contains(
            fn (array $index) => ($index['unique'] ?? false)
                && array_values($index['columns'] ?? []) === ['district_id', 'code']
        );
        if (! $wardIndexExists) {
            Schema::table('sub_districts', fn (Blueprint $t) => $t->unique(['district_id', 'code'], 'uq_waax_code'));
        }

        Schema::create('building_houses', function (Blueprint $t) {
            $t->id();
            $t->string('house_id', 30)->unique();               // WBOKXG-03-13
            $t->foreignId('laan_id')->constrained('laans');
            $t->unsignedTinyInteger('daris');                    // 03
            $t->unsignedSmallInteger('house_no');                // 13
            $t->unique(['laan_id', 'daris', 'house_no']);        // aan ku celcelin
            $t->foreignId('category_id')->nullable()->constrained('categories');
            $t->text('details')->nullable();
            $t->string('condition', 30)->nullable();             // xaalad
            $t->decimal('width', 8, 2)->nullable();              // balac
            $t->decimal('height', 8, 2)->nullable();
            $t->unsignedTinyInteger('floors')->nullable();
            $t->decimal('lat', 9, 6)->nullable();
            $t->decimal('lng', 9, 6)->nullable();
            $t->string('plus_code', 16)->nullable();
            $t->string('maps_url')->nullable();
            $t->enum('status', ['draft', 'submitted', 'verified', 'rejected'])->default('draft')->index();
            $t->timestamp('gps_verified_at')->nullable();
            $t->foreignId('registered_by')->constrained('users');
            $t->foreignId('verified_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['lat', 'lng']);
        });

        Schema::create('house_occupants', function (Blueprint $t) {   // qofka masuulka
            $t->id();
            $t->foreignId('building_house_id')->constrained()->cascadeOnDelete();
            $t->enum('role', ['milkiile', 'kireyste', 'wakiil', 'waqaf_dowlad', 'kale']);
            $t->string('full_name');
            $t->string('phone', 20)->nullable();
            $t->string('org_name')->nullable();                   // waqaf/dowlad
            $t->string('owner_name')->nullable();                 // kireyste/wakiil: milkiilaha
            $t->string('owner_phone', 20)->nullable();
            $t->string('proof_note')->nullable();                 // caddeyn wakiilnimo / lahaansho
            $t->string('other_reason')->nullable();               // role=kale
            // Xog dheeraad ah: KALIYA haddii shuruud maamul oo cad jirto
            $t->string('mother_name')->nullable();
            $t->string('gender', 10)->nullable();
            $t->string('birth_place')->nullable();
            $t->date('birth_date')->nullable();
            $t->timestamps();
        });

        Schema::create('house_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('building_house_id')->constrained()->cascadeOnDelete();
            $t->enum('kind', ['person', 'building', 'door']);
            $t->string('path');
            $t->timestamp('taken_at')->nullable();
            $t->decimal('lat', 9, 6)->nullable();
            $t->decimal('lng', 9, 6)->nullable();
            $t->foreignId('uploaded_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {     // diiwaan-raac
            $t->id();
            $t->foreignId('user_id')->nullable();
            $t->string('action', 30);                              // view/create/update/verify/delete
            $t->string('subject_type'); $t->unsignedBigInteger('subject_id');
            $t->json('changes')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['subject_type', 'subject_id']);
        });

        Schema::create('registration_fees', function (Blueprint $t) { // gooni, ma beddelo ID
            $t->id();
            $t->foreignId('building_house_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 10, 2);
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('recorded_by')->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['registration_fees', 'audit_logs', 'house_photos', 'house_occupants', 'building_houses'] as $t) Schema::dropIfExists($t);
    }
};
