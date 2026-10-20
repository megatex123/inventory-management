<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Renames the "Meeting" sub-header/links (requirement-details capture,
 * under the "Meeting" top-level group alongside Consultation/UAT) to
 * "Guideline" -- matches the Consultation Details page's new "Guideline"
 * tab label. Top-level "Meeting" group label is untouched.
 */
class RenameMeetingSubmenuToGuideline extends Migration
{
    public function up()
    {
        $meetingGroupId = DB::table('menu_items')
            ->where('type', 'group')
            ->where('label', 'Meeting')
            ->whereNull('parent_id')
            ->value('id');

        if (!$meetingGroupId) {
            return;
        }

        DB::table('menu_items')
            ->where('parent_id', $meetingGroupId)
            ->where('type', 'header')
            ->where('label', 'Meeting')
            ->update(['label' => 'Guideline']);

        $headerId = DB::table('menu_items')
            ->where('parent_id', $meetingGroupId)
            ->where('type', 'header')
            ->where('label', 'Guideline')
            ->value('id');

        if ($headerId) {
            DB::table('menu_items')->where('parent_id', $headerId)->where('route', '/meeting-details')->update(['label' => 'Guideline List']);
            DB::table('menu_items')->where('parent_id', $headerId)->where('route', '/meeting-details/create')->update(['label' => 'Create Guideline']);
        }
    }

    public function down()
    {
        $meetingGroupId = DB::table('menu_items')
            ->where('type', 'group')
            ->where('label', 'Meeting')
            ->whereNull('parent_id')
            ->value('id');

        if (!$meetingGroupId) {
            return;
        }

        DB::table('menu_items')
            ->where('parent_id', $meetingGroupId)
            ->where('type', 'header')
            ->where('label', 'Guideline')
            ->update(['label' => 'Meeting']);

        $headerId = DB::table('menu_items')
            ->where('parent_id', $meetingGroupId)
            ->where('type', 'header')
            ->where('label', 'Meeting')
            ->value('id');

        if ($headerId) {
            DB::table('menu_items')->where('parent_id', $headerId)->where('route', '/meeting-details')->update(['label' => 'Meeting List']);
            DB::table('menu_items')->where('parent_id', $headerId)->where('route', '/meeting-details/create')->update(['label' => 'Create Meeting']);
        }
    }
}
