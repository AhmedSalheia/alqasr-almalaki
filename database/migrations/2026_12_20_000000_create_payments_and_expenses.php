<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Receipt vouchers (سندات القبض): every payment on a reservation. Never deleted, only cancelled.
        // A reservation's paid amount = its opening balance (events.paid_amount, from before vouchers)
        // + the payments below that are not cancelled.
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('number', 12)->nullable()->index();   // e.g. 10300021 (type 1, phone 03, #00021)
            $table->uuid('event_id')->nullable()->index();
            $table->date('date')->index();
            $table->decimal('amount', 12, 2);
            $table->string('method', 10)->default('cash');      // cash | bank
            $table->string('payer');                             // "استلمنا من"
            $table->string('description', 500)->nullable();      // "وذلك عن"
            $table->string('created_by')->nullable();
            $table->string('created_by_name')->nullable();
            $table->boolean('cancelled')->default(false)->index();
            $table->string('cancel_reason', 300)->nullable();
            $table->string('cancelled_by_name')->nullable();
            $table->string('cancelled_at')->nullable();
            $table->string('sync_status', 10)->default('pending')->index();
            $table->string('remote_updated_at')->nullable();
            $table->timestamps();
        });

        // Weekly expenses: a few short lines per week (the details stay on paper).
        Schema::create('expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('number', 12)->nullable()->index();   // e.g. 30300007
            $table->date('date')->index();
            $table->string('category', 20)->index();
            $table->decimal('amount', 12, 2);
            $table->string('note', 300)->nullable();
            $table->string('created_by')->nullable();
            $table->string('created_by_name')->nullable();
            $table->boolean('cancelled')->default(false)->index();
            $table->string('cancel_reason', 300)->nullable();
            $table->string('cancelled_by_name')->nullable();
            $table->string('cancelled_at')->nullable();
            $table->string('sync_status', 10)->default('pending')->index();
            $table->string('remote_updated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('payments');
    }
};
