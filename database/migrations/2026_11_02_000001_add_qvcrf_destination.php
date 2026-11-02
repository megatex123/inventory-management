<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the I_QVCRF destination (QuiviCraft) for supplier-order stock
 * movements, joining the existing IE_QVSE/I_QVTD/I_QVMR/I_QVCA/GENERAL
 * set. Idempotent: matched by description, safe to re-run.
 */
class AddQvcrfDestination extends Migration
{
    public function up()
    {
        if (!DB::table('destination')->where('description', 'I_QVCRF')->exists()) {
            DB::table('destination')->insert([
                'description' => 'I_QVCRF',
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        DB::table('destination')->where('description', 'I_QVCRF')->delete();
    }
}
