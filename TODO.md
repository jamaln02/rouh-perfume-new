# Rouh Perfume - Logic Fix TODO

## Order Preparation Core Flow
- [x] 1. Fix `deleteOrder` bug in OrderPreparationController - packaging restore loop overwrites `$item` variable
- [x] 2. Add alcohol stock validation before deduction in `prepareOrder`
- [x] 3. Populate `ProductionRecord` with actual oils/alcohol/packaging used

## Accounting / Financial
- [x] 4. Fix financial dashboard cash calculation in InventoryController (conflates profit with cash flow)
- [x] 5. Fix Opening Balance currency conversion in 3 models (always multiply by exchange_rate even for SYP)

## Accessibility / UI
- [x] 6. Wire Finished Goods page into App.tsx routes + AdminLayout menu
- [x] 7. Fix Finished Goods UUID handling (parseInt on string UUIDs)

## Additional Bugs Found & Fixed During E2E Testing
- [x] 8. Fix wrong Eloquent table names: EssentialOil (`essential_oil` → `essential_oils`), AlcoholInventory (`alcohol_inventories` → `alcohol_inventory`), PackagingInventory (`packaging_inventories` → `packaging_inventory`)
- [x] 9. Fix wrong FK in relationships: CustomerOrder, OrderItem, ProductionRecord use `order_id` instead of default `customer_order_id`
- [x] 10. Fix InventoryController storeSale/updateSale/deleteSale using non-existent customer columns (`total_purchases`, `total_spent_syp`, `last_purchase_date`) → correct columns (`total_orders`, `total_spent`, `loyalty_points`)
- [x] 11. Fix InventoryController prepareOrder same customer column bug
- [x] 12. Fix financial dashboard date boundary bug - end date excluded same-day datetime records (append `23:59:59`)
- [x] 13. Fix undefined array key warnings for optional purchase fields (supplier, invoice_number, notes)

## Verification
- [x] PHP syntax check passes for all modified backend files
- [x] TypeScript build passes (no type errors)
- [x] E2E order prep test passes (order placement, stock depletion, production record, stock restore on delete)
- [x] Inventory flow test passes (raw material, purchase, sale, expense creation)
- [x] Financial dashboard test passes (revenue & expenses include same-day records correctly)
- [x] Test data cleaned up

## Git / PR
- [x] Branch `blackboxai/logic-fixes` created and committed (ce08e74)
- [x] Branch pushed to origin
- [ ] Create PR via https://github.com/jamaln02/rouh-perfume-new/pull/new/blackboxai/logic-fixes (gh CLI not installed)
