<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds "Stock Movement" under the existing Inventory group, alongside
 * Master SKU / Inventory Movement. Idempotent: matched by label.
 */
class AddStockMovementMenuItem extends Migration
{
    public function up()
    {
        $inventoryGroupId = DB::table('menu_items')
            ->where('type', 'group')
            ->where('label', 'Inventory')
            ->whereNull('parent_id')
            ->value('id');

        if (!$inventoryGroupId) {
            return;
        }

        $headerId = DB::table('menu_items')
            ->where('parent_id', $inventoryGroupId)
            ->where('type', 'header')
            ->where('label', 'Stock Movement')
            ->value('id');

        if (!$headerId) {
            $headerId = DB::table('menu_items')->insertGetId([
                'parent_id' => $inventoryGroupId,
                'type' => 'header',
                'label' => 'Stock Movement',
                'sort_order' => 11,
                'divider_before' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('menu_items')->insert([
                'parent_id' => $headerId,
                'type' => 'link',
                'label' => 'Transfer Stock',
                'route' => '/stock-movement',
                'sort_order' => 0,
                'divider_before' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        $headerId = DB::table('menu_items')
            ->where('type', 'header')
            ->where('label', 'Stock Movement')
            ->value('id');

        if ($headerId) {
            DB::table('menu_items')->where('parent_id', $headerId)->delete();
            DB::table('menu_items')->where('id', $headerId)->delete();
        }
    }
}
