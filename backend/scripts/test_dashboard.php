<?php

use App\Http\Controllers\InventoryController;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\Customer;
use Illuminate\Http\Request;

echo "=== DASHBOARD DATE FIX TEST ===\n";

$controller = new InventoryController();

// Create a customer
$customer = Customer::where('phone', '0999000002')->first();
if (!$customer) {
    $customer = new Customer();
    $customer->name = 'Dash Test Customer';
    $customer->phone = '0999000002';
    $customer->save();
}

// Create a sale today
$saleReq = Request::create('/api/admin/inventory/sales', 'POST', [
    'product_name' => 'Dash Test Perfume',
    'size_type' => '30ml',
    'quantity' => 1,
    'unit_price' => 50000,
    'total_price' => 50000,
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
echo "  + Sale created id={$sale['id']} total={$sale['total_price']}\n";

// Create an expense today
$expReq = Request::create('/api/admin/inventory/expenses', 'POST', [
    'category' => 'utilities',
    'description' => 'Electricity bill',
    'amount' => 30000,
    'currency' => 'SYP',
    'expense_date' => date('Y-m-d'),
    'payment_method' => 'cash',
]);
$expRes = $controller->storeExpense($expReq);
$exp = json_decode($expRes->getContent(), true);
echo "  + Expense created id={$exp['id']} amount={$exp['amount']}\n";

// Get financial dashboard
$dashRes = $controller->getFinancialDashboard();
$dash = json_decode($dashRes->getContent(), true);

echo "\n=== FINANCIAL DASHBOARD (after date fix) ===\n";
echo "  Date range: {$dash['date_range']['start_date']} to {$dash['date_range']['end_date']}\n";
echo "  Monthly revenue: {$dash['monthlyRevenue']}\n";
echo "  Monthly expenses: {$dash['monthlyExpenses']}\n";
echo "  Monthly profit: {$dash['monthlyProfit']}\n";
echo "  Cash balance: {$dash['totalCashBalance']}\n";

$revenueOk = $dash['monthlyRevenue'] >= 50000;
$expenseOk = $dash['monthlyExpenses'] >= 30000;
echo "\n  Revenue includes today's sale: " . ($revenueOk ? "✅" : "❌") . "\n";
echo "  Expenses include today's expense: " . ($expenseOk ? "✅" : "❌") . "\n";

if ($revenueOk && $expenseOk) {
    echo "\n✅ DATE FIX WORKS CORRECTLY\n";
} else {
    echo "\n❌ DATE FIX DOES NOT WORK\n";
}

echo "\n=== DASHBOARD TEST COMPLETE ===\n";
