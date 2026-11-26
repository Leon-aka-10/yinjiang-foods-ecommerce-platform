<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $t) {
            $t->char('code', 3)->primary();
            $t->string('name');
            $t->string('symbol', 8);
            $t->unsignedTinyInteger('minor_unit')->default(2);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20); // shipping | billing
            $t->string('recipient_name');
            $t->string('company')->nullable();
            $t->string('phone', 32)->nullable();
            $t->char('country_code', 2);
            $t->string('state')->nullable();
            $t->string('city');
            $t->string('postal_code', 20)->nullable();
            $t->string('address_line1');
            $t->string('address_line2')->nullable();
            $t->boolean('is_default')->default(false);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['user_id', 'type']);
        });

        Schema::create('user_preferences', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->string('locale', 5)->default('en');
            $t->char('currency', 3)->default('USD');
            $t->string('timezone', 64)->default('UTC');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('currencies');
    }
};
