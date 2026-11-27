<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('rfq_id')->constrained('rfqs')->restrictOnDelete();

            $t->string('number', 32);            // shared by all versions, e.g. QUO-261202-K7M2QX
            $t->unsignedSmallInteger('version'); // 1, 2, 3 ...
            $t->foreignId('supersedes_id')->nullable()->constrained('quotations')->nullOnDelete();
            $t->string('status', 30)->index();

            $t->char('currency', 3);
            $t->unsignedTinyInteger('currency_precision');
            $t->unsignedBigInteger('subtotal_minor')->default(0);
            $t->unsignedBigInteger('discount_minor')->default(0);
            $t->unsignedBigInteger('shipping_minor')->default(0);
            $t->unsignedBigInteger('tax_minor')->default(0);
            $t->unsignedBigInteger('total_minor')->default(0);
            $t->foreign('currency')->references('code')->on('currencies');

            $t->string('incoterm', 10)->nullable();
            $t->text('payment_terms')->nullable();
            $t->unsignedTinyInteger('deposit_percent')->nullable(); // 0-100
            $t->date('valid_until')->nullable();

            $t->text('customer_notes')->nullable();
            $t->text('internal_notes')->nullable();
            $t->text('revision_notes')->nullable();
            $t->text('response_note')->nullable();

            $t->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('responded_at')->nullable();
            $t->timestamp('expired_at')->nullable();
            $t->string('pdf_path')->nullable();
            $t->timestamps();

            $t->unique(['number', 'version']);
        });

        Schema::create('quotation_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('rfq_item_id')->nullable()->constrained('rfq_items')->nullOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->string('sku_snapshot', 64);
            $t->string('name_snapshot');
            $t->string('name_snapshot_zh')->nullable();
            $t->string('packaging_snapshot', 100);
            $t->string('description', 500)->nullable();
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('unit_price_minor');
            $t->unsignedBigInteger('line_total_minor');
            $t->timestamps();
        });

        Schema::create('quotation_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('event_type', 40);
            $t->text('note')->nullable();
            $t->json('metadata')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_events');
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
    }
};
