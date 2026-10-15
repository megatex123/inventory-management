<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Renames the three sub-headers under the top-level "Meeting" sidebar
 * group to match the Consultation/Meeting/UAT terminology used in the
 * client's workflow diagrams:
 *   "Meeting Management"   -> "Consultation"
 *   "Requirement Meeting"  -> "Meeting"
 *   "UAT Meeting"          -> "UAT"
 * The top-level "Meeting" group label itself is untouched. Matched by
 * current label under the "Meeting" parent group, not hardcoded ids.
 */
class RenameMeetingSubmenuHeaders extends Migration
{
    private const RENAMES = [
        'Meeting Management' => 'Consultation',
        'Requirement Meeting' => 'Meeting',
        'UAT Meeting' => 'UAT',
    ];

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

        foreach (self::RENAMES as $oldLabel => $newLabel) {
            DB::table('menu_items')
                ->where('parent_id', $meetingGroupId)
                ->where('type', 'header')
                ->where('label', $oldLabel)
                ->update(['label' => $newLabel]);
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

        foreach (self::RENAMES as $oldLabel => $newLabel) {
            DB::table('menu_items')
                ->where('parent_id', $meetingGroupId)
                ->where('type', 'header')
                ->where('label', $newLabel)
                ->update(['label' => $oldLabel]);
        }
    }
}
