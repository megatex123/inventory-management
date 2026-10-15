<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the "Draft Case" sidebar group (Draft Case + Build Proposal
 * sub-sections), positioned between Meeting and QuiviCraft to match the
 * workflow: Consultation/UAT -> Draft Case -> Build Proposal -> approved
 * proposal -> QuiviCraft. Shifts QuiviCraft and every group after it
 * down by one sort_order to make room. Matched by label, idempotent.
 */
class AddDraftCaseMenuItem extends Migration
{
    private const SHIFT_FROM_LABEL = 'QuiviCraft';

    public function up()
    {
        $exists = DB::table('menu_items')
            ->where('type', 'group')
            ->where('label', 'Draft Case')
            ->whereNull('parent_id')
            ->exists();

        if ($exists) {
            return;
        }

        $meetingGroupSortOrder = DB::table('menu_items')
            ->where('type', 'group')
            ->where('label', 'Meeting')
            ->whereNull('parent_id')
            ->value('sort_order');

        if (is_null($meetingGroupSortOrder)) {
            return;
        }

        $newSortOrder = $meetingGroupSortOrder + 1;

        // Make room: bump every top-level group at or after the new slot.
        DB::table('menu_items')
            ->whereNull('parent_id')
            ->where('sort_order', '>=', $newSortOrder)
            ->increment('sort_order');

        $groupId = DB::table('menu_items')->insertGetId([
            'parent_id' => null,
            'type' => 'group',
            'label' => 'Draft Case',
            'icon' => 'fas fa-file-signature',
            'sort_order' => $newSortOrder,
            'divider_before' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $draftCaseHeaderId = DB::table('menu_items')->insertGetId([
            'parent_id' => $groupId,
            'type' => 'header',
            'label' => 'Draft Case',
            'sort_order' => 0,
            'divider_before' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('menu_items')->insert([
            [
                'parent_id' => $draftCaseHeaderId,
                'type' => 'link',
                'label' => 'Draft Case List',
                'route' => '/draft-case',
                'sort_order' => 0,
                'divider_before' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'parent_id' => $draftCaseHeaderId,
                'type' => 'link',
                'label' => 'Create Draft Case',
                'route' => '/draft-case/create',
                'sort_order' => 1,
                'divider_before' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $buildProposalHeaderId = DB::table('menu_items')->insertGetId([
            'parent_id' => $groupId,
            'type' => 'header',
            'label' => 'Build Proposal',
            'sort_order' => 1,
            'divider_before' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('menu_items')->insert([
            [
                'parent_id' => $buildProposalHeaderId,
                'type' => 'link',
                'label' => 'Build Proposal List',
                'route' => '/build-proposal',
                'sort_order' => 0,
                'divider_before' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'parent_id' => $buildProposalHeaderId,
                'type' => 'link',
                'label' => 'Create Build Proposal',
                'route' => '/build-proposal/create',
                'sort_order' => 1,
                'divider_before' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down()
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
}
