<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dish_hourly_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dish_id')->constrained()->cascadeOnDelete();
            $table->date('inventory_date')->index();
            $table->unsignedTinyInteger('hour');
            $table->unsignedInteger('initial_quantity')->default(0);
            $table->unsignedInteger('sold_quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(3);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['dish_id', 'inventory_date', 'hour'], 'dish_date_hour_unique');
            $table->index(['inventory_date', 'hour'], 'inventory_date_hour_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dish_hourly_inventories');
    }
};
