<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('workshop_jobs');
        Schema::dropIfExists('workshop_customers');
        Schema::dropIfExists('workshop_vehicles');

        Schema::create('workshop_jobs', function (Blueprint $table) {
            $table->id();

            // Job Information
            $table->string('job_number')->unique();
            $table->date('job_date');

            // Customer Information
            $table->string('customer_name');
            $table->string('customer_phone', 30)->nullable();
            $table->text('customer_address')->nullable();

            // Vehicle Information
            $table->string('vehicle_name');
            $table->string('registration_number')->nullable();

            // Job Information
            $table->text('description')->nullable();

            // Assigned User / Mechanic
            $table->foreignId('assigned_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Creator
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Status and Cost
            $table->string('status')->default('pending');
            $table->decimal('estimated_cost', 12, 2)->default(0);

            $table->timestamps();

            $table->index(['status', 'job_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_jobs');
    }
};
