<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Corrects Draft Case's source record: it should branch off a UAT Meeting
 * (the build-spec capture), not the bare Meeting/Consultation -- a Draft
 * Case only makes sense once the UAT requirements are in hand. Safe
 * destructive swap since draft_cases has 0 live rows (new, unreleased
 * table). draft_cases.meeting_id -> draft_cases.uat_meeting_id.
 */
class ChangeDraftCasesToReferenceUatMeeting extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('draft_cases')) {
            return;
        }

        Schema::table('draft_cases', function (Blueprint $table) {
            if (Schema::hasColumn('draft_cases', 'meeting_id')) {
                $table->dropForeign(['meeting_id']);
                $table->dropColumn('meeting_id');
            }
            if (!Schema::hasColumn('draft_cases', 'uat_meeting_id')) {
                $table->foreignId('uat_meeting_id')
                      ->after('draft_case_id')
                      ->constrained('uat_meeting')
                      ->onDelete('cascade');
            }
        });
    }

    public function down()
    {
        Schema::table('draft_cases', function (Blueprint $table) {
            if (Schema::hasColumn('draft_cases', 'uat_meeting_id')) {
                $table->dropForeign(['uat_meeting_id']);
                $table->dropColumn('uat_meeting_id');
            }
            if (!Schema::hasColumn('draft_cases', 'meeting_id')) {
                $table->foreignId('meeting_id')
                      ->after('draft_case_id')
                      ->constrained('meetings')
                      ->onDelete('cascade');
            }
        });
    }
}
