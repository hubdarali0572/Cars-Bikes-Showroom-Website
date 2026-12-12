<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The vehicles table was created before the create migration was edited,
     * so several columns defined there never reached the live database.
     * This migration adds them back without touching existing data.
     */
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            if (! Schema::hasColumn('vehicles', 'purchase_price')) {
                $table->decimal('purchase_price', 12, 2)->nullable()->after('price_note');
            }

            if (! Schema::hasColumn('vehicles', 'registration_number')) {
                $table->string('registration_number')->nullable()->after('registration_city');
            }

            if (! Schema::hasColumn('vehicles', 'engine_number')) {
                $table->string('engine_number')->nullable()->after('registration_number');
            }

            if (! Schema::hasColumn('vehicles', 'chassis_number')) {
                $table->string('chassis_number')->nullable()->after('engine_number');
            }

            if (! Schema::hasColumn('vehicles', 'document_status')) {
                $table->enum('document_status', ['available', 'pending', 'not_available'])
                    ->default('available')
                    ->after('chassis_number');
            }

            if (! Schema::hasColumn('vehicles', 'images')) {
                $table->json('images')->nullable()->after('image');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            foreach ([
                'purchase_price',
                'registration_number',
                'engine_number',
                'chassis_number',
                'document_status',
                'images',
            ] as $column) {
                if (Schema::hasColumn('vehicles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
