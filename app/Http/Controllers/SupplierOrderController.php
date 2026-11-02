<?php

namespace App\Http\Controllers;

use App\Models\SupplierOrder;
use App\Models\Suppliers;
use App\Support\BusinessId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SupplierOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = SupplierOrder::with('supplier')->orderByDesc('id');
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        return response()->json($query->paginate(15));
    }

    public function all(Request $request)
    {
        $query = SupplierOrder::with('supplier')->orderByDesc('id');
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        return response()->json($query->get());
    }

    public function show($id)
    {
        $order = SupplierOrder::with('supplier')->find($id);

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Main Order not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $order]);
    }

    public function edit($id)
    {
        $order = SupplierOrder::with('supplier')->find($id);

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Main Order not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'supplier_order' => $order,
                'suppliers' => Suppliers::orderBy('name')->get(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'invoice_id' => 'nullable|string|max:100',
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'cost_overall' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        $order = SupplierOrder::create([
            'supplier_order_id' => BusinessId::next('supplier_orders', 'supplier_order_id', 'QV-SORD-', 6),
            'invoice_id' => $request->invoice_id,
            'supplier_id' => $request->supplier_id,
            'order_date' => $request->order_date,
            'cost_overall' => $request->cost_overall,
        ]);

        \App\Models\FinanceLog::record(
            'supplier_purchase',
            'supplier_order',
            $order->id,
            'Supplier order ' . $order->supplier_order_id . ' (' . ($order->load('supplier')->supplier->name ?? 'supplier') . ')',
            'out',
            (float) $order->cost_overall
        );

        return response()->json([
            'success' => true,
            'message' => 'Main Order created successfully',
            'data' => $order->load('supplier'),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $order = SupplierOrder::find($id);

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Main Order not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'invoice_id' => 'nullable|string|max:100',
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'cost_overall' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        $order->update($request->only(['invoice_id', 'supplier_id', 'order_date', 'cost_overall']));

        return response()->json([
            'success' => true,
            'message' => 'Main Order updated successfully',
            'data' => $order->fresh()->load('supplier'),
        ]);
    }

    public function destroy($id)
    {
        $order = SupplierOrder::find($id);

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Main Order not found'], 404);
        }

        $order->delete();

        return response()->json(['success' => true, 'message' => 'Main Order deleted successfully']);
    }
}
