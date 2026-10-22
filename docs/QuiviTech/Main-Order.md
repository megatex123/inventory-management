---
tags: [module, inventory, procurement]
---

# Main Order

Procurement-side hub entity, mirroring the [[Customer-Onboarding|Consultation/Guideline/UAT]] pattern but for supplier purchases. Added 2026-10-22.

## Model

- **`SupplierOrder`** (table `supplier_orders`) — `supplier_order_id` (business code, `QV-SORD-000001` style via `BusinessId::next()`), `invoice_id`, `supplier_id` (belongsTo `Suppliers`), `order_date`, `cost_overall`. Soft-deletes.

## Tabs

The view page (`/supplier-orders/view/{id}`) shows a shared `SupplierOrderTabs.vue` component (same pattern as `OrderModuleTabs`/`ConsultationTabs`) with 3 tabs:

- **Supplier Order** — the order's own detail view.
- **Inventory** — `/master-sku?supplier_id=X`, filtered to that order's supplier.
- **Movement** — `/inventory-movements?supplier_id=X`, filtered via a new `whereHas('masterSku', ...)` filter on `InventoryMovementController::index()`.

Not scoped by a direct FK to the order — scoped by matching `master_sku.supplier_id` to the order's supplier, since neither `master_sku` nor `inv_move` link to a specific purchase order.

## Stock tracking (new on `MasterSku`)

Added `current_stock`, `min_stock`, `max_stock` (all nullable int) to `master_sku`. Create/edit forms take a "new stock" quantity:
- `current_stock += new_stock`
- `max_stock = current_stock` (recomputed each time stock is added)
- `min_stock = ceil(max_stock / 4)` — the low-stock alert threshold

See [[Inventory-Movement]] for `MasterSku`'s other fields and `InvMove`'s ledger behavior (unchanged by this work, aside from the new `supplier_id` filter).

## Destination additions

Seeded 2 new `destination` rows — `I_QVCA` (care) and `GENERAL` — joining the existing `IE_QVSE`/`I_QVTD`/`I_QVMR`, so the Movement tab's existing destination dropdown covers all 5 "inventory type" categories (merch/serve/care/thread/general).

## Sidebar

New top-level `menu_items` group "Main Order", inserted right after "Inventory" (between it and QuiviMerch). List + Create links only — no dedicated Inventory/Movement links, since those are reached via the tabs.

## Related
- [[General]]
- [[Inventory-Movement]] — `MasterSku`/`InvMove`/`Destination` detail
- [[Customer-Onboarding]] — the Consultation/Guideline/UAT pattern this mirrors
- [[Domain-Models]] / [[API-Routes]] — not yet updated with this module's entries (do so on the next pass through those notes)
