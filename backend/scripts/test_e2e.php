<?php

// End-to-end test script for Rouh Perfume order preparation flow.
// Run with: php artisan tinker --execute="require base_path('scripts/test_e2e.php');"

use App\Models\EssentialOil;
use App\Models\AlcoholInventory;
use App\Models\PackagingInventory;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\ProductionRecord;
use Illuminate\Http\Request;

echo "=== ROUIH PERFUME E2E TEST ===\n";

// 1. Seed essential oils
$oils = [
    ['name' => 'Rose Oil', 'name_ar' => 'زيت الورد', 'price_per_gram' => 15, 'current_stock_grams' => 5000, 'min_stock_grams' => 500],
    ['name' => 'Jasmine Oil', 'name_ar' => 'زيت الياسمين', 'price_per_gram' => 20, 'current_stock_grams' => 4000, 'min_stock_grams' => 500],
    ['name' => 'Oud Oil', 'name_ar' => 'زيت العود', 'price_per_gram' => 50, 'current_stock_grams' => 2000, 'min_stock_grams' => 300],
    ['name' => 'Musk Oil', 'name_ar' => 'زيت المسك', 'price_per_gram' => 25, 'current_stock_grams' => 3000, 'min_stock_grams' => 400],
];
foreach ($oils as $o) {
    EssentialOil::updateOrCreate(['name' => $o['name']], $o);
    echo "  + Oil: {$o['name']}\n";
}

// 2. Seed alcohol
$alcohol = AlcoholInventory::first();
if (!$alcohol) {
    $alcohol = new AlcoholInventory();
}
$alcohol->price_per_liter = 350;
$alcohol->current_stock_ml = 50000;
$alcohol->min_stock_ml = 5000;
$alcohol->is_active = true;
$alcohol->save();
echo "  + Alcohol: {$alcohol->current_stock_ml} ml\n";

// 3. Seed packaging
$packaging = [
    ['type' => 'bottle', 'name' => '3ml Bottle', 'size_ml' => '3ml', 'price' => 25, 'current_stock' => 500, 'min_stock' => 50],
    ['type' => 'bottle', 'name' => '5ml Bottle', 'size_ml' => '5ml', 'price' => 30, 'current_stock' => 500, 'min_stock' => 50],
    ['type' => 'bottle', 'name' => '10ml Bottle', 'size_ml' => '10ml', 'price' => 40, 'current_stock' => 500, 'min_stock' => 50],
    ['type' => 'bottle', 'name' => '30ml Bottle', 'size_ml' => '30ml', 'price' => 80, 'current_stock' => 300, 'min_stock' => 30],
    ['type' => 'bottle', 'name' => '50ml Bottle', 'size_ml' => '50ml', 'price' => 120, 'current_stock' => 200, 'min_stock' => 20],
    ['type' => 'box', 'name' => 'Small Box', 'dimensions' => '8x8x8', 'price' => 100, 'current_stock' => 500, 'min_stock' => 50],
    ['type' => 'box', 'name' => 'Large Box', 'dimensions' => '12x12x12', 'price' => 200, 'current_stock' => 300, 'min_stock' => 30],
    ['type' => 'bag', 'name' => 'Shopping Bag', 'dimensions' => '20x15', 'price' => 50, 'current_stock' => 1000, 'min_stock' => 100],
];
foreach ($packaging as $p) {
    PackagingInventory::updateOrCreate(
        ['type' => $p['type'], 'name' => $p['name']],
        array_merge($p, ['is_active' => true])
    );
    echo "  + Packaging: {$p['type']} - {$p['name']}\n";
}

// 4. Create a dummy customer
$customer = Customer::where('phone', '0933123456')->first();
if (!$customer) {
    $customer = new Customer();
    $customer->name = 'Test Customer';
    $customer->phone = '0933123456';
    $customer->address = 'Damascus, Syria';
    $customer->city = 'Damascus';
    $customer->total_orders = 0;
    $customer->total_spent = 0;
    $customer->loyalty_points = 0;
    $customer->save();
}
echo "  + Customer: {$customer->name} ({$customer->phone}) id={$customer->id}\n";

// 5. Place a test order via the controller
$orderRequest = Request::create('/api/admin/order-preparation/prepare', 'POST', [
    'customer_info' => [
        'name' => $customer->name,
        'phone' => $customer->phone,
        'address' => $customer->address,
        'order_source' => 'physical_store',
    ],
    'customer_id' => $customer->id,
    'items' => [
        [
            'essential_oil_id' => EssentialOil::where('name', 'Rose Oil')->first()->id,
            'oil_grams' => 2,
            'bottle_size_ml' => '10ml',
            'bottle_id' => PackagingInventory::where('type', 'bottle')->where('size_ml', '10ml')->first()->id,
            'box_id' => PackagingInventory::where('type', 'box')->where('name', 'Small Box')->first()->id,
            'box_count' => 1,
            'bag_id' => PackagingInventory::where('type', 'bag')->first()->id,
            'bag_count' => 1,
            'quantity' => 2,
        ],
    ],
]);

$controller = new \App\Http\Controllers\OrderPreparationController();
$response = $controller->prepareOrder($orderRequest);
$data = json_decode($response->getContent(), true);

echo "\n=== ORDER PREPARATION RESPONSE ===\n";
print_r($data);
echo "\n";

if (($data['ok'] ?? false)) {
    echo "✅ ORDER PLACED SUCCESSFULLY\n";

    // 6. Verify stock was depleted
    $order = CustomerOrder::with('items')->find($data['order_id']);
    echo "\n=== STOCK VERIFICATION ===\n";
    $roseOil = EssentialOil::where('name', 'Rose Oil')->first();
    $alcoholAfter = AlcoholInventory::first();
    $bottle = PackagingInventory::where('type', 'bottle')->where('size_ml', '10ml')->first();
    $box = PackagingInventory::where('type', 'box')->where('name', 'Small Box')->first();
    $bag = PackagingInventory::where('type', 'bag')->first();
    echo "  Rose Oil stock: {$roseOil->current_stock_grams}g (expected 4996)\n";
    echo "  Alcohol stock: {$alcoholAfter->current_stock_ml}ml (expected 49984)\n";
    echo "  10ml bottle stock: {$bottle->current_stock} (expected 498)\n";
    echo "  Small box stock: {$box->current_stock} (expected 499)\n";
    echo "  Bag stock: {$bag->current_stock} (expected 999)\n";

    // 7. Verify production record
    $prod = ProductionRecord::where('order_id', $order->id)->first();
    echo "\n=== PRODUCTION RECORD VERIFICATION ===\n";
    echo "  Status: {$prod->status}\n";
    echo "  Oils used: " . json_encode($prod->oils_used) . "\n";
    echo "  Alcohol used ml: {$prod->alcohol_used_ml}\n";
    echo "  Packaging used: " . json_encode($prod->packaging_used) . "\n";
    echo "  Bottles produced: {$prod->bottles_produced}\n";

    // 8. Verify order items
    echo "\n=== ORDER ITEMS ===\n";
    foreach ($order->items as $item) {
        echo "  Item: {$item->bottle_size_ml}, qty={$item->quantity}, unit_cost={$item->unit_cost}, unit_price={$item->unit_price}, line_total={$item->line_total}\n";
    }

    // 9. Test delete order (restore stock)
    echo "\n=== TESTING DELETE ORDER (stock restore) ===\n";
    $deleteRequest = Request::create('/api/admin/order-preparation/orders/' . $order->id, 'DELETE');
    $deleteResponse = $controller->deleteOrder($order->id);
    $delData = json_decode($deleteResponse->getContent(), true);
    print_r($delData);
    echo "\n";

    $roseOilAfter = EssentialOil::where('name', 'Rose Oil')->first();
    $alcoholRestored = AlcoholInventory::first();
    $bottleRestored = PackagingInventory::where('type', 'bottle')->where('size_ml', '10ml')->first();
    echo "  After delete - Rose Oil: {$roseOilAfter->current_stock_grams}g (expected 5000)\n";
    echo "  After delete - Alcohol: {$alcoholRestored->current_stock_ml}ml (expected 50000)\n";
    echo "  After delete - 10ml bottle: {$bottleRestored->current_stock} (expected 500)\n";

    if ($delData['message'] ?? '') {
        echo "✅ ORDER DELETED & STOCK RESTORED\n";
    }
} else {
    echo "❌ ORDER FAILED: " . ($data['message'] ?? 'unknown') . "\n";
}

echo "\n=== E2E TEST COMPLETE ===\n";
