<?php

namespace App\Http\Controllers;

use App\Models\BuildProposal;
use App\Models\DraftCase;
use App\Support\BusinessId;
use Illuminate\Http\Request;

class BuildProposalController extends Controller
{
    public function index(Request $request)
    {
        $query = BuildProposal::with('draftCase.uatMeeting.meeting.customer', 'orders');

        if ($request->filled('draft_case_id')) {
            $query->where('draft_case_id', $request->draft_case_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json($query->latest()->paginate($request->input('per_page', 15)));
    }

    public function store(Request $request)
    {
        $request->validate([
            'draft_case_id' => 'required|exists:draft_cases,id',
            'valid_date' => 'nullable|date',
            'build' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
        ]);

        $buildProposal = BuildProposal::create([
            'build_proposal_id' => BusinessId::next('build_proposals', 'build_proposal_id', 'BP-', 4),
            'draft_case_id' => $request->draft_case_id,
            'status' => 'pending',
            'valid_date' => $request->valid_date,
            'build' => $request->build,
            'price' => $request->price,
        ]);

        DraftCase::where('id', $request->draft_case_id)->update(['status' => 'proposed']);

        return response()->json($buildProposal, 201);
    }

    public function show($id)
    {
        return response()->json(BuildProposal::with('draftCase.uatMeeting.meeting.customer', 'orders')->findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'valid_date' => 'nullable|date',
            'build' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
        ]);

        $buildProposal = BuildProposal::findOrFail($id);
        $buildProposal->update($request->only('valid_date', 'build', 'price'));

        return response()->json($buildProposal);
    }

    /**
     * Approve or reject a proposal -- the "QuiviCraft Approval" gate that
     * sits before an order is staged in POS. Does not create an Order
     * itself; POS reads an approved proposal's build_proposal_id when
     * staff start the cart for it (Order.build_proposal_id).
     */
    public function updateApprove(Request $request, $id)
    {
        $request->validate([
            'approve' => 'required|boolean',
        ]);

        $buildProposal = BuildProposal::findOrFail($id);
        $buildProposal->update([
            'status' => $request->approve ? 'approved' : 'rejected',
            'approved_at' => $request->approve ? now() : null,
        ]);

        return response()->json($buildProposal);
    }

    public function destroy($id)
    {
        BuildProposal::findOrFail($id)->delete();

        return response()->json(['message' => 'Build proposal deleted successfully']);
    }
}
