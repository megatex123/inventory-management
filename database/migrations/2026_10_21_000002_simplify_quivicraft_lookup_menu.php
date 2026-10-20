<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * QuiviCraft has no meaningful "type" (Basic/Medium/Premium/Ultra all
 * charge the same flat fee) -- the Lookup Tables section collapses to a
 * single "QuiviCraft Fee" settings page, so "Add QuiviCraft Lookup" (which
 * used to create a 5th fake tier) no longer makes sense and is removed.
 */
class SimplifyQuivicraftLookupMenu extends Migration
{
    public function up()
    {
        DB::table('menu_items')->where('route', '/craft')->update(['label' => 'QuiviCraft Fee']);
        DB::table('menu_items')->where('route', '/craft/create')->delete();
    }

    public function down()
    {
        DB::table('menu_items')->where('route', '/craft')->update(['label' => 'QuiviCraft Lookup']);

        $parentId = DB::table('menu_items')->where('route', '/craft')->value('parent_id');
        if ($parentId && !DB::table('menu_items')->where('route', '/craft/create')->exists()) {
            DB::table('menu_items')->insert([
                'parent_id' => $parentId,
                'type' => 'link',
                'label' => 'Add QuiviCraft Lookup',
                'route' => '/craft/create',
                'sort_order' => 1,
                'divider_before' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
