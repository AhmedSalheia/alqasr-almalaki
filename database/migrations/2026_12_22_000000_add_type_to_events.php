<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('events', 'type')) {
            return;
        }

        Schema::table('events', function (Blueprint $table) {
            // wedding (حجز حفل زفاف) | event (حجز تنظيم فعالية). Existing reservations are weddings.
            $table->string('type', 10)->default('wedding')->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
