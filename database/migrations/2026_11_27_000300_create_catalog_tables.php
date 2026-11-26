<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('slug')->unique();
            $t->string('status', 20)->default('draft')->index();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('category_translations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->string('locale', 5);
            $t->string('name');
            $t->text('description')->nullable();
            $t->unique(['category_id', 'locale']);
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('sku', 64)->unique();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('status', 20)->default('draft')->index();
            $t->string('purchase_mode', 20)->default('enquiry_only')->index();
            $t->unsignedInteger('net_weight_grams')->nullable();
            $t->string('packaging_type', 64)->nullable();
            $t->unsignedInteger('shelf_life_days')->nullable();
            $t->char('country_of_origin', 2)->default('CN');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('product_translations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('locale', 5);
            $t->string('name');
            $t->string('slug');
            $t->text('description')->nullable();
            $t->text('ingredients')->nullable();
            $t->text('storage_conditions')->nullable();
            $t->unique(['product_id', 'locale']);
            $t->unique(['locale', 'slug']);
        });

        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('alt_text')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('sku', 64)->unique();
            $t->string('packaging_size', 64);
            $t->string('unit', 20);
            $t->unsignedInteger('moq')->default(1); // MOQ lives on the variant
            $t->unsignedInteger('units_per_case')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('product_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $t->char('currency', 3);
            $t->string('price_type', 20); // retail | wholesale
            $t->unsignedBigInteger('amount_minor');
            $t->timestamps();
            $t->foreign('currency')->references('code')->on('currencies');
            $t->unique(['variant_id', 'currency', 'price_type']);
        });
    }

    public function down(): void
    {
        foreach (['product_prices', 'product_variants', 'product_images', 'product_translations', 'products', 'category_translations', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
