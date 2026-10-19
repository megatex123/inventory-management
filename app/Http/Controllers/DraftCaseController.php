<?php

namespace App\Http\Controllers;

use App\Models\DraftCase;
use App\Models\UatMeeting;
use App\Support\BusinessId;
use Illuminate\Http\Request;

class DraftCaseController extends Controller
{
    public function index(Request $request)
    {
        $query = DraftCase::with('uatMeeting.meeting.customer');

        if ($request->filled('uat_meeting_id')) {
            $query->where('uat_meeting_id', $request->uat_meeting_id);
        }
        if ($request->filled('meeting_id')) {
            // Draft Case links to a UatMeeting, not a Meeting directly --
            // this lets the Consultation list's "Draft Case" quick-link
            // find draft cases belonging to this consultation's UAT(s).
            $meetingId = $request->meeting_id;
            $query->whereHas('uatMeeting', function ($q) use ($meetingId) {
                $q->where('meeting_id', $meetingId);
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json($query->latest()->paginate($request->input('per_page', 15)));
    }

    public function store(Request $request)
    {
        $request->validate([
            'uat_meeting_id' => 'required|exists:uat_meeting,id',
            'notes' => 'nullable|string',
        ]);

        // A Draft Case only makes sense once the customer has signed off on
        // the UAT requirements -- creating one against a pending/rejected
        // UAT Meeting would draft a case nobody's agreed to build yet.
        $uatMeeting = UatMeeting::findOrFail($request->uat_meeting_id);
        if ($uatMeeting->customer_approval !== 'approved') {
            return response()->json([
                'message' => 'This UAT Meeting has not been approved by the customer yet.',
            ], 422);
        }

        $draftCase = DraftCase::create([
            'draft_case_id' => BusinessId::next('draft_cases', 'draft_case_id', 'DC-', 4),
            'uat_meeting_id' => $request->uat_meeting_id,
            'status' => 'draft',
            'notes' => $request->notes,
        ]);

        return response()->json($draftCase, 201);
    }

    public function show($id)
    {
        return response()->json(DraftCase::with('uatMeeting.meeting.customer', 'buildProposals')->findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'status' => 'nullable|in:draft,proposed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $draftCase = DraftCase::findOrFail($id);
        $draftCase->update($request->only('status', 'notes'));

        return response()->json($draftCase);
    }

    public function destroy($id)
    {
        DraftCase::findOrFail($id)->delete();

        return response()->json(['message' => 'Draft case deleted successfully']);
    }
}
