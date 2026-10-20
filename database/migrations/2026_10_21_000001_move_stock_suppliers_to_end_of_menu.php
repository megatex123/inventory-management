<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Moves "Suppliers" and "Stock" from the front of the sidebar (sort_order
 * 1-2, per the earlier Workflow.md-order migration) to the very end,
 * after "Refund". Matched by label, idempotent.
 */
class MoveStockSuppliersToEndOfMenu extends Migration
{
    public function up()
    {
        $maxSortOrder = DB::table('menu_items')->whereNull('parent_id')->max('sort_order');

        // Close the gap left by removing Suppliers/Stock from the front,
        // then place them after everything else.
        DB::table('menu_items')
            ->whereNull('parent_id')
            ->whereNotIn('label', ['Suppliers', 'Stock'])
            ->where('sort_order', '>', 0)
            ->decrement('sort_order', 2);

        DB::table('menu_items')->whereNull('parent_id')->where('label', 'Suppliers')->update(['sort_order' => $maxSortOrder - 1]);
        DB::table('menu_items')->whereNull('parent_id')->where('label', 'Stock')->update(['sort_order' => $maxSortOrder]);
    }

    public function down()
    {
        $rest = DB::table('menu_items')->whereNull('parent_id')->orderBy('sort_order')->pluck('label')
            ->reject(fn ($l) => in_array($l, ['Suppliers', 'Stock', 'Dashboard']))->values();

        $ordered = collect(['Dashboard', 'Suppliers', 'Stock'])->concat($rest);

        foreach ($ordered as $index => $label) {
            DB::table('menu_items')->whereNull('parent_id')->where('label', $label)->update(['sort_order' => $index]);
        }
    }
}
