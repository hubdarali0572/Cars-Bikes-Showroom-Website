<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Vehicles now capture a full manufacture date. The existing `year`
     * column is kept (and remains in sync) so listings, filters and
     * existing data keep working unchanged.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('vehicles', 'manufacture_date')) {
            Schema::table('vehicles', function (Blueprint $table) {
                $table->date('manufacture_date')->nullable()->after('year');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('vehicles', 'manufacture_date')) {
            Schema::table('vehicles', function (Blueprint $table) {
                $table->dropColumn('manufacture_date');
            });
        }
    }
};
