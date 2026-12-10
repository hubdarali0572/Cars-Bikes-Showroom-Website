<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('localized_translations', function (Blueprint $table) {
            $table->id();
            $table->string('translatable_type');
            $table->unsignedBigInteger('translatable_id');
            $table->string('locale', 10);
            $table->string('attribute');
            $table->longText('value');
            $table->timestamps();

            $table->unique(
                ['translatable_type', 'translatable_id', 'locale', 'attribute'],
                'localized_translations_unique'
            );
            $table->index(['locale', 'translatable_type', 'translatable_id'], 'localized_translations_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('localized_translations');
    }
};
