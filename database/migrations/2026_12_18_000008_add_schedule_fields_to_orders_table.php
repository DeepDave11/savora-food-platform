<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->date('scheduled_date')->nullable()->after('fulfillment_type')->index();
            $table->unsignedTinyInteger('scheduled_hour')->nullable()->after('scheduled_date');
            $table->boolean('stock_deducted')->default(false)->after('scheduled_hour');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['scheduled_date']);
            $table->dropColumn(['scheduled_date', 'scheduled_hour', 'stock_deducted']);
        });
    }
};
