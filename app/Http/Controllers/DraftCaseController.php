<?php

namespace App\Http\Controllers;

use App\Models\DraftCase;
use App\Support\BusinessId;
use Illuminate\Http\Request;

class DraftCaseController extends Controller
{
    public function index(Request $request)
    {
        $query = DraftCase::with('meeting.customer');

        if ($request->filled('meeting_id')) {
            $query->where('meeting_id', $request->meeting_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json($query->latest()->paginate($request->input('per_page', 15)));
    }

    public function store(Request $request)
    {
        $request->validate([
            'meeting_id' => 'required|exists:meetings,id',
            'notes' => 'nullable|string',
        ]);

        $draftCase = DraftCase::create([
            'draft_case_id' => BusinessId::next('draft_cases', 'draft_case_id', 'DC-', 4),
            'meeting_id' => $request->meeting_id,
            'status' => 'draft',
            'notes' => $request->notes,
        ]);

        return response()->json($draftCase, 201);
    }

    public function show($id)
    {
        return response()->json(DraftCase::with('meeting.customer', 'buildProposals')->findOrFail($id));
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
