<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vehicle_documents')) {
            Schema::create('vehicle_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
                $table->string('document_type', 60)->index();
                $table->string('title');
                $table->string('document_number')->nullable();
                $table->enum('status', ['available', 'pending', 'not_available', 'handed_over'])->default('available')->index();
                $table->date('issued_at')->nullable();
                $table->date('expires_at')->nullable()->index();
                $table->timestamp('handed_over_at')->nullable();
                $table->string('file_path')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_documents');
    }
};
