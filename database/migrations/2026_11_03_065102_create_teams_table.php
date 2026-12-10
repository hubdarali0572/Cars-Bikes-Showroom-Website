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
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // agar blog author bhi hai

            // Basic Information
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('designation');
            $table->string('department')->nullable();

            // Profile
            $table->string('photo_path')->nullable();
            $table->text('bio')->nullable();

            // Professional Information
            $table->string('email')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->unsignedTinyInteger('experience_years')->nullable();
            $table->json('skills')->nullable();

            $table->string('status')->default('draft'); // draft, scheduled, published
            $table->enum('status_checking', ['active', 'inactive'])->default('active');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
