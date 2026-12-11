<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */

   
public function up(): void
{
    Schema::create('vehicles', function (Blueprint $table) {
        $table->id();

        // Relationships
        $table->foreignId('user_id')->nullable()
            ->constrained()->nullOnDelete();

        $table->foreignId('category_id')
            ->constrained('categories')->restrictOnDelete();

        $table->foreignId('brand_id')
            ->constrained('brands')->restrictOnDelete();

        $table->foreignId('model_id')
            ->constrained('vehicle_models')->restrictOnDelete();

        // Basic Information
        $table->string('title');
        $table->string('slug')->unique();
        $table->unsignedSmallInteger('year');
        $table->enum('condition', ['new', 'used'])->default('used');

        // Pricing
        $table->decimal('purchase_price', 12, 2)->nullable();
        $table->decimal('price', 12, 2);
        $table->string('price_note')->nullable();

        // Location & Identification
        $table->string('city')->nullable();
        $table->string('color')->nullable();
        $table->string('registration_city')->nullable();
        $table->string('registration_number')->nullable();
        $table->string('engine_number')->nullable();
        $table->string('chassis_number')->nullable();

        // Common Specifications
        $table->unsignedInteger('engine_cc')->nullable();
        $table->unsignedInteger('mileage_km')->nullable();
        $table->unsignedTinyInteger('owners')->nullable();
        $table->string('fuel')->nullable();
        $table->string('transmission')->nullable();
        $table->string('assembly')->nullable();

        // Car Specifications
        $table->string('body_type')->nullable();
        $table->unsignedTinyInteger('doors')->nullable();
        $table->unsignedTinyInteger('seating_capacity')->nullable();

        // Bike Specifications
        $table->string('bike_type')->nullable();
        $table->string('start_type')->nullable();
        $table->decimal('average_kmpl', 5, 2)->nullable();

        // Documents
        $table->enum('document_status', [
            'available',
            'pending',
            'not_available'
        ])->default('available');

        // Additional Information
        $table->longText('description')->nullable();
        $table->json('features')->nullable();

        // Vehicle Status
        $table->enum('status', ['available', 'booked', 'sold'])
            ->default('available');

        // Website Badges
        $table->boolean('is_featured')->default(false);
        $table->boolean('is_verified')->default(false);
        $table->boolean('is_hot_deal')->default(false);
        $table->boolean('installment_available')->default(false);

        // Inspection
        $table->text('inspection_summary')->nullable();
        $table->string('inspection_pdf')->nullable();

        // Media
        $table->string('image')->nullable();
        $table->json('images')->nullable();
        $table->string('video_url')->nullable();

        // Statistics & Publishing
        $table->unsignedBigInteger('view_count')->default(0);
        $table->timestamp('published_at')->nullable();

        // Visibility
        $table->enum('status_checking', ['active', 'inactive'])
            ->default('active');

        $table->softDeletes();
        $table->timestamps();

        // Indexes
        $table->index(['category_id', 'brand_id', 'model_id']);
        $table->index(['status', 'condition']);
        $table->index(['year', 'price']);
        $table->index('registration_number');
        $table->index('engine_number');
        $table->index('chassis_number');
    });
}



    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
