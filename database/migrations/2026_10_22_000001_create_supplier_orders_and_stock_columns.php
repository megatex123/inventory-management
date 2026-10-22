<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateSupplierOrdersAndStockColumns extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('supplier_orders')) {
            Schema::create('supplier_orders', function (Blueprint $table) {
                $table->id();
                $table->string('supplier_order_id')->unique();
                $table->string('invoice_id')->nullable();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->dateTime('order_date')->nullable();
                $table->decimal('cost_overall', 12, 2)->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('set null');
            });
        }

        if (!Schema::hasColumn('master_sku', 'current_stock')) {
            // master_sku.updated_at carries a zero-date default ('0000-00-00
            // 00:00:00') from before this app normalized that column elsewhere
            // -- invalid under strict SQL mode and blocks ANY further
            // ALTER TABLE on this table (MySQL re-validates all column
            // defaults on alter, not just the changed ones). Fix it first.
            DB::statement("ALTER TABLE master_sku MODIFY updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

            Schema::table('master_sku', function (Blueprint $table) {
                $table->integer('current_stock')->nullable()->default(0)->after('unit_type');
                $table->integer('min_stock')->nullable()->after('current_stock');
                $table->integer('max_stock')->nullable()->after('min_stock');
            });
        }

        // destination.created_at/updated_at carry invalid zero-date defaults
        // (pre-existing, untracked table) -- pass explicit timestamps so the
        // insert doesn't fall back to them under strict SQL mode.
        $now = now();
        if (!DB::table('destination')->where('description', 'I_QVCA')->exists()) {
            DB::table('destination')->insert([
                'description' => 'I_QVCA',
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        if (!DB::table('destination')->where('description', 'GENERAL')->exists()) {
            DB::table('destination')->insert([
                'description' => 'GENERAL',
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down()
    {
        if (Schema::hasColumn('master_sku', 'max_stock')) {
            Schema::table('master_sku', function (Blueprint $table) {
                $table->dropColumn(['current_stock', 'min_stock', 'max_stock']);
            });
        }

        Schema::dropIfExists('supplier_orders');

        DB::table('destination')->whereIn('description', ['I_QVCA', 'GENERAL'])->delete();
    }
}
