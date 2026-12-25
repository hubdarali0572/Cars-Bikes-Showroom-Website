<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('payment_type', 20)->default('full')->after('status');
            $table->decimal('down_payment', 12, 2)->default(0)->after('total_amount');
            $table->decimal('markup_amount', 12, 2)->default(0)->after('down_payment');
            $table->decimal('installment_total', 12, 2)->nullable()->after('markup_amount');
            $table->unsignedSmallInteger('installment_months')->nullable()->after('installment_total');
            $table->decimal('monthly_installment', 12, 2)->nullable()->after('installment_months');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->string('payment_type', 20)->default('full')->after('status');
            $table->decimal('down_payment', 12, 2)->default(0)->after('total_amount');
            $table->decimal('markup_amount', 12, 2)->default(0)->after('down_payment');
            $table->decimal('installment_total', 12, 2)->nullable()->after('markup_amount');
            $table->unsignedSmallInteger('installment_months')->nullable()->after('installment_total');
            $table->decimal('monthly_installment', 12, 2)->nullable()->after('installment_months');
        });

        Schema::create('installment_schedules', function (Blueprint $table) {
            $table->id();
            $table->morphs('planable'); // sale or purchase
            $table->unsignedSmallInteger('installment_number');
            $table->date('due_date');
            $table->decimal('due_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2);
            $table->string('status', 20)->default('upcoming'); // upcoming,due,partially_paid,paid,overdue
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['planable_type', 'planable_id', 'installment_number'], 'installment_schedule_unique');
            $table->index(['planable_type', 'planable_id', 'status'], 'installment_schedule_status_idx');
            $table->index(['due_date', 'status']);
        });

        Schema::create('installment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('installment_schedule_id')->constrained('installment_schedules')->cascadeOnDelete();
            $table->decimal('allocated_amount', 12, 2);
            $table->timestamps();

            $table->index(['installment_schedule_id', 'payment_id'], 'installment_alloc_payment_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_allocations');
        Schema::dropIfExists('installment_schedules');

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn(['payment_type', 'down_payment', 'markup_amount', 'installment_total', 'installment_months', 'monthly_installment']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['payment_type', 'down_payment', 'markup_amount', 'installment_total', 'installment_months', 'monthly_installment']);
        });
    }
};
