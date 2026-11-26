<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->char('country_code', 2);
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });

        Schema::create('inventory', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('quantity_on_hand')->default(0);
            $t->unsignedInteger('quantity_reserved')->default(0);
            $t->unsignedInteger('low_stock_threshold')->default(0);
            $t->timestamps();
            $t->unique(['variant_id', 'warehouse_id']);
        });

        // Database-level guard: reserved stock can never exceed stock on hand.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE inventory ADD CONSTRAINT chk_inventory_reserved CHECK (quantity_reserved <= quantity_on_hand)');
        }

        Schema::create('inventory_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $t->string('movement_type', 20)->index();
            $t->integer('quantity'); // signed
            $t->nullableMorphs('reference');
            $t->string('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory');
        Schema::dropIfExists('warehouses');
    }
};
