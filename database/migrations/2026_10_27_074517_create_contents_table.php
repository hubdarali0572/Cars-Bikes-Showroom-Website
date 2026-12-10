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
        // this is Blogs
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // author (blog)

            // category ab nullable hai, taake draft bina category ke save ho sake
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('title');
            $table->string('author_name')->nullable(); // blog, service, case_study, client, etc.

            $table->string('slug')->unique(); // COMMENTED: ab content_type ke sath unique hai (neeche)

            $table->text('excerpt')->nullable();   // NEW: short description (listing cards)
            $table->longText('body')->nullable();  // NEW: main content (blog post / service detail / case study)

             $table->string('audio_path')->nullable();        // COMMENTED: audio app only
            $table->string('thumbnail_path', 255)->nullable();
            $table->string('icon')->nullable();    // NEW: service icon (class ya svg path)

            $table->json('extra')->nullable();     // NEW: type-specific data (client_name, tech_stack, features, etc.)
            $table->string('status')->default('draft'); // draft, scheduled, published
            $table->enum('status_checking', ['active', 'inactive'])->default('active');

            $table->timestamp('published_at')->nullable();       // NEW: blog scheduling

            $table->boolean('is_featured')->default(false);

            $table->unsignedInteger('views')->default(0);          // NEW: blog views
            $table->unsignedSmallInteger('reading_time')->nullable(); // NEW: blog reading time (minutes)

            $table->string('meta_title')->nullable();       // NEW: SEO
            $table->text('meta_description')->nullable();   // NEW: SEO

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
