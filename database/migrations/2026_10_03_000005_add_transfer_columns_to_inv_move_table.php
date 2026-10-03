<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTransferColumnsToInvMoveTable extends Migration
{
    public function up()
    {
        Schema::table('inv_move', function (Blueprint $table) {
            if (!Schema::hasColumn('inv_move', 'movement_type')) {
                $table->enum('movement_type', ['movement', 'transfer', 'adjustment'])
                      ->default('movement')
                      ->after('type');
            }
            if (!Schema::hasColumn('inv_move', 'from_inventory_type')) {
                $table->string('from_inventory_type')->nullable()->after('movement_type');
            }
            if (!Schema::hasColumn('inv_move', 'from_inventory_id')) {
                $table->unsignedBigInteger('from_inventory_id')->nullable()->after('from_inventory_type');
            }
            if (!Schema::hasColumn('inv_move', 'to_inventory_type')) {
                $table->string('to_inventory_type')->nullable()->after('from_inventory_id');
            }
            if (!Schema::hasColumn('inv_move', 'to_inventory_id')) {
                $table->unsignedBigInteger('to_inventory_id')->nullable()->after('to_inventory_type');
            }
            if (!Schema::hasColumn('inv_move', 'reference_type')) {
                $table->string('reference_type')->nullable()->after('order_id');
            }
            if (!Schema::hasColumn('inv_move', 'notes')) {
                $table->text('notes')->nullable()->after('reference_type');
            }
            if (!Schema::hasColumn('inv_move', 'increase_decrease')) {
                $table->enum('increase_decrease', ['increase', 'decrease'])->nullable()->after('notes');
            }
        });
    }

    public function down()
    {
        Schema::table('inv_move', function (Blueprint $table) {
            foreach (['movement_type', 'from_inventory_type', 'from_inventory_id', 'to_inventory_type', 'to_inventory_id', 'reference_type', 'notes', 'increase_decrease'] as $column) {
                if (Schema::hasColumn('inv_move', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
}
