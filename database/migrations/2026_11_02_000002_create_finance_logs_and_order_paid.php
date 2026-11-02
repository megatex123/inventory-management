<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFinanceLogsAndOrderPaid extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('finance_logs')) {
            Schema::create('finance_logs', function (Blueprint $table) {
                $table->id();
                $table->dateTime('date');
                // 'order_payment' | 'supplier_purchase' | 'refund'
                $table->string('type');
                // 'order' | 'supplier_order' | 'refund'
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('description')->nullable();
                // 'in' | 'out'
                $table->string('direction');
                $table->decimal('amount', 14, 2);
                $table->decimal('previous_balance', 14, 2);
                $table->decimal('new_balance', 14, 2);
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('order', 'is_paid')) {
            Schema::table('order', function (Blueprint $table) {
                $table->boolean('is_paid')->nullable()->default(false)->after('approve');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('order', 'is_paid')) {
            Schema::table('order', function (Blueprint $table) {
                $table->dropColumn('is_paid');
            });
        }

        Schema::dropIfExists('finance_logs');
    }
}
