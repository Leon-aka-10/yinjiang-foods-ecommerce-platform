<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('reference', 32)->unique();
            $t->string('idempotency_key', 64)->nullable()->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('quotation_id')->nullable()->index(); // FK added in Phase 4
            $t->string('order_type', 20)->index(); // retail | wholesale
            $t->string('status', 30)->index();
            $t->string('payment_status', 20)->index();

            $t->char('currency', 3);
            $t->unsignedTinyInteger('currency_precision');
            $t->unsignedBigInteger('subtotal_minor');
            $t->unsignedBigInteger('shipping_minor')->default(0);
            $t->unsignedBigInteger('tax_minor')->default(0);
            $t->unsignedBigInteger('total_minor');
            $t->foreign('currency')->references('code')->on('currencies');

            $t->string('customer_email');
            $t->string('customer_phone', 32)->nullable();
            $t->json('shipping_address');
            $t->json('billing_address');
            $t->string('shipping_zone_name')->nullable();
            $t->text('notes')->nullable();

            $t->timestamp('placed_at');
            $t->timestamp('reservation_expires_at')->nullable()->index();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->string('sku_snapshot', 64);
            $t->string('name_snapshot');
            $t->string('name_snapshot_zh')->nullable();
            $t->string('packaging_snapshot', 100);
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('unit_price_minor');
            $t->unsignedBigInteger('line_total_minor');
            $t->timestamps();
        });

        Schema::create('order_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('from_status', 30)->nullable();
            $t->string('to_status', 30);
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
