<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (! Schema::hasColumn('expenses', 'party_id')) {
                    $table->foreignId('party_id')->nullable()->after('vehicle_id')->constrained('parties')->nullOnDelete();
                }
                if (! Schema::hasColumn('expenses', 'status')) {
                    $table->enum('status', ['active', 'voided'])->default('active')->after('description')->index();
                }
                if (! Schema::hasColumn('expenses', 'voided_at')) {
                    $table->timestamp('voided_at')->nullable()->after('status');
                }
                if (! Schema::hasColumn('expenses', 'voided_by')) {
                    $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('expenses', 'void_reason')) {
                    $table->text('void_reason')->nullable()->after('voided_by');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (Schema::hasColumn('expenses', 'party_id')) {
                    $table->dropConstrainedForeignId('party_id');
                }
                if (Schema::hasColumn('expenses', 'voided_by')) {
                    $table->dropConstrainedForeignId('voided_by');
                }
                foreach (['status', 'voided_at', 'void_reason'] as $col) {
                    if (Schema::hasColumn('expenses', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
