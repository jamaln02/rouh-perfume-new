<?php

use App\Models\CustomerOrder;
use App\Models\EssentialOil;
use App\Models\AlcoholInventory;
use App\Models\PackagingInventory;

// Clean up test orders
$orders = CustomerOrder::where('customer_phone', '0933123456')->get();
foreach ($orders as $order) {
    $order->items()->delete();
    if ($order->productionRecord) {
        $order->productionRecord->delete();
    }
    $order->delete();
}
echo "Deleted " . count($orders) . " test order(s)\n";

// Reset stock to baseline
EssentialOil::where('name', 'Rose Oil')->update(['current_stock_grams' => 5000]);
AlcoholInventory::first()->update(['current_stock_ml' => 50000]);
PackagingInventory::where('type', 'bottle')->where('size_ml', '10ml')->update(['current_stock' => 500]);
PackagingInventory::where('type', 'box')->where('name', 'Small Box')->update(['current_stock' => 500]);
PackagingInventory::where('type', 'bag')->update(['current_stock' => 1000]);
echo "Stock reset to baseline\n";
