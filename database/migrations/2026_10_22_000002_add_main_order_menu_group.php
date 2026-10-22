<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the "Main Order" top-level sidebar group right after Inventory
 * (sort_order 8), shifting every group from QuiviMerch (8) onward down by
 * one. Idempotent: matched by label, safe to re-run.
 */
class AddMainOrderMenuGroup extends Migration
{
    public function up()
    {
        $exists = DB::table('menu_items')
            ->where('type', 'group')
            ->where('label', 'Main Order')
            ->whereNull('parent_id')
            ->exists();

        if (!$exists) {
            DB::table('menu_items')
                ->where('type', 'group')
                ->whereNull('parent_id')
                ->where('sort_order', '>=', 8)
                ->increment('sort_order');

            $groupId = DB::table('menu_items')->insertGetId([
                'parent_id' => null,
                'type' => 'group',
                'label' => 'Main Order',
                'icon' => 'fas fa-fw fa-clipboard-list',
                'sort_order' => 8,
                'divider_before' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $headerId = DB::table('menu_items')->insertGetId([
                'parent_id' => $groupId,
                'type' => 'header',
                'label' => 'Main Order Management',
                'sort_order' => 0,
                'divider_before' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $links = [
                ['label' => 'All Main Orders', 'route' => '/supplier-orders', 'sort_order' => 0],
                ['label' => 'Add Main Order', 'route' => '/supplier-orders/create', 'sort_order' => 1],
            ];

            foreach ($links as $link) {
                DB::table('menu_items')->insert([
                    'parent_id' => $headerId,
                    'type' => 'link',
                    'label' => $link['label'],
                    'route' => $link['route'],
                    'sort_order' => $link['sort_order'],
                    'divider_before' => false,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down()
    {
        $groupId = DB::table('menu_items')
            ->where('type', 'group')
            ->where('label', 'Main Order')
            ->whereNull('parent_id')
            ->value('id');

        if ($groupId) {
            $headerIds = DB::table('menu_items')->where('parent_id', $groupId)->pluck('id');
            DB::table('menu_items')->whereIn('parent_id', $headerIds)->delete();
            DB::table('menu_items')->where('parent_id', $groupId)->delete();
            DB::table('menu_items')->where('id', $groupId)->delete();

            DB::table('menu_items')
                ->where('type', 'group')
                ->whereNull('parent_id')
                ->where('sort_order', '>', 8)
                ->decrement('sort_order');
        }
    }
}
