<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->decimal('sale_price', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['sale_id', 'vehicle_id'], 'sale_vehicles_unique');
            $table->index('vehicle_id', 'sale_vehicles_vehicle_idx');
        });

        Schema::create('purchase_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->decimal('purchase_price', 12, 2);
            $table->decimal('additional_charges', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['purchase_id', 'vehicle_id'], 'purchase_vehicles_unique');
            $table->index('vehicle_id', 'purchase_vehicles_vehicle_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_vehicles');
        Schema::dropIfExists('sale_vehicles');
    }
};
