<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workshop_jobs')) {
            Schema::create('workshop_jobs', function (Blueprint $table) {
                $table->id();
                $table->string('job_number')->nullable()->unique();
                $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
                $table->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->enum('job_type', ['internal_prep', 'customer_service', 'inspection', 'repair', 'detailing'])->default('internal_prep')->index();
                $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled'])->default('pending')->index();
                $table->decimal('estimated_cost', 14, 2)->default(0);
                $table->decimal('actual_cost', 14, 2)->default(0);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_jobs');
    }
};
