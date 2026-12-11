<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('models') && ! Schema::hasTable('vehicle_models')) {
            Schema::rename('models', 'vehicle_models');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vehicle_models') && ! Schema::hasTable('models')) {
            Schema::rename('vehicle_models', 'models');
        }
    }
};
