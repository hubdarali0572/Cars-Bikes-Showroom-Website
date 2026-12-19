<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('reverses_payment_id')
                ->nullable()
                ->after('payable_id')
                ->constrained('payments')
                ->restrictOnDelete();
            $table->text('reversal_reason')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reverses_payment_id');
            $table->dropColumn('reversal_reason');
        });
    }
};
