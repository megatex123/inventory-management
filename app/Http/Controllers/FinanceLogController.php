<?php

namespace App\Http\Controllers;

use App\Models\FinanceLog;
use Illuminate\Http\Request;

class FinanceLogController extends Controller
{
    public function index(Request $request)
    {
        $query = FinanceLog::orderByDesc('id');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        return response()->json($query->paginate($request->get('per_page', 20)));
    }

    public function statistics()
    {
        $balance = (float) (FinanceLog::orderByDesc('id')->value('new_balance') ?? 0);
        $totalIn = (float) FinanceLog::where('direction', 'in')->sum('amount');
        $totalOut = (float) FinanceLog::where('direction', 'out')->sum('amount');

        return response()->json([
            'success' => true,
            'data' => [
                'balance' => $balance,
                'total_in' => $totalIn,
                'total_out' => $totalOut,
            ],
        ]);
    }
}
