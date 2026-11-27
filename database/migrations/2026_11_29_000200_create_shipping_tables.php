<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedSmallInteger('delivery_days_min')->nullable();
            $t->unsignedSmallInteger('delivery_days_max')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('shipping_zone_countries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipping_zone_id')->constrained()->cascadeOnDelete();
            $t->char('country_code', 2)->unique(); // a country belongs to exactly one zone
        });

        Schema::create('shipping_rates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipping_zone_id')->constrained()->cascadeOnDelete();
            $t->char('currency', 3);
            $t->unsignedBigInteger('amount_minor'); // flat rate per order
            $t->timestamps();
            $t->foreign('currency')->references('code')->on('currencies');
            $t->unique(['shipping_zone_id', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
        Schema::dropIfExists('shipping_zone_countries');
        Schema::dropIfExists('shipping_zones');
    }
};
