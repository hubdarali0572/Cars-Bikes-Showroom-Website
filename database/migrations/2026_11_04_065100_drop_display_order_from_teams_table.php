<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('teams', 'display_order')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->dropColumn('display_order');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('teams', 'display_order')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->unsignedInteger('display_order')->default(0)->after('skills');
            });
        }
    }
};
