<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Removes the top-level "Draft Case" sidebar group added 2026-10-15.
 * Draft Case / Build Proposal are now reached via quick-link action
 * buttons on the Consultation list instead of a standalone menu entry.
 */
class RemoveDraftCaseMenuItem extends Migration
{
    public function up()
    {
        $groupId = DB::table('menu_items')
            ->where('type', 'group')
            ->where('label', 'Draft Case')
            ->whereNull('parent_id')
            ->value('id');

        if (!$groupId) {
            return;
        }

        $headerIds = DB::table('menu_items')->where('parent_id', $groupId)->pluck('id');
        DB::table('menu_items')->whereIn('parent_id', $headerIds)->delete();
        DB::table('menu_items')->where('parent_id', $groupId)->delete();

        $removedSortOrder = DB::table('menu_items')->where('id', $groupId)->value('sort_order');
        DB::table('menu_items')->where('id', $groupId)->delete();

        DB::table('menu_items')
            ->whereNull('parent_id')
            ->where('sort_order', '>', $removedSortOrder)
            ->decrement('sort_order');
    }

    public function down()
    {
        // Intentionally not restored -- see 2026_10_15_000004 (deleted)
        // for the original insert logic if this group is ever wanted back.
    }
}
