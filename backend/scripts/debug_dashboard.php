<?php

use App\Models\Sale;
use App\Models\Expense;

echo "=== DASHBOARD DEBUG ===\n";

$startDate = date('Y-m-01');
$endDate = date('Y-m-d');
echo "Start: $startDate, End: $endDate\n\n";

$sales = Sale::all();
echo "Total sales: " . count($sales) . "\n";
foreach ($sales as $sale) {
    echo "  Sale id={$sale->id} date={$sale->sale_date} total={$sale->total_price_syp}\n";
}

$monthlyRevenue = Sale::whereBetween('sale_date', [$startDate, $endDate])->sum('total_price_syp');
echo "Monthly revenue (whereBetween): $monthlyRevenue\n";

$expenses = Expense::all();
echo "Total expenses: " . count($expenses) . "\n";
foreach ($expenses as $expense) {
    echo "  Expense id={$expense->id} date={$expense->expense_date} amount={$expense->amount_syp}\n";
}

$monthlyExpenses = Expense::whereBetween('expense_date', [$startDate, $endDate])->sum('amount_syp');
echo "Monthly expenses (whereBetween): $monthlyExpenses\n";

// Check raw date strings
echo "\nRaw sale dates:\n";
foreach (DB::table('sales')->pluck('sale_date') as $d) {
    echo "  '$d'\n";
}
echo "Raw expense dates:\n";
foreach (DB::table('expenses')->pluck('expense_date') as $d) {
    echo "  '$d'\n";
}
