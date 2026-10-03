<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBuildProposalToOrderTable extends Migration
{
    public function up()
    {
        Schema::table('order', function (Blueprint $table) {
            if (!Schema::hasColumn('order', 'build_proposal_id')) {
                $table->unsignedBigInteger('build_proposal_id')->nullable()->after('customer_id');
            }
        });
    }

    public function down()
    {
        Schema::table('order', function (Blueprint $table) {
            if (Schema::hasColumn('order', 'build_proposal_id')) {
                $table->dropColumn('build_proposal_id');
            }
        });
    }
}
