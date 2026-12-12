<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Align the brands table with the columns used by BrandController / Brand.
     */
    public function up(): void
    {
        $missing = [];

        if (! Schema::hasColumn('brands', 'type')) {
            $missing[] = 'type';
        }

        if (! Schema::hasColumn('brands', 'image')) {
            $missing[] = 'image';
        }

        if (! Schema::hasColumn('brands', 'display_order')) {
            $missing[] = 'display_order';
        }

        if ($missing !== []) {
            Schema::table('brands', function (Blueprint $table) use ($missing) {
                if (in_array('type', $missing, true)) {
                    $table->string('type')->nullable()->after('slug');
                }

                if (in_array('image', $missing, true)) {
                    $table->string('image')->nullable()->after('description');
                }

                if (in_array('display_order', $missing, true)) {
                    $table->unsignedInteger('display_order')->default(0)->after('image');
                }
            });
        }

        // The legacy vehicle_type column was NOT NULL without a default, so
        // every insert that did not provide it failed. The application no
        // longer uses it, so make it optional for backwards compatibility.
        if (Schema::hasColumn('brands', 'vehicle_type')) {
            Schema::table('brands', function (Blueprint $table) {
                $table->enum('vehicle_type', ['car', 'bike', 'both'])->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = array_values(array_filter(
            ['type', 'image', 'display_order'],
            fn (string $column) => Schema::hasColumn('brands', $column)
        ));

        if ($columns !== []) {
            Schema::table('brands', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
