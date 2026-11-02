<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-destination stock breakdown for master_sku, separate from
 * master_sku.current_stock (the global "total received" counter added
 * earlier for the Main Order module). This table tracks WHERE that stock
 * currently sits across the 5 Destination inventory types, so it can be
 * transferred between them.
 */
class CreateMasterSkuStocks extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('master_sku_stocks')) {
            Schema::create('master_sku_stocks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('master_sku_id');
                $table->unsignedBigInteger('destination_id');
                $table->integer('current_stock')->default(0);
                $table->timestamps();

                $table->unique(['master_sku_id', 'destination_id']);
                $table->foreign('master_sku_id')->references('id')->on('master_sku')->onDelete('cascade');
                $table->foreign('destination_id')->references('id')->on('destination')->onDelete('cascade');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('master_sku_stocks');
    }
}
