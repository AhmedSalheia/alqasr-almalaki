<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Invoices (فاتورة, no tax), issued by admins from a reservation. The service lines and amounts are
        // frozen when issued; to correct one it is cancelled (keeps its number) and a new one is issued.
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('number', 12)->nullable()->index();   // e.g. 20300009
            $table->uuid('event_id')->nullable()->index();
            $table->date('date')->index();
            $table->string('to_name');                           // "إلى السادة"
            $table->text('items');                               // JSON: [{description, amount}]
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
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
        Schema::dropIfExists('invoices');
    }
};
