<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Re-sorts the top-level sidebar groups to match docs/QuiviTech/Workflow.md's
 * documented module order (Product Catalog -> Customer Onboarding ->
 * QuiviCraft -> QuiviServe -> QuiviCare -> Customer Progress ->
 * Inventory Movement -> QuiviMerch/QuiviPlus/QuiviThread -> Refund),
 * instead of the ad-hoc order groups were added to the DB in. Matched by
 * label (not hardcoded id) so this is safe to re-run and portable across
 * environments. Only reorders top-level groups -- doesn't touch nesting,
 * child sort_order, or labels (Stock/Suppliers predate a dedicated
 * "Product Catalog" group and still carry its content split across two
 * groups; not restructured here, only reordered).
 */
class ReorderTopLevelMenuToMatchWorkflow extends Migration
{
    private const TARGET_ORDER = [
        'Dashboard',          // always first, not part of the module flow
        'Suppliers',          // Product Catalog
        'Stock',              // Product Catalog (brand/category/sub-category/stock levels)
        'Customer',           // Customer Onboarding
        'Meeting',            // Customer Onboarding
        'QuiviCraft',
        'QuiviServe',
        'QuiviCare',
        'Customer Progress',
        'Inventory',          // Inventory Movement + Master SKU + sub-pools
        'QuiviMerch',
        'QuiviPlus',
        'QuiviThread',
        'Refund',
    ];

    public function up()
    {
        foreach (self::TARGET_ORDER as $index => $label) {
            DB::table('menu_items')
                ->whereNull('parent_id')
                ->where('label', $label)
                ->update(['sort_order' => $index]);
        }
    }

    public function down()
    {
        // Original ad-hoc order, by label, as it was before this migration.
        $previousOrder = [
            'Dashboard', 'Customer', 'Meeting', 'Customer Progress', 'QuiviCraft',
            'QuiviServe', 'QuiviCare', 'QuiviPlus', 'QuiviThread', 'QuiviMerch',
            'Inventory', 'Suppliers', 'Stock', 'Refund',
        ];

        foreach ($previousOrder as $index => $label) {
            DB::table('menu_items')
                ->whereNull('parent_id')
                ->where('label', $label)
                ->update(['sort_order' => $index]);
        }
    }
}
