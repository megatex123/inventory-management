<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the "Finance" top-level sidebar group right after Dashboard
 * (sort_order 1), shifting every other top-level group down by one.
 * Idempotent: matched by label, safe to re-run.
 */
class AddFinanceMenuGroup extends Migration
{
    public function up()
    {
        $exists = DB::table('menu_items')
            ->where('type', 'group')
            ->where('label', 'Finance')
            ->whereNull('parent_id')
            ->exists();

        if (!$exists) {
            DB::table('menu_items')
                ->where('type', 'group')
                ->whereNull('parent_id')
                ->where('sort_order', '>=', 1)
                ->increment('sort_order');

            $groupId = DB::table('menu_items')->insertGetId([
                'parent_id' => null,
                'type' => 'group',
                'label' => 'Finance',
                'icon' => 'fas fa-fw fa-coins',
                'sort_order' => 1,
                'divider_before' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $headerId = DB::table('menu_items')->insertGetId([
                'parent_id' => $groupId,
                'type' => 'header',
                'label' => 'Finance Log',
                'sort_order' => 0,
                'divider_before' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('menu_items')->insert([
                'parent_id' => $headerId,
                'type' => 'link',
                'label' => 'Finance Log',
                'route' => '/finance',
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
        $groupId = DB::table('menu_items')
            ->where('type', 'group')
            ->where('label', 'Finance')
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
                ->where('sort_order', '>', 1)
                ->decrement('sort_order');
        }
    }
}
