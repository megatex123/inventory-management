<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNotesToCareWarranty extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('care_warranty', 'notes')) {
            Schema::table('care_warranty', function (Blueprint $table) {
                $table->text('notes')->nullable()->after('reset_status');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('care_warranty', 'notes')) {
            Schema::table('care_warranty', function (Blueprint $table) {
                $table->dropColumn('notes');
            });
        }
    }
}
