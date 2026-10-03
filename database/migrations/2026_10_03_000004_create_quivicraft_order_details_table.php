<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQuivicraftOrderDetailsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('quivicraft_order_details')) {
            return;
        }

        Schema::create('quivicraft_order_details', function (Blueprint $table) {
            $table->id();
            $table->string('quivicraft_order_id')->unique();
            $table->foreignId('order_id')
                  ->constrained('order')
                  ->onDelete('cascade');
            $table->unsignedBigInteger('serve_id')->nullable();
            $table->unsignedBigInteger('care_id')->nullable();
            $table->decimal('total_price', 10, 2)->nullable();
            $table->date('date')->nullable();
            $table->string('delivery_option')->nullable();
            $table->unsignedBigInteger('serve_category_id')->nullable();
            $table->unsignedBigInteger('care_category_id')->nullable();
            $table->date('build_date')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('quivicraft_order_details');
    }
}
