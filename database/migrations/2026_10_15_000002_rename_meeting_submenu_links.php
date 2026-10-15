<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Renames the link labels under the Meeting sidebar group's three
 * sub-headers (Consultation/Meeting/UAT, renamed in the prior migration)
 * to match: "Consultation List"/"Create Consultation",
 * "Meeting List"/"Create Meeting", "UAT List"/"Create UAT". Matched by
 * route, not label text or id, since labels are what's changing.
 */
class RenameMeetingSubmenuLinks extends Migration
{
    private const RENAMES = [
        '/meeting' => 'Consultation List',
        '/meeting/create' => 'Create Consultation',
        '/meeting-details' => 'Meeting List',
        '/meeting-details/create' => 'Create Meeting',
        '/uat-meeting' => 'UAT List',
        '/uat-meeting/create' => 'Create UAT',
    ];

    private const PREVIOUS = [
        '/meeting' => 'Meeting List',
        '/meeting/create' => 'Create Meeting',
        '/meeting-details' => 'Require Meeting List',
        '/meeting-details/create' => 'Create Require Meeting',
        '/uat-meeting' => 'UAT Meeting List',
        '/uat-meeting/create' => 'Create UAT Meeting',
    ];

    public function up()
    {
        foreach (self::RENAMES as $route => $newLabel) {
            DB::table('menu_items')
                ->where('type', 'link')
                ->where('route', $route)
                ->update(['label' => $newLabel]);
        }
    }

    public function down()
    {
        foreach (self::PREVIOUS as $route => $oldLabel) {
            DB::table('menu_items')
                ->where('type', 'link')
                ->where('route', $route)
                ->update(['label' => $oldLabel]);
        }
    }
}
