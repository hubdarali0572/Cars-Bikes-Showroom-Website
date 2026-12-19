<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->nullable()->unique();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('party_id')->constrained('parties')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_sale_id')->nullable()->unique()->constrained('sales')->restrictOnDelete();
            $table->dateTime('booked_at');
            $table->dateTime('expires_at');
            $table->decimal('token_amount', 12, 2);
            $table->string('status', 20)->default('active');
            $table->string('token_resolution', 20)->nullable();
            $table->text('token_resolution_reason')->nullable();
            $table->foreignId('token_resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('token_resolved_at')->nullable();
            $table->text('notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'status', 'expires_at']);
            $table->index(['party_id', 'booked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
