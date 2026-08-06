<?php

namespace App\Http\Controllers;

use App\Models\EssentialOil;
use App\Models\AlcoholInventory;
use App\Models\PackagingInventory;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\OrderItem;
use App\Models\ProductionRecord;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrderPreparationController extends Controller
{
    public function getInventory(): JsonResponse
    {
        try {
            $essentialOils = EssentialOil::where('is_active', true)->orderBy('name')->get();
            $alcohol = AlcoholInventory::where('is_active', true)->first();
            $bottles = PackagingInventory::where('type', 'bottle')->where('is_active', true)->orderBy('size_ml')->get();
            $boxes = PackagingInventory::where('type', 'box')->where('is_active', true)->get();
            $bags = PackagingInventory::where('type', 'bag')->where('is_active', true)->get();

            return response()->json([
                'essential_oils' => $essentialOils,
                'alcohol' => $alcohol,
                'bottles' => $bottles,
                'boxes' => $boxes,
                'bags' => $bags,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getCustomers(): JsonResponse
    {
        try {
            $customers = Customer::orderBy('name')->get();
            return response()->json($customers);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getWebsiteOrders(): JsonResponse
    {
        try {
            // Try to get from the new customer_orders table first
            $orders = CustomerOrder::where('status', 'pending')
                ->orderBy('created_at', 'desc')
                ->get();
            return response()->json($orders);
        } catch (\Exception $e) {
            // Fallback to old orders table if it exists
            try {
                $orders = DB::table('orders')
                    ->where('status', 'pending')
                    ->orderBy('created_at', 'desc')
                    ->get();
                return response()->json($orders);
            } catch (\Exception $e2) {
                // If neither table exists, return empty array
                return response()->json([]);
            }
        }
    }

    public function prepareOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_info.name' => 'required|string',
            'customer_info.phone' => 'required|string',
            'customer_info.address' => 'required|string',
            'customer_info.order_source' => 'required|in:website,physical_store',
            'website_order_id' => 'nullable|string',
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.essential_oil_id' => 'required|exists:essential_oils,id',
            'items.*.oil_grams' => 'required|numeric|min:0',
            'items.*.bottle_size_ml' => 'required|string',
            'items.*.bottle_id' => 'required|exists:packaging_inventory,id',
            'items.*.box_id' => 'required|exists:packaging_inventory,id',
            'items.*.box_count' => 'required|integer|min:1',
            'items.*.bag_id' => 'required|exists:packaging_inventory,id',
            'items.*.bag_count' => 'required|integer|min:1',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            $customerInfo = $validated['customer_info'];
            $websiteOrderId = $validated['website_order_id'] ?? null;
            $customerId = $validated['customer_id'] ?? null;
            $items = $validated['items'];

// Calculate costs and totals
            $totalMaterialCost = 0;
            $totalPackagingCost = 0;
            $totalCost = 0;
            $bottleSizes = ['3ml', '5ml', '10ml', '15ml', '20ml', '25ml', '30ml', '50ml', '100ml'];

            // Track actual usage for the production record
            $oilsUsed = [];
            $totalAlcoholUsedMl = 0;
            $packagingUsed = [];
            $totalBottlesProduced = 0;

            // Get alcohol inventory once for validation
            $alcoholInventory = AlcoholInventory::where('is_active', true)->first();

            foreach ($items as $item) {
                // Get essential oil
                $oil = EssentialOil::findOrFail($item['essential_oil_id']);
                
                // Check stock
                if ($oil->current_stock_grams < ($item['oil_grams'] * $item['quantity'])) {
                    throw new \Exception("Insufficient stock for {$oil->name}. Available: {$oil->current_stock_grams}g, Required: " . ($item['oil_grams'] * $item['quantity']) . "g");
                }

                // Calculate material cost
                $oilCost = ($oil->price_per_gram ?? 0) * $item['oil_grams'] * $item['quantity'];
                $totalMaterialCost += $oilCost;

                // Calculate alcohol needed and cost
                $bottleSizeMl = (int) str_replace('ml', '', $item['bottle_size_ml']);
                // Guard against oil exceeding bottle size (alcohol can't be negative)
                $alcoholMlPerBottle = max(0, $bottleSizeMl - $item['oil_grams']);
                $totalAlcoholMl = $alcoholMlPerBottle * $item['quantity'];
                $alcoholCost = $totalAlcoholMl * 0.35; // 350 SYP per liter = 0.35 SYP per ml
                $totalMaterialCost += $alcoholCost;

                // Validate alcohol stock
                if ($alcoholInventory && $totalAlcoholMl > $alcoholInventory->current_stock_ml) {
                    throw new \Exception("Insufficient alcohol stock. Available: {$alcoholInventory->current_stock_ml}ml, Required: {$totalAlcoholMl}ml");
                }

                // Get packaging costs
                $bottle = PackagingInventory::findOrFail($item['bottle_id']);
                $box = PackagingInventory::findOrFail($item['box_id']);
                $bag = PackagingInventory::findOrFail($item['bag_id']);

                // Validate packaging stock
                if ($bottle->current_stock < $item['quantity']) {
                    throw new \Exception("Insufficient stock for bottle {$bottle->name}. Available: {$bottle->current_stock}, Required: {$item['quantity']}");
                }
                if ($box->current_stock < $item['box_count']) {
                    throw new \Exception("Insufficient stock for box {$box->name}. Available: {$box->current_stock}, Required: {$item['box_count']}");
                }
                if ($bag->current_stock < $item['bag_count']) {
                    throw new \Exception("Insufficient stock for bag {$bag->name}. Available: {$bag->current_stock}, Required: {$item['bag_count']}");
                }

                $bottleCost = ($bottle->price ?? 0) * $item['quantity'];
                $boxCost = ($box->price ?? 0) * $item['box_count'];
                $bagCost = ($bag->price ?? 0) * $item['bag_count'];
                
                $itemPackagingCost = $bottleCost + $boxCost + $bagCost;
                $totalPackagingCost += $itemPackagingCost;

                // Track production usage
                $oilsUsed[] = [
                    'oil_id' => $item['essential_oil_id'],
                    'name' => $oil->name,
                    'grams' => $item['oil_grams'] * $item['quantity'],
                ];
                $totalAlcoholUsedMl += $totalAlcoholMl;
                $totalBottlesProduced += $item['quantity'];
                $packagingUsed[] = [
                    ['type' => 'bottle', 'id' => $bottle->id, 'name' => $bottle->name, 'quantity' => $item['quantity']],
                    ['type' => 'box', 'id' => $box->id, 'name' => $box->name, 'quantity' => $item['box_count']],
                    ['type' => 'bag', 'id' => $bag->id, 'name' => $bag->name, 'quantity' => $item['bag_count']],
                ];
            }

            $totalCost = $totalMaterialCost + $totalPackagingCost;
            $totalPrice = $totalCost * 3; // 200% markup (cost × 3)
            $profit = $totalPrice - $totalCost;

            // Find or create customer
            if ($customerId) {
                $customer = Customer::findOrFail($customerId);
                $customer->name = $customerInfo['name'];
                $customer->address = $customerInfo['address'];
                $customer->updated_at = now();
                $customer->save();
            } else {
                $customer = Customer::where('phone', $customerInfo['phone'])->first();
                if (!$customer) {
                    $customer = new Customer();
                    $customer->name = $customerInfo['name'];
                    $customer->phone = $customerInfo['phone'];
                    $customer->address = $customerInfo['address'];
                    $customer->city = 'Damascus';
                    $customer->total_orders = 0;
                    $customer->total_spent = 0;
                    $customer->loyalty_points = 0;
                    $customer->created_at = now();
                    $customer->updated_at = now();
                    $customer->save();
                } else {
                    $customer->name = $customerInfo['name'];
                    $customer->address = $customerInfo['address'];
                    $customer->updated_at = now();
                    $customer->save();
                }
            }

            // Create customer order
            $order = new CustomerOrder();
            $order->customer_id = $customer->id;
            $order->customer_name = $customerInfo['name'];
            $order->customer_phone = $customerInfo['phone'];
            $order->customer_address = $customerInfo['address'];
            $order->order_type = 'custom';
            $order->status = 'confirmed';
            $order->total_cost = $totalCost;
            $order->total_price = $totalPrice;
            $order->packaging_cost = $totalPackagingCost;
            $order->profit = $profit;
            $order->markup_percentage = 200;
            $order->payment_method = 'cash';
            $order->payment_status = 'unpaid';
            $order->paid_amount = 0;
            $order->order_date = now();
            $order->notes = "Order preparation - " . count($items) . " item(s)";
            $order->save();

            // Create order items and deplete stock
            foreach ($items as $item) {
                $oil = EssentialOil::findOrFail($item['essential_oil_id']);
                $bottle = PackagingInventory::findOrFail($item['bottle_id']);
                $box = PackagingInventory::findOrFail($item['box_id']);
                $bag = PackagingInventory::findOrFail($item['bag_id']);

                // Calculate costs for this item
                $bottleSizeMl = (int) str_replace('ml', '', $item['bottle_size_ml']);
                $alcoholMlPerBottle = $bottleSizeMl - $item['oil_grams'];
                $totalAlcoholMl = $alcoholMlPerBottle * $item['quantity'];
                
                $itemOilCost = ($oil->price_per_gram ?? 0) * $item['oil_grams'] * $item['quantity'];
                $itemAlcoholCost = $totalAlcoholMl * 0.35;
                $itemMaterialCost = $itemOilCost + $itemAlcoholCost;
                
                $itemBottleCost = ($bottle->price ?? 0) * $item['quantity'];
                $itemBoxCost = ($box->price ?? 0) * $item['box_count'];
                $itemBagCost = ($bag->price ?? 0) * $item['bag_count'];
                $itemPackagingCost = $itemBottleCost + $itemBoxCost + $itemBagCost;
                
                $itemTotalCost = $itemMaterialCost + $itemPackagingCost;
                $itemUnitPrice = $itemTotalCost / $item['quantity'];
                $itemSellingPrice = $itemUnitPrice * 3; // 200% markup

                // Create order item
                $orderItem = new OrderItem();
                $orderItem->order_id = $order->id;
                $orderItem->bottle_type = 'custom';
                $orderItem->bottle_size_ml = $item['bottle_size_ml'];
                $orderItem->oil_mix = [[
                    'oil_id' => $item['essential_oil_id'],
                    'grams' => $item['oil_grams'],
                    'percentage' => ($item['oil_grams'] / $bottleSizeMl) * 100
                ]];
                $orderItem->quantity = $item['quantity'];
                $orderItem->unit_cost = $itemUnitPrice;
                $orderItem->unit_price = $itemSellingPrice;
                $orderItem->line_total = $itemSellingPrice * $item['quantity'];
                $orderItem->line_cost = $itemTotalCost;
                $orderItem->packaging_items = [
                    ['type' => 'bottle', 'id' => $item['bottle_id'], 'quantity' => $item['quantity']],
                    ['type' => 'box', 'id' => $item['box_id'], 'quantity' => $item['box_count']],
                    ['type' => 'bag', 'id' => $item['bag_id'], 'quantity' => $item['bag_count']]
                ];
                $orderItem->packaging_cost = $itemPackagingCost;
                $orderItem->save();

                // Deplete stock
                $oil->current_stock_grams -= ($item['oil_grams'] * $item['quantity']);
                $oil->save();

                $alcohol = AlcoholInventory::firstOrFail();
                $alcohol->current_stock_ml -= $totalAlcoholMl;
                $alcohol->save();

                $bottle->current_stock -= $item['quantity'];
                $bottle->save();

                $box->current_stock -= $item['box_count'];
                $box->save();

                $bag->current_stock -= $item['bag_count'];
                $bag->save();
            }

            // Update customer stats
            $customer->total_orders += 1;
            $customer->total_spent += $totalPrice;
            $customer->loyalty_points = floor($customer->total_spent / 1000);
            $customer->save();

            // Update website order status if applicable
            if ($websiteOrderId) {
                DB::table('orders')
                    ->where('id', $websiteOrderId)
                    ->update(['status' => 'confirmed', 'updated_at' => now()]);
            }

// Create production record with actual usage data
            $productionRecord = new ProductionRecord();
            $productionRecord->order_id = $order->id;
            $productionRecord->production_date = now();
            $productionRecord->status = 'completed';
            $productionRecord->oils_used = $oilsUsed;
            $productionRecord->alcohol_used_ml = $totalAlcoholUsedMl;
            $productionRecord->packaging_used = $packagingUsed;
            $productionRecord->bottles_produced = $totalBottlesProduced;
            $productionRecord->completed_at = now();
            $productionRecord->save();

            DB::commit();

            return response()->json([
                'ok' => true,
                'message' => 'Order prepared successfully',
                'order_id' => $order->id,
                'total_price' => $totalPrice,
                'total_cost' => $totalCost,
                'profit' => $profit,
                'customer_id' => $customer->id,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getOrders(): JsonResponse
    {
        $orders = CustomerOrder::with(['customer', 'items'])->orderBy('created_at', 'desc')->get();
        return response()->json($orders);
    }

    public function deleteOrder($id): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            $order = CustomerOrder::findOrFail($id);
            
// Restore stock from order items
            foreach ($order->items as $item) {
                if ($item->oil_mix) {
                    foreach ($item->oil_mix as $mix) {
                        $oil = EssentialOil::find($mix['oil_id']);
                        if ($oil) {
                            $oil->current_stock_grams += ($mix['grams'] * $item->quantity);
                            $oil->save();
                        }
                    }
                }

                // Restore alcohol stock used for this item
                if (isset($item->bottle_size_ml)) {
                    $bottleSizeMl = (int) str_replace('ml', '', (string) $item->bottle_size_ml);
                    $oilGrams = 0;
                    if ($item->oil_mix) {
                        foreach ($item->oil_mix as $mix) {
                            $oilGrams += (float) $mix['grams'];
                        }
                    }
                    $alcoholMlPerBottle = max(0, $bottleSizeMl - $oilGrams);
                    if ($alcoholMlPerBottle > 0) {
                        $alcohol = AlcoholInventory::first();
                        if ($alcohol) {
                            $alcohol->current_stock_ml += ($alcoholMlPerBottle * $item->quantity);
                            $alcohol->save();
                        }
                    }
                }

                if ($item->packaging_items) {
                    foreach ($item->packaging_items as $packaging) {
                        // Use a separate variable so we don't overwrite the outer $item
                        $packagingItem = PackagingInventory::find($packaging['id']);
                        if ($packagingItem) {
                            $packagingItem->current_stock += $packaging['quantity'];
                            $packagingItem->save();
                        }
                    }
                }
            }

            // Update customer stats
            if ($order->customer) {
                $order->customer->total_orders -= 1;
                $order->customer->total_spent -= $order->total_price;
                $order->customer->loyalty_points = floor($order->customer->total_spent / 1000);
                $order->customer->save();
            }

            // Delete order and related records
            $order->items()->delete();
            $order->productionRecord()->delete();
            $order->delete();

            DB::commit();

            return response()->json(['message' => 'Order deleted successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}