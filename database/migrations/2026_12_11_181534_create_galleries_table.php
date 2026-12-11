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
        Schema::create('galleries', function (Blueprint $table) {
            $table->id();
              $table->foreignId('user_id')->nullable()
            ->constrained()->nullOnDelete();

            // Media Information
            $table->enum('type', ['image', 'video'])->default('image');

            $table->string('title')->nullable();
            $table->string('album')->nullable();

            // Image or Video
            $table->string('file')->nullable();
            $table->string('youtube_url')->nullable();

            // Additional Information
            $table->string('thumbnail')->nullable();
            $table->text('caption')->nullable();
            $table->enum('status_checking', ['active', 'inactive'])
                ->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->index('album');
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('galleries');
    }
};
