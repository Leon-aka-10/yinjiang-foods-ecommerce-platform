<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->string('method', 20);                 // online | bank_transfer
            $t->string('provider', 30)->nullable();   // stripe | sandbox | null for bank transfer
            $t->string('kind', 20);                   // full | deposit | balance
            $t->string('status', 20)->index();        // pending | processing | paid | failed | cancelled

            $t->char('currency', 3);
            $t->unsignedTinyInteger('currency_precision');
            $t->unsignedBigInteger('amount_minor');           // what we asked for
            $t->unsignedBigInteger('received_minor')->nullable(); // what actually arrived

            $t->string('provider_reference', 191)->nullable();
            $t->string('bank_reference', 191)->nullable();
            $t->string('failure_reason')->nullable();
            $t->text('rejection_note')->nullable();

            $t->timestamp('expires_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();

            $t->foreign('currency')->references('code')->on('currencies');
            $t->unique(['provider', 'provider_reference']);
        });

        Schema::create('payment_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20);                   // charge | bank_credit | refund
            $t->string('provider', 30);               // stripe | sandbox | bank
            $t->string('transaction_reference', 191);
            $t->string('status', 20);
            $t->unsignedBigInteger('amount_minor');
            $t->char('currency', 3);
            $t->json('payload')->nullable();
            $t->timestamp('occurred_at');
            $t->timestamps();

            // The same provider transaction can never be recorded twice.
            $t->unique(['provider', 'type', 'transaction_reference']);
        });

        Schema::create('payment_webhook_events', function (Blueprint $t) {
            $t->id();
            $t->string('provider', 30);
            $t->string('event_id', 191);
            $t->string('type', 80);
            $t->char('payload_hash', 64);
            $t->json('payload');
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();

            // The same event delivered twice is processed once.
            $t->unique(['provider', 'event_id']);
        });

        Schema::create('payment_proofs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('path');
            $t->string('original_name');
            $t->string('mime', 100);
            $t->unsignedInteger('size_kb');
            $t->string('status', 20)->default('submitted'); // submitted | accepted | rejected
            $t->timestamps();
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained()->restrictOnDelete();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('amount_minor');
            $t->char('currency', 3);
            $t->string('reason', 500);
            $t->string('status', 20)->default('completed');
            $t->string('provider_reference', 191)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $t->string('number', 32)->unique();
            $t->string('document_path')->nullable();
            $t->unsignedBigInteger('total_minor');
            $t->char('currency', 3);
            $t->timestamp('issued_at');
            $t->timestamps();
        });

        // Invoice numbers are sequential per year with no gaps, handed out under a row lock.
        Schema::create('invoice_counters', function (Blueprint $t) {
            $t->unsignedSmallInteger('year')->primary();
            $t->unsignedInteger('last_number')->default(0);
        });
    }

    public function down(): void
    {
        foreach (['invoice_counters', 'invoices', 'refunds', 'payment_proofs', 'payment_webhook_events', 'payment_transactions', 'payments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
