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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();       // categories.type = 'project'
          
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();                    // icon class ya svg path
            $table->string('short_description', 500)->nullable();  // listing card
            $table->longText('description')->nullable();           // detail page ka main content

            $table->string('thumbnail_path')->nullable();          // listing image
            $table->string('banner_path')->nullable();             // detail page hero

            $table->json('features')->nullable();                  // ["Responsive Design","SEO Ready"]
            $table->json('process_steps')->nullable();             // [{"title":"Discovery","text":".."}]
            $table->json('faqs')->nullable();                      // [{"question":"..","answer":".."}]
            $table->json('gallery')->nullable();                   // [{"path":"..","alt":".."}]
            $table->json('related_project_ids')->nullable();       // [3, 7, 12] service page par dikhne wale projects
            $table->timestamp('published_at')->nullable();       // NEW: blog scheduling
            $table->string('starting_price')->nullable();          // "From $500"
            $table->string('cta_text')->nullable();
            $table->string('cta_url')->nullable();
            $table->string('status')->default('draft');            // draft, published,
            $table->boolean('is_featured')->default(false);
            $table->enum('status_checking', ['active', 'inactive'])->default('active');
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('og_image')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
