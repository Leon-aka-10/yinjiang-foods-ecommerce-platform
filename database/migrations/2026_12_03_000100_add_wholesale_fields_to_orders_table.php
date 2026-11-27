<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->unsignedBigInteger('discount_minor')->default(0)->after('shipping_minor');
            $t->text('payment_terms')->nullable();
            $t->unsignedTinyInteger('deposit_percent')->nullable();
            $t->string('incoterm', 10)->nullable();

            $t->unique('quotation_id');
            $t->foreign('quotation_id')->references('id')->on('quotations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropForeign(['quotation_id']);
            $t->dropUnique(['quotation_id']);
            $t->dropColumn(['discount_minor', 'payment_terms', 'deposit_percent', 'incoterm']);
        });
    }
};
