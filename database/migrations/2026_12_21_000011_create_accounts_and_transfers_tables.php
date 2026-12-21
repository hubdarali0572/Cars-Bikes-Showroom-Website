<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('accounts')) {
            Schema::create('accounts', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->enum('type', ['cash', 'bank'])->default('cash')->index();
                $table->string('bank_name')->nullable();
                $table->string('account_number')->nullable();
                $table->decimal('opening_balance', 14, 2)->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('account_transfers')) {
            Schema::create('account_transfers', function (Blueprint $table) {
                $table->id();
                $table->string('transfer_number')->nullable()->unique();
                $table->foreignId('from_account_id')->constrained('accounts')->restrictOnDelete();
                $table->foreignId('to_account_id')->constrained('accounts')->restrictOnDelete();
                $table->decimal('amount', 14, 2);
                $table->timestamp('transferred_at')->index();
                $table->string('reference')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('payments') && ! Schema::hasColumn('payments', 'account_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->foreignId('account_id')->nullable()->after('method')->constrained('accounts')->nullOnDelete();
                $table->enum('clearance_status', ['cleared', 'pending', 'bounced'])->default('cleared')->after('account_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'account_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('account_id');
                if (Schema::hasColumn('payments', 'clearance_status')) {
                    $table->dropColumn('clearance_status');
                }
            });
        }

        Schema::dropIfExists('account_transfers');
        Schema::dropIfExists('accounts');
    }
};
