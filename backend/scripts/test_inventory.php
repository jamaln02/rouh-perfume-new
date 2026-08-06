<?php

use App\Http\Controllers\InventoryController;
use App\Models\RawMaterial;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\Customer;
use Illuminate\Http\Request;

echo "=== INVENTORY & FINANCIAL TEST ===\n";

$controller = new InventoryController();

// 1. Create a raw material
$matReq = Request::create('/api/admin/inventory/raw-materials', 'POST', [
    'name' => 'Test Rose Essence',
    'type' => 'perfume_oil',
    'unit' => 'grams',
    'current_stock' => 1000,
    'min_stock' => 100,
    'cost_per_unit' => 50,
    'currency' => 'SYP',
    'supplier' => 'Test Supplier',
]);
$matRes = $controller->storeRawMaterial($matReq);
$mat = json_decode($matRes->getContent(), true);
echo "  + Raw material created: id={$mat['id']} name={$mat['name']} stock={$mat['current_stock']}\n";

// 2. Record a purchase
$purReq = Request::create('/api/admin/inventory/purchases', 'POST', [
    'raw_material_id' => $mat['id'],
    'quantity' => 500,
    'cost_per_unit' => 40,
    'currency' => 'SYP',
    'purchase_date' => date('Y-m-d'),
]);
$purRes = $controller->storePurchase($purReq);
$pur = json_decode($purRes->getContent(), true);
echo "  + Purchase recorded: id={$pur['id']} qty={$pur['quantity']} total_cost_syp={$pur['total_cost_syp']}\n";

// Verify stock updated
$matAfter = RawMaterial::find($mat['id']);
echo "  + Material stock after purchase: {$matAfter->current_stock} (expected 1500)\n";
echo "  + Material avg cost: {$matAfter->cost_per_unit_syp} (expected ~46.67)\n";

// 3. Create a customer and record a sale
$customer = Customer::where('phone', '0999000001')->first();
if (!$customer) {
    $customer = new Customer();
    $customer->name = 'Inventory Test Customer';
    $customer->phone = '0999000001';
    $customer->save();
}

$saleReq = Request::create('/api/admin/inventory/sales', 'POST', [
    'product_name' => 'Test Rose Perfume',
    'size_type' => '50ml',
    'quantity' => 2,
    'unit_price' => 50000,
    'total_price' => 100000,
    'currency' => 'SYP',
    'sale_source' => 'physical_store',
    'customer_id' => $customer->id,
    'customer_name' => $customer->name,
    'customer_phone' => $customer->phone,
    'sale_date' => date('Y-m-d'),
    'payment_method' => 'cash',
]);
$saleRes = $controller->storeSale($saleReq);
$sale = json_decode($saleRes->getContent(), true);
echo "  + Sale recorded: id={$sale['id']} total_price={$sale['total_price']} total_price_syp={$sale['total_price_syp']}\n";

// 4. Record an expense
$expReq = Request::create('/api/admin/inventory/expenses', 'POST', [
    'category' => 'rent',
    'description' => 'Monthly rent',
    'amount' => 200000,
    'currency' => 'SYP',
    'expense_date' => date('Y-m-d'),
    'payment_method' => 'cash',
]);
$expRes = $controller->storeExpense($expReq);
$exp = json_decode($expRes->getContent(), true);
echo "  + Expense recorded: id={$exp['id']} amount={$exp['amount']} amount_syp={$exp['amount_syp']}\n";

// 5. Test financial dashboard
$dashReq = Request::create('/api/admin/inventory/financial-dashboard', 'GET');
$dashRes = $controller->getFinancialDashboard();
$dash = json_decode($dashRes->getContent(), true);
echo "\n=== FINANCIAL DASHBOARD ===\n";
echo "  Inventory value: {$dash['totalInventoryValue']}\n";
echo "  Cash balance: {$dash['totalCashBalance']}\n";
echo "  Monthly revenue: {$dash['monthlyRevenue']}\n";
echo "  Monthly expenses: {$dash['monthlyExpenses']}\n";
echo "  Monthly profit: {$dash['monthlyProfit']}\n";
echo "  Net financial position: {$dash['netFinancialPosition']}\n";

// Verify calculations
$revenueOk = ($dash['monthlyRevenue'] >= 100000);
$expenseOk = ($dash['monthlyExpenses'] >= 200000);
$invOk = ($dash['totalInventoryValue'] >= 0);
echo "\n  Revenue includes sale: " . ($revenueOk ? "✅" : "❌") . "\n";
echo "  Expenses include rent: " . ($expenseOk ? "✅" : "❌") . "\n";
echo "  Inventory value computed: " . ($invOk ? "✅" : "❌") . "\n";

// 6. Test delete sale restores customer stats
$delReq = Request::create('/api/admin/inventory/sales/' . $sale['id'], 'DELETE');
$delRes = $controller->deleteSale($sale['id']);
$del = json_decode($delRes->getContent(), true);
$customerAfter = Customer::find($customer->id);
echo "\n  + Sale deleted: {$del['message']}\n";
echo "  + Customer total_purchases after delete: {$customerAfter->total_purchases} (expected 0)\n";

echo "\n=== INVENTORY & FINANCIAL TEST COMPLETE ===\n";
