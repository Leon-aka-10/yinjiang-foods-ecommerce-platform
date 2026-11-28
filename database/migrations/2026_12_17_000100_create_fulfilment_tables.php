<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->string('status', 20)->index(); // preparing | shipped | in_transit | delivered | exception | cancelled
            $t->string('carrier', 120)->nullable();
            $t->string('tracking_number', 120)->nullable();
            $t->string('tracking_url', 500)->nullable();
            $t->text('notes')->nullable();
            $t->timestamp('shipped_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('shipment_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_item_id')->constrained('order_items')->restrictOnDelete();
            $t->unsignedInteger('quantity');
        });

        Schema::create('shipment_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20);
            $t->string('description', 500)->nullable();
            $t->timestamp('occurred_at');
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('shipment_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 30); // packing_list | bill_of_lading | certificate | other
            $t->string('path');
            $t->string('original_name');
            $t->string('mime', 100);
            $t->unsignedInteger('size_kb');
            $t->boolean('visible_to_customer')->default(false);
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('email_logs', function (Blueprint $t) {
            $t->id();
            $t->string('recipient');
            $t->string('subject');
            $t->string('notification')->nullable();
            $t->string('status', 20)->default('sent');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['email_logs', 'shipment_documents', 'shipment_events', 'shipment_items', 'shipments', 'order_notes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
