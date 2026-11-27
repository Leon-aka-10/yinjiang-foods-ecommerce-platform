<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rfqs', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('reference', 32)->unique();
            $t->string('idempotency_key', 64)->nullable()->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 30)->default('submitted')->index();

            $t->string('company_name');
            $t->string('contact_name');
            $t->string('contact_email');
            $t->string('contact_phone', 32);

            $t->char('destination_country', 2);
            $t->string('destination_port', 120)->nullable();
            $t->string('incoterm', 10)->nullable();
            $t->char('preferred_currency', 3);
            $t->foreign('preferred_currency')->references('code')->on('currencies');

            $t->json('ship_to');
            $t->text('requirements')->nullable();

            $t->timestamp('submitted_at');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('rfq_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->string('sku_snapshot', 64);
            $t->string('name_snapshot');
            $t->string('name_snapshot_zh')->nullable();
            $t->string('packaging_snapshot', 100);
            $t->unsignedInteger('quantity');
            $t->string('requirements', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('rfq_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('event_type', 40);
            $t->text('note')->nullable();
            $t->json('metadata')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_events');
        Schema::dropIfExists('rfq_items');
        Schema::dropIfExists('rfqs');
    }
};
