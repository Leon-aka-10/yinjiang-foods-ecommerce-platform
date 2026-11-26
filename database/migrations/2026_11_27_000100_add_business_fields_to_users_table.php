<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->ulid('public_id')->nullable()->unique();
            $t->string('phone', 32)->nullable();
            $t->string('company_name')->nullable();
            $t->string('account_type', 20)->default('retail')->index();
            $t->string('status', 20)->default('active')->index();
            // Wholesale pricing is only visible once this is set by sales staff.
            $t->timestamp('wholesale_approved_at')->nullable();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['public_id']);
            $t->dropIndex(['account_type']);
            $t->dropIndex(['status']);
            $t->dropSoftDeletes();
            $t->dropColumn(['public_id', 'phone', 'company_name', 'account_type', 'status', 'wholesale_approved_at']);
        });
    }
};
