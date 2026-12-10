<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // FAQ content
            $table->string('question');
            $table->string('slug')->unique();
            $table->longText('answer');

            // Publication
            $table->string('status')->default('draft'); // draft | published | archived
            $table->timestamp('published_at')->nullable();
            $table->enum('status_checking', ['active', 'inactive'])->default('active');
            $table->boolean('is_featured')->default(false);
            // SEO
            $table->text('meta_title')->nullable();
            $table->longText('meta_description')->nullable();

            // Timestamps & soft delete
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
