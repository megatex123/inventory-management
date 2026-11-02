<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltersSortsAndPaginates;
use App\Models\InvMerch;
use App\Models\InvMove;
use App\Models\InvThread;
use App\Models\MasterSku;
use App\Models\MasterSkuStock;
use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class InventoryMovementController extends Controller
{
    use FiltersSortsAndPaginates;

    public function index(Request $request)
    {
        $query = InvMove::with(['masterSku', 'destination', 'order']);

        $this->applyEqualsFilter($query, $request, 'destination_id', 'destination_id');
        $this->applyEqualsFilter($query, $request, 'master_sku_id', 'master_sku_id');
        $this->applyEqualsFilter($query, $request, 'order_id', 'order_id');
        $this->applyEqualsFilter($query, $request, 'type', 'type');

        $supplierId = $request->input('supplier_id');
        if (is_scalar($supplierId) && $supplierId !== '') {
            $query->whereHas('masterSku', function ($q) use ($supplierId) {
                $q->where('supplier_id', $supplierId);
            });
        }

        $dateFrom = $request->input('date_from');
        if (is_scalar($dateFrom) && $dateFrom !== '') {
            $query->whereDate('date', '>=', $dateFrom);
        }

        $dateTo = $request->input('date_to');
        if (is_scalar($dateTo) && $dateTo !== '') {
            $query->whereDate('date', '<=', $dateTo);
        }

        $search = $request->input('search');
        if (is_scalar($search) && $search !== '') {
            $escaped = addcslashes((string) $search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('movement_id', 'LIKE', '%' . $escaped . '%')
                    ->orWhere('item_name', 'LIKE', '%' . $escaped . '%')
                    ->orWhereHas('masterSku', function ($q2) use ($escaped) {
                        $q2->where('sku_code', 'LIKE', '%' . $escaped . '%');
                    })
                    ->orWhereHas('destination', function ($q2) use ($escaped) {
                        $q2->where('description', 'LIKE', '%' . $escaped . '%');
                    })
                    ->orWhereHas('order', function ($q2) use ($escaped) {
                        $q2->where('order_id', 'LIKE', '%' . $escaped . '%');
                    });
            });
        }

        $this->resolveSortAndApply($query, $request, ['movement_id', 'date', 'type', 'quantity', 'unit_cost'], 'date', 'id', [], 'desc');

        $perPage = $this->resolvePerPage($request, 15);
        $results = $query->paginate($perPage);

        return $this->paginatedResponse($results);
    }

    public function show($id)
    {
        $movement = InvMove::with(['masterSku', 'destination', 'order'])->find($id);

        if (!$movement) {
            return response()->json(['success' => false, 'message' => 'Movement not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $movement]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'sku_code' => 'required|string|max:50',
            'item_name' => 'nullable|string|max:191',
            'destination' => 'required|string|max:255',
            'type' => 'nullable|string|max:50',
            'quantity' => 'required|integer|min:0',
            'unit_cost' => 'required|numeric|min:0',
            'order_id' => 'nullable|exists:order,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();

        try {
            $masterSku = $this->findOrCreateMasterSku($request->sku_code, $request->item_name);
            $destination = $this->findOrCreateDestination($request->destination);

            $movement = InvMove::create([
                'movement_id' => $this->nextMovementId(),
                'date' => Carbon::parse($request->date),
                'master_sku_id' => $masterSku->id,
                'destination_id' => $destination->id,
                'order_id' => $request->order_id ?: null,
                'item_name' => $request->item_name ?: $masterSku->product_name,
                'type' => $request->type ?: 'Inventory',
                'quantity' => $request->quantity,
                'unit_cost' => $request->unit_cost,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movement created successfully',
                'data' => $movement->load(['masterSku', 'destination', 'order']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to create movement',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $movement = InvMove::find($id);

        if (!$movement) {
            return response()->json(['success' => false, 'message' => 'Movement not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'sku_code' => 'required|string|max:50',
            'item_name' => 'nullable|string|max:191',
            'destination' => 'required|string|max:255',
            'type' => 'nullable|string|max:50',
            'quantity' => 'required|integer|min:0',
            'unit_cost' => 'required|numeric|min:0',
            'order_id' => 'nullable|exists:order,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();

        try {
            $masterSku = $this->findOrCreateMasterSku($request->sku_code, $request->item_name);
            $destination = $this->findOrCreateDestination($request->destination);

            $movement->update([
                'date' => Carbon::parse($request->date),
                'master_sku_id' => $masterSku->id,
                'destination_id' => $destination->id,
                'order_id' => $request->order_id ?: null,
                'item_name' => $request->item_name ?: $masterSku->product_name,
                'type' => $request->type ?: 'Inventory',
                'quantity' => $request->quantity,
                'unit_cost' => $request->unit_cost,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movement updated successfully',
                'data' => $movement->fresh()->load(['masterSku', 'destination', 'order']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to update movement',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    public function destroy($id)
    {
        $movement = InvMove::find($id);

        if (!$movement) {
            return response()->json(['success' => false, 'message' => 'Movement not found'], 404);
        }

        $movement->delete();

        return response()->json(['success' => true, 'message' => 'Movement deleted successfully']);
    }

    /**
     * The quantity-pool inventories a transfer can move stock between.
     * InvCare is deliberately excluded -- each row there is one serialized
     * unit, not a quantity counter, so "transfer N units" doesn't apply to
     * it the way it does to InvMerch/InvThread.
     */
    private const TRANSFERABLE_TYPES = [
        'InvMerch' => InvMerch::class,
        'InvThread' => InvThread::class,
    ];

    /**
     * Move stock between two InvMerch/InvThread pool rows, recording one
     * inv_move ledger row via the From/To pool columns this migration
     * added -- the gap flagged against the Stock Movement ERD, where the
     * old ledger could only log in/out against a single destination.
     */
    public function transfer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from_inventory_type' => 'required|in:' . implode(',', array_keys(self::TRANSFERABLE_TYPES)),
            'from_inventory_id' => 'required|integer',
            'to_inventory_type' => 'required|in:' . implode(',', array_keys(self::TRANSFERABLE_TYPES)),
            'to_inventory_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        $fromModelClass = self::TRANSFERABLE_TYPES[$request->from_inventory_type];
        $toModelClass = self::TRANSFERABLE_TYPES[$request->to_inventory_type];

        DB::beginTransaction();

        try {
            $fromPool = $fromModelClass::findOrFail($request->from_inventory_id);
            $toPool = $toModelClass::findOrFail($request->to_inventory_id);

            if ($fromPool->current_stock < $request->quantity) {
                throw new \Exception("Insufficient stock in source pool: has {$fromPool->current_stock}, requested {$request->quantity}");
            }

            $fromPool->decrement('current_stock', $request->quantity);
            $toPool->increment('current_stock', $request->quantity);

            $masterSku = $fromPool->masterSku;
            $destination = $this->findOrCreateDestination('Internal Transfer');

            $movement = InvMove::create([
                'movement_id' => $this->nextMovementId(),
                'date' => Carbon::now(),
                'master_sku_id' => $masterSku ? $masterSku->id : null,
                'destination_id' => $destination->id,
                'item_name' => $fromPool->item_name,
                'type' => 'Transfer',
                'movement_type' => 'transfer',
                'from_inventory_type' => $request->from_inventory_type,
                'from_inventory_id' => $fromPool->id,
                'to_inventory_type' => $request->to_inventory_type,
                'to_inventory_id' => $toPool->id,
                'quantity' => $request->quantity,
                'unit_cost' => $fromPool->unit_cost,
                'notes' => $request->notes,
                'increase_decrease' => 'decrease',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => [
                    'movement' => $movement,
                    'from_pool' => $fromPool->fresh(),
                    'to_pool' => $toPool->fresh(),
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Transfer a master_sku's stock between two Destination inventory types
     * (I_QVMR/IE_QVSE/I_QVCA/I_QVTD/GENERAL/I_QVCRF) -- separate from
     * transfer() above, which moves between InvMerch/InvThread pool rows.
     * Per-destination balances live in master_sku_stocks, independent of
     * master_sku.current_stock (the global "total received" counter).
     */
    public function skuTransfer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'master_sku_id' => 'required|exists:master_sku,id',
            'from_destination_id' => 'required|exists:destination,id',
            'to_destination_id' => 'required|exists:destination,id|different:from_destination_id',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $masterSku = MasterSku::findOrFail($request->master_sku_id);

            $fromStock = MasterSkuStock::firstOrCreate(
                ['master_sku_id' => $masterSku->id, 'destination_id' => $request->from_destination_id],
                ['current_stock' => 0]
            );
            $toStock = MasterSkuStock::firstOrCreate(
                ['master_sku_id' => $masterSku->id, 'destination_id' => $request->to_destination_id],
                ['current_stock' => 0]
            );

            if ($fromStock->current_stock < $request->quantity) {
                throw new \Exception("Insufficient stock at source destination: has {$fromStock->current_stock}, requested {$request->quantity}");
            }

            $fromStock->decrement('current_stock', $request->quantity);
            $toStock->increment('current_stock', $request->quantity);

            $movement = InvMove::create([
                'movement_id' => $this->nextMovementId(),
                'date' => Carbon::now(),
                'master_sku_id' => $masterSku->id,
                'destination_id' => $request->to_destination_id,
                'item_name' => $masterSku->product_name,
                'type' => 'Transfer',
                'movement_type' => 'transfer',
                'from_inventory_type' => 'destination',
                'from_inventory_id' => $request->from_destination_id,
                'to_inventory_type' => 'destination',
                'to_inventory_id' => $request->to_destination_id,
                'quantity' => $request->quantity,
                'unit_cost' => $masterSku->cost,
                'increase_decrease' => 'decrease',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => [
                    'movement' => $movement,
                    'from_stock' => $fromStock->fresh(),
                    'to_stock' => $toStock->fresh(),
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * A master_sku's stock broken down by destination, including
     * destinations with 0 stock (never-transferred-into), for the Stock
     * Movement page's "current destination" picker.
     */
    public function skuStockByDestination($masterSkuId)
    {
        $masterSku = MasterSku::find($masterSkuId);
        if (!$masterSku) {
            return response()->json(['success' => false, 'message' => 'Master SKU not found'], 404);
        }

        $existing = MasterSkuStock::where('master_sku_id', $masterSkuId)->get()->keyBy('destination_id');
        $destinations = Destination::orderBy('description')->get();

        $data = $destinations->map(function ($destination) use ($existing) {
            $stock = $existing->get($destination->id);
            return [
                'destination_id' => $destination->id,
                'destination' => $destination->description,
                'current_stock' => $stock ? $stock->current_stock : 0,
            ];
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function statistics()
    {
        $total = InvMove::count();
        $totalQty = (int) InvMove::sum('quantity');
        $totalValue = (float) InvMove::selectRaw('SUM(quantity * unit_cost) as value')->value('value');

        $byType = InvMove::select('type')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('type')
            ->get()
            ->pluck('count', 'type');

        $byDestination = InvMove::join('destination', 'inv_move.destination_id', '=', 'destination.id')
            ->select('destination.description')
            ->selectRaw('COUNT(*) as count, SUM(inv_move.quantity) as total_quantity')
            ->groupBy('destination.description')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'total_movements' => $total,
                'total_quantity' => $totalQty,
                'total_value' => round($totalValue, 2),
                'by_type' => $byType,
                'by_destination' => $byDestination,
            ],
        ]);
    }

    /**
     * Look up a MasterSku by code, creating a minimal record if it doesn't
     * exist yet — lets the movement form work as a single "type the SKU"
     * entry point instead of requiring SKUs to be pre-registered elsewhere.
     */
    private function findOrCreateMasterSku($skuCode, $itemName)
    {
        $masterSku = MasterSku::where('sku_code', $skuCode)->first();

        if ($masterSku) {
            return $masterSku;
        }

        return MasterSku::create([
            'sku_code' => $skuCode,
            'product_name' => $itemName,
            'lkp_status_sku' => 1,
        ]);
    }

    /**
     * Look up a Destination by its code/description, creating it if new.
     */
    private function findOrCreateDestination($description)
    {
        $destination = Destination::where('description', $description)->first();

        if ($destination) {
            return $destination;
        }

        return Destination::create([
            'description' => $description,
            'status' => 1,
        ]);
    }

    /**
     * The movement_id unique index still applies to soft-deleted rows, so
     * basing the next number on the current (non-trashed) max id can collide
     * with a code a deleted row already used. Scan movement_id itself
     * (withTrashed) and bump past whatever the highest number actually is.
     */
    private function nextMovementId()
    {
        $prefix = 'MVMT-';

        $last = InvMove::withTrashed()
            ->where('movement_id', 'like', $prefix . '%')
            ->orderByRaw('CAST(SUBSTRING(movement_id, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
            ->first();

        $lastNumber = $last ? (int) substr($last->movement_id, strlen($prefix)) : 0;

        return $prefix . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
    }
}
