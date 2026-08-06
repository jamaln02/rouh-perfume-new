<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Models\Material;
use App\Models\FinishedProductInventory;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\Customer;
use App\Models\OpeningBalance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    // Raw Materials
    public function getRawMaterials()
    {
        $materials = RawMaterial::all();
        return response()->json($materials);
    }

    public function storeRawMaterial(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'name_ar' => 'nullable|string',
            'type' => 'required|string',
            'unit' => 'required|string',
            'current_stock' => 'numeric',
            'min_stock' => 'numeric',
            'cost_per_unit' => 'numeric',
            'currency' => 'nullable|string',
            'exchange_rate' => 'nullable|numeric',
            'supplier' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        // Calculate SYP equivalent if currency is USD
        if (isset($validated['currency']) && $validated['currency'] === 'USD' && isset($validated['exchange_rate'])) {
            $validated['cost_per_unit_syp'] = $validated['cost_per_unit'] * $validated['exchange_rate'];
        } else {
            $validated['cost_per_unit_syp'] = $validated['cost_per_unit'];
        }

        $material = RawMaterial::create($validated);
        return response()->json($material, 201);
    }

    public function updateRawMaterial(Request $request, $id)
    {
        $material = RawMaterial::findOrFail($id);
        $validated = $request->validate([
            'name' => 'string',
            'name_ar' => 'nullable|string',
            'type' => 'string',
            'unit' => 'string',
            'current_stock' => 'numeric',
            'min_stock' => 'numeric',
            'cost_per_unit' => 'numeric',
            'currency' => 'nullable|string',
            'exchange_rate' => 'nullable|numeric',
            'supplier' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        // Recalculate SYP equivalent
        if (isset($validated['currency']) && $validated['currency'] === 'USD' && isset($validated['exchange_rate'])) {
            $validated['cost_per_unit_syp'] = $validated['cost_per_unit'] * $validated['exchange_rate'];
        } else {
            $validated['cost_per_unit_syp'] = $validated['cost_per_unit'];
        }

        $material->update($validated);
        return response()->json($material);
    }

    public function deleteRawMaterial($id)
    {
        $material = RawMaterial::findOrFail($id);
        $material->delete();
        return response()->json(['message' => 'Raw material deleted']);
    }

    // Finished Products Inventory
    public function getFinishedProductsInventory()
    {
        $inventory = FinishedProductInventory::with('product')->get();
        return response()->json($inventory);
    }

    public function storeFinishedProductInventory(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'size_type' => 'required|string',
            'current_stock' => 'integer',
            'min_stock' => 'integer',
            'cost_per_unit' => 'numeric',
            'selling_price' => 'numeric',
            'notes' => 'nullable|string',
        ]);

        $inventory = FinishedProductInventory::create($validated);
        return response()->json($inventory->load('product'), 201);
    }

    public function updateFinishedProductInventory(Request $request, $id)
    {
        $inventory = FinishedProductInventory::findOrFail($id);
        $validated = $request->validate([
            'product_id' => 'exists:products,id',
            'size_type' => 'string',
            'current_stock' => 'integer',
            'min_stock' => 'integer',
            'cost_per_unit' => 'numeric',
            'selling_price' => 'numeric',
            'notes' => 'nullable|string',
        ]);

        $inventory->update($validated);
        return response()->json($inventory->load('product'));
    }

    public function deleteFinishedProductInventory($id)
    {
        $inventory = FinishedProductInventory::findOrFail($id);
        $inventory->delete();
        return response()->json(['message' => 'Inventory item deleted']);
    }

    // Purchases
    public function getPurchases()
    {
        $purchases = Purchase::with('rawMaterial')->orderBy('purchase_date', 'desc')->get();
        return response()->json($purchases);
    }

    public function storePurchase(Request $request)
    {
        $validated = $request->validate([
            'raw_material_id' => 'required|exists:raw_materials,id',
            'quantity' => 'required|numeric',
            'cost_per_unit' => 'required|numeric',
            'currency' => 'nullable|string',
            'exchange_rate' => 'nullable|numeric',
            'purchase_date' => 'required|date',
            'supplier' => 'nullable|string',
            'invoice_number' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        // Map new field names to existing database columns
        $quantity = $validated['quantity'];
        $costPerUnit = $validated['cost_per_unit'];
        $currency = $validated['currency'] ?? 'SYP';
        $exchangeRate = $validated['exchange_rate'] ?? null;

        // Calculate total cost in SYP
        if ($currency === 'USD' && $exchangeRate) {
            $totalCostSyp = $quantity * $costPerUnit * $exchangeRate;
        } else {
            $totalCostSyp = $quantity * $costPerUnit;
        }

        // Get material info for legacy fields
        $material = RawMaterial::find($validated['raw_material_id']);
        
        // Prepare data for database using existing column names
        $purchaseData = [
            'raw_material_id' => $validated['raw_material_id'],
            'quantity' => $quantity,
            'unit_cost' => $costPerUnit, // Use existing column name
            'total_cost' => $quantity * $costPerUnit, // Use existing column name
            'currency' => $currency,
            'exchange_rate' => $exchangeRate,
            'total_cost_syp' => $totalCostSyp,
'purchase_date' => $validated['purchase_date'],
            'supplier' => $validated['supplier'] ?? null,
            'invoice_number' => $validated['invoice_number'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'item_name' => $material ? $material->name : 'Unknown Material',
            'item_type' => 'raw_material',
            'unit' => $material ? $material->unit : 'units',
        ];

        try {
            $purchase = Purchase::create($purchaseData);

            // Update raw material stock and recalculate average cost
            if ($material) {
                // Calculate new average cost
                $oldTotalValue = $material->current_stock * $material->cost_per_unit_syp;
                $newTotalValue = $oldTotalValue + $purchase->total_cost_syp;
                $newTotalStock = $material->current_stock + $purchase->quantity;
                
                $material->current_stock = $newTotalStock;
                $material->cost_per_unit_syp = $newTotalStock > 0 ? $newTotalValue / $newTotalStock : 0;
                
                // Update the original cost per unit in the same currency
                if ($currency === 'USD') {
                    $material->cost_per_unit = $material->cost_per_unit_syp / ($exchangeRate ?? 13500);
                    $material->currency = 'USD';
                    $material->exchange_rate = $exchangeRate;
                } else {
                    $material->cost_per_unit = $material->cost_per_unit_syp;
                    $material->currency = 'SYP';
                }
                
                $material->save();
            }

            return response()->json($purchase->load('rawMaterial'), 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to create purchase: ' . $e->getMessage()], 500);
        }
    }

    public function updatePurchase(Request $request, $id)
    {
        $purchase = Purchase::findOrFail($id);
        $validated = $request->validate([
            'raw_material_id' => 'required|exists:raw_materials,id',
            'quantity' => 'numeric',
            'cost_per_unit' => 'numeric',
            'currency' => 'nullable|string',
            'exchange_rate' => 'nullable|numeric',
            'purchase_date' => 'date',
            'supplier' => 'nullable|string',
            'invoice_number' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        // Map new field names to existing database columns
        $quantity = $validated['quantity'] ?? $purchase->quantity;
        $costPerUnit = $validated['cost_per_unit'] ?? $purchase->unit_cost;
        $currency = $validated['currency'] ?? $purchase->currency ?? 'SYP';
        $exchangeRate = $validated['exchange_rate'] ?? $purchase->exchange_rate;

        // Calculate total cost in SYP
        if ($currency === 'USD' && $exchangeRate) {
            $totalCostSyp = $quantity * $costPerUnit * $exchangeRate;
        } else {
            $totalCostSyp = $quantity * $costPerUnit;
        }

        // Get material info for legacy fields
        $material = RawMaterial::find($validated['raw_material_id']);
        
        // Prepare data for database using existing column names
        $purchaseData = [
            'raw_material_id' => $validated['raw_material_id'],
            'quantity' => $quantity,
            'unit_cost' => $costPerUnit, // Use existing column name
            'total_cost' => $quantity * $costPerUnit, // Use existing column name
            'currency' => $currency,
            'exchange_rate' => $exchangeRate,
            'total_cost_syp' => $totalCostSyp,
'purchase_date' => $validated['purchase_date'],
            'supplier' => $validated['supplier'] ?? null,
            'invoice_number' => $validated['invoice_number'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'item_name' => $material ? $material->name : 'Unknown Material',
            'item_type' => 'raw_material',
            'unit' => $material ? $material->unit : 'units',
        ];

        $purchase->update($purchaseData);

        // Recalculate material cost from all purchases
        if ($material) {
            $allPurchases = Purchase::where('raw_material_id', $material->id)->get();
            $totalValue = $allPurchases->sum('total_cost_syp');
            $totalStock = $allPurchases->sum('quantity');
            
            $material->current_stock = $totalStock;
            $material->cost_per_unit_syp = $totalStock > 0 ? $totalValue / $totalStock : 0;
            
            // Use the most recent purchase's currency for display
            $latestPurchase = $allPurchases->sortByDesc('purchase_date')->first();
            if ($latestPurchase) {
                if ($latestPurchase->currency === 'USD') {
                    $material->cost_per_unit = $material->cost_per_unit_syp / ($latestPurchase->exchange_rate ?? 13500);
                    $material->currency = 'USD';
                    $material->exchange_rate = $latestPurchase->exchange_rate;
                } else {
                    $material->cost_per_unit = $material->cost_per_unit_syp;
                    $material->currency = 'SYP';
                }
            }
            
            $material->save();
        }

        return response()->json($purchase->load('rawMaterial'));
    }

    public function deletePurchase($id)
    {
        $purchase = Purchase::findOrFail($id);
        
        // Adjust raw material stock and recalculate average cost
        $material = RawMaterial::find($purchase->raw_material_id);
        if ($material) {
            // Recalculate from remaining purchases
            $remainingPurchases = Purchase::where('raw_material_id', $material->id)
                ->where('id', '!=', $purchase->id)
                ->get();
            
            if ($remainingPurchases->count() > 0) {
                $totalValue = $remainingPurchases->sum('total_cost_syp');
                $totalStock = $remainingPurchases->sum('quantity');
                
                $material->current_stock = $totalStock;
                $material->cost_per_unit_syp = $totalStock > 0 ? $totalValue / $totalStock : 0;
                
                // Use the most recent purchase's currency for display
                $latestPurchase = $remainingPurchases->sortByDesc('purchase_date')->first();
                if ($latestPurchase) {
                    if ($latestPurchase->currency === 'USD') {
                        $material->cost_per_unit = $material->cost_per_unit_syp / ($latestPurchase->exchange_rate ?? 13500);
                        $material->currency = 'USD';
                        $material->exchange_rate = $latestPurchase->exchange_rate;
                    } else {
                        $material->cost_per_unit = $material->cost_per_unit_syp;
                        $material->currency = 'SYP';
                    }
                }
            } else {
                // No purchases left, reset stock
                $material->current_stock = 0;
                $material->cost_per_unit = 0;
                $material->cost_per_unit_syp = 0;
            }
            
            $material->save();
        }
        
        $purchase->delete();
        return response()->json(['message' => 'Purchase deleted and inventory adjusted']);
    }

    // Sales
    public function getSales()
    {
        $sales = Sale::with('product')->orderBy('sale_date', 'desc')->get();
        return response()->json($sales);
    }

    public function storeSale(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'nullable|exists:products,id',
            'product_name' => 'required|string',
            'size_type' => 'nullable|string',
            'size_ml' => 'nullable|integer',
            'quantity' => 'required|integer',
            'unit_price' => 'required|numeric',
            'total_price' => 'required|numeric',
            'currency' => 'nullable|string',
            'exchange_rate' => 'nullable|numeric',
            'cost' => 'numeric',
            'profit' => 'numeric',
            'sale_source' => 'required|string',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string',
            'customer_phone' => 'nullable|string',
            'sale_date' => 'required|date',
            'payment_method' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        // Calculate currency conversions
        $currency = $validated['currency'] ?? 'SYP';
        $exchangeRate = $validated['exchange_rate'] ?? null;
        
        if ($currency === 'USD' && $exchangeRate) {
            $validated['total_price_syp'] = $validated['total_price'] * $exchangeRate;
            $validated['cost_syp'] = ($validated['cost'] ?? 0) * $exchangeRate;
            $validated['profit_syp'] = ($validated['profit'] ?? 0) * $exchangeRate;
        } else {
            $validated['total_price_syp'] = $validated['total_price'];
            $validated['cost_syp'] = $validated['cost'] ?? 0;
            $validated['profit_syp'] = $validated['profit'] ?? 0;
        }

        $sale = Sale::create($validated);

// Update customer stats if customer exists
        if ($sale->customer_id) {
            $customer = Customer::find($sale->customer_id);
            if ($customer) {
                $customer->total_orders += 1;
                $customer->total_spent += $sale->total_price;
                $customer->loyalty_points = floor($customer->total_spent / 1000);
                $customer->save();
            }
        }

        // Update finished product inventory if applicable - with error handling
        try {
            if ($sale->product_id && $sale->size_type) {
                $inventory = FinishedProductInventory::where('product_id', $sale->product_id)
                    ->where('size_type', $sale->size_type)
                    ->first();
                if ($inventory) {
                    $inventory->current_stock -= $sale->quantity;
                    $inventory->save();
                }
            }
        } catch (\Exception $e) {
            // Log the error but don't fail the sale creation
            \Log::warning('Failed to update finished product inventory: ' . $e->getMessage());
        }

        return response()->json($sale->load('product', 'customer'), 201);
    }

    public function updateSale(Request $request, $id)
    {
        $sale = Sale::findOrFail($id);
        $previous = [
            'customer_id' => $sale->customer_id,
            'quantity' => (int) ($sale->quantity ?? 0),
            'total_price' => (float) ($sale->total_price ?? 0),
            'total_price_syp' => (float) ($sale->total_price_syp ?? 0),
            'product_id' => $sale->product_id,
            'size_type' => $sale->size_type,
        ];

        $validated = $request->validate([
            'product_id' => 'nullable|exists:products,id',
            'product_name' => 'string',
            'size_type' => 'nullable|string',
            'size_ml' => 'nullable|integer',
            'quantity' => 'integer',
            'unit_price' => 'numeric',
            'total_price' => 'numeric',
            'currency' => 'nullable|string',
            'exchange_rate' => 'nullable|numeric',
            'cost' => 'numeric',
            'profit' => 'numeric',
            'sale_source' => 'string',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string',
            'customer_phone' => 'nullable|string',
            'sale_date' => 'date',
            'payment_method' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        // Calculate currency conversions
        $currency = $validated['currency'] ?? ($sale->currency ?? 'SYP');
        $exchangeRate = $validated['exchange_rate'] ?? $sale->exchange_rate;
        $effectiveTotalPrice = (float) ($validated['total_price'] ?? $sale->total_price ?? 0);
        $effectiveCost = (float) ($validated['cost'] ?? $sale->cost ?? 0);
        $effectiveProfit = (float) ($validated['profit'] ?? $sale->profit ?? 0);
        
        if ($currency === 'USD' && $exchangeRate) {
            $validated['total_price_syp'] = $effectiveTotalPrice * $exchangeRate;
            $validated['cost_syp'] = $effectiveCost * $exchangeRate;
            $validated['profit_syp'] = $effectiveProfit * $exchangeRate;
        } else {
            $validated['total_price_syp'] = $effectiveTotalPrice;
            $validated['cost_syp'] = $effectiveCost;
            $validated['profit_syp'] = $effectiveProfit;
        }

        DB::transaction(function () use (&$sale, $validated, $previous): void {
            $sale->update($validated);

// Roll back previous impact from the old customer first, then apply updated values.
            if ($previous['customer_id']) {
                $oldCustomer = Customer::find($previous['customer_id']);
                if ($oldCustomer) {
                    $oldCustomer->total_orders = max(0, (int) ($oldCustomer->total_orders ?? 0) - 1);
                    $oldCustomer->total_spent = max(0, (float) ($oldCustomer->total_spent ?? 0) - (float) $previous['total_price']);
                    $oldCustomer->loyalty_points = floor($oldCustomer->total_spent / 1000);
                    $oldCustomer->save();
                }
            }

            if ($sale->customer_id) {
                $newCustomer = Customer::find($sale->customer_id);
                if ($newCustomer) {
                    $newCustomer->total_orders = (int) ($newCustomer->total_orders ?? 0) + 1;
                    $newCustomer->total_spent = (float) ($newCustomer->total_spent ?? 0) + (float) ($sale->total_price ?? 0);
                    $newCustomer->loyalty_points = floor($newCustomer->total_spent / 1000);
                    $newCustomer->save();
                }
            }

            // Return previous stock then apply updated stock consumption.
            if ($previous['product_id'] && $previous['size_type']) {
                $oldInventory = FinishedProductInventory::where('product_id', $previous['product_id'])
                    ->where('size_type', $previous['size_type'])
                    ->first();
                if ($oldInventory) {
                    $oldInventory->current_stock = (int) ($oldInventory->current_stock ?? 0) + (int) $previous['quantity'];
                    $oldInventory->save();
                }
            }

            if ($sale->product_id && $sale->size_type) {
                $newInventory = FinishedProductInventory::where('product_id', $sale->product_id)
                    ->where('size_type', $sale->size_type)
                    ->first();
                if ($newInventory) {
                    $newInventory->current_stock = max(0, (int) ($newInventory->current_stock ?? 0) - (int) ($sale->quantity ?? 0));
                    $newInventory->save();
                }
            }
        });

        return response()->json($sale->load('product', 'customer'));
    }

    public function deleteSale($id)
    {
        $sale = Sale::findOrFail($id);

        DB::transaction(function () use ($sale): void {
// Update customer stats
            if ($sale->customer_id) {
                $customer = Customer::find($sale->customer_id);
                if ($customer) {
                    $customer->total_orders = max(0, (int) ($customer->total_orders ?? 0) - 1);
                    $customer->total_spent = max(0, (float) ($customer->total_spent ?? 0) - (float) ($sale->total_price ?? 0));
                    $customer->loyalty_points = floor($customer->total_spent / 1000);
                    $customer->save();
                }
            }

            // Return quantity to finished-product inventory.
            if ($sale->product_id && $sale->size_type) {
                $inventory = FinishedProductInventory::where('product_id', $sale->product_id)
                    ->where('size_type', $sale->size_type)
                    ->first();
                if ($inventory) {
                    $inventory->current_stock = (int) ($inventory->current_stock ?? 0) + (int) ($sale->quantity ?? 0);
                    $inventory->save();
                }
            }

            $sale->delete();
        });

        return response()->json(['message' => 'Sale deleted']);
    }

    // Expenses
    public function getExpenses()
    {
        $expenses = Expense::orderBy('expense_date', 'desc')->get();
        return response()->json($expenses);
    }

    public function storeExpense(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|string',
            'description' => 'required|string',
            'amount' => 'required|numeric',
            'currency' => 'nullable|string',
            'exchange_rate' => 'nullable|numeric',
            'expense_date' => 'required|date',
            'payment_method' => 'nullable|string',
            'vendor' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        // Calculate SYP equivalent if currency is USD
        if (isset($validated['currency']) && $validated['currency'] === 'USD' && isset($validated['exchange_rate'])) {
            $validated['amount_syp'] = $validated['amount'] * $validated['exchange_rate'];
        } else {
            $validated['amount_syp'] = $validated['amount'];
        }

        $expense = Expense::create($validated);
        return response()->json($expense, 201);
    }

    public function updateExpense(Request $request, $id)
    {
        $expense = Expense::findOrFail($id);
        $validated = $request->validate([
            'category' => 'string',
            'description' => 'string',
            'amount' => 'numeric',
            'currency' => 'nullable|string',
            'exchange_rate' => 'nullable|numeric',
            'expense_date' => 'date',
            'payment_method' => 'nullable|string',
            'vendor' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        // Recalculate SYP equivalent
        if (isset($validated['currency']) && $validated['currency'] === 'USD' && isset($validated['exchange_rate'])) {
            $validated['amount_syp'] = $validated['amount'] * $validated['exchange_rate'];
        } else {
            $validated['amount_syp'] = $validated['amount'];
        }

        $expense->update($validated);
        return response()->json($expense);
    }

    public function deleteExpense($id)
    {
        $expense = Expense::findOrFail($id);
        $expense->delete();
        return response()->json(['message' => 'Expense deleted']);
    }

    // Order Preparation
    public function prepareOrder(Request $request)
    {
        $validated = $request->validate([
            'customer_info.name' => 'required|string',
            'customer_info.phone' => 'required|string',
            'customer_info.address' => 'required|string',
            'customer_info.order_source' => 'required|in:website,physical_store',
            'website_order_id' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.material_id' => 'required|exists:materials,id',
            'items.*.material_name' => 'required|string',
            'items.*.grams' => 'required|numeric|min:0',
            'items.*.bottle_size_ml' => 'required|numeric|min:0',
            'items.*.alcohol_ml' => 'required|numeric|min:0',
            'items.*.box_count' => 'required|integer|min:1',
            'items.*.bag_count' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            $customerInfo = $validated['customer_info'];
            $websiteOrderId = $validated['website_order_id'] ?? null;
            $items = $validated['items'];

            // Calculate total cost and determine selling price
            $totalCost = 0;
            $totalGrams = 0;
            $totalBoxes = 0;
            $totalBags = 0;
            
            // Packaging cost rates (TODO: Make these configurable or track as inventory items)
            // You can either:
            // 1. Track boxes and bags as materials in the inventory system
            // 2. Use configurable cost rates as shown below
            // 3. Add these to a settings/config table
            $boxCostRate = 500; // 500 SYP per box (example rate - adjust to your actual costs)
            $bagCostRate = 100; // 100 SYP per bag (example rate - adjust to your actual costs)
            
            foreach ($items as $item) {
                $material = Material::findOrFail($item['material_id']);
                
                // Check if enough stock is available
                if ($material->current_stock < $item['grams']) {
                    throw new \Exception("Insufficient stock for {$material->name}. Available: {$material->current_stock}, Required: {$item['grams']}");
                }

                // Calculate cost based on material unit cost
                $itemCost = ($material->avg_unit_cost ?? 0) * $item['grams'];
                $totalCost += $itemCost;
                $totalGrams += $item['grams'];
                
                // Add packaging costs
                $totalBoxes += $item['box_count'];
                $totalBags += $item['bag_count'];
                $packagingCost = ($item['box_count'] * $boxCostRate) + ($item['bag_count'] * $bagCostRate);
                $totalCost += $packagingCost;

                // Deplete the stock
                $material->current_stock -= $item['grams'];
                $material->save();
            }

            // Calculate selling price (you may want to make this configurable or get from a pricing table)
            // For now, let's use a simple markup: cost * 1.5 (50% markup)
            $totalPrice = $totalCost * 1.5;
            $profit = $totalPrice - $totalCost;

// Find or create customer record
            $customer = Customer::where('phone', $customerInfo['phone'])->first();
            if (!$customer) {
                $customer = new Customer();
                $customer->name = $customerInfo['name'];
                $customer->phone = $customerInfo['phone'];
                $customer->address = $customerInfo['address'];
                $customer->city = 'Damascus'; // Default, can be made configurable
                $customer->total_orders = 1;
                $customer->total_spent = $totalPrice;
                $customer->loyalty_points = floor($totalPrice / 1000); // 1 point per 1000 SYP
                $customer->save();
            } else {
                // Update existing customer information and stats
                $customer->name = $customerInfo['name'];
                $customer->address = $customerInfo['address'];
                $customer->total_orders = ($customer->total_orders ?? 0) + 1;
                $customer->total_spent = ($customer->total_spent ?? 0) + $totalPrice;
                $customer->loyalty_points = floor($customer->total_spent / 1000); // Recalculate points
                $customer->save();
            }

            // Create sale record with proper field mapping
            $sale = new Sale();
            $sale->product_id = null; // Since this is from materials, not products
            $sale->product_name = $items[0]['material_name']; // Use material name as product name
            $sale->size_type = 'custom'; // Custom size for order preparation
            $sale->size_ml = $totalGrams; // Total grams as size
            $sale->quantity = 1; // 1 order
            $sale->unit_price = $totalPrice; // Total price as unit price for the order
            $sale->total_price = $totalPrice;
            $sale->currency = 'SYP';
            $sale->exchange_rate = 1; // Since we're working in SYP
            $sale->cost = $totalCost;
            $sale->profit = $profit;
            $sale->sale_source = $customerInfo['order_source'] === 'website' ? 'online' : 'offline';
            $sale->customer_id = $customer->id; // Link to customer record
            $sale->customer_name = $customerInfo['name'];
            $sale->customer_phone = $customerInfo['phone'];
            $sale->sale_date = now()->toDateString(); // Cast to date format
            $sale->payment_method = 'cash'; // Default, can be made configurable
            $sale->notes = "Order preparation - " . count($items) . " item(s) - " . $totalBoxes . " box(es), " . $totalBags . " bag(s)";
            $sale->save();

            // If this is from a website order, update the order status and link to sale
            if ($websiteOrderId) {
                DB::table('orders')
                    ->where('id', $websiteOrderId)
                    ->update([
                        'status' => 'confirmed', 
                        'updated_at' => now()
                    ]);
                
                // You might want to link the sale to the order here
                // $sale->order_id = $websiteOrderId;
                // $sale->save();
            }

            // Generate WhatsApp message
            $packagingCost = ($totalBoxes * $boxCostRate) + ($totalBags * $bagCostRate);
            $whatsappMessage = $this->generateWhatsAppMessage($customerInfo, $items, $websiteOrderId, $totalPrice, $totalCost, $packagingCost);
            $whatsappLink = $this->generateWhatsAppLink($customerInfo['phone'], $whatsappMessage);

            DB::commit();

            return response()->json([
                'ok' => true,
                'message' => 'Order prepared successfully',
                'id' => 'PREP-' . time(),
                'sale_id' => $sale->id,
                'total_price' => $totalPrice,
                'whatsapp_link' => $whatsappLink
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    private function generateWhatsAppMessage($customerInfo, $items, $websiteOrderId, $totalPrice = 0, $totalCost = 0, $packagingCost = 0)
    {
        $lang = app()->getLocale() ?? 'en';
        $message = "";

        if ($lang === 'ar') {
            $message = "مرحباً {$customerInfo['name']}،\n\n";
            $message .= "تم تأكيد طلبك بنجاح! 🎉\n\n";
            $message .= "تفاصيل الطلب:\n";
            foreach ($items as $index => $item) {
                $message .= ($index + 1) . ". {$item['material_name']} - {$item['grams']}g\n";
            }
            $message .= "\n💰 الإجمالي: " . number_format($totalPrice) . " SYP";
            if ($packagingCost > 0) {
                $message .= "\n📦 يشمل التغليف: " . number_format($packagingCost) . " SYP";
            }
            $message .= "\n\n📍 العنوان: {$customerInfo['address']}\n";
            $message .= "شكراً لتسوقك مع روح! 🌟\n";
            $message .= "contact@rouh.shop";
        } else {
            $message = "Hello {$customerInfo['name']},\n\n";
            $message .= "Your order has been confirmed successfully! 🎉\n\n";
            $message .= "Order details:\n";
            foreach ($items as $index => $item) {
                $message .= ($index + 1) . ". {$item['material_name']} - {$item['grams']}g\n";
            }
            $message .= "\n💰 Total: " . number_format($totalPrice) . " SYP";
            if ($packagingCost > 0) {
                $message .= "\n📦 Includes packaging: " . number_format($packagingCost) . " SYP";
            }
            $message .= "\n\n📍 Address: {$customerInfo['address']}\n";
            $message .= "Thank you for shopping with Rouh! 🌟\n";
            $message .= "contact@rouh.shop";
        }

        return $message;
    }

    private function generateWhatsAppLink($phone, $message)
    {
        // Clean phone number and ensure it has country code
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (!str_starts_with($phone, '963')) {
            $phone = '963' . $phone;
        }

        $encodedMessage = urlencode($message);
        return "https://wa.me/{$phone}?text={$encodedMessage}";
    }

    // Financial Dashboard Data
    public function getFinancialDashboard()
    {
$startDate = request('start_date') ? date('Y-m-d', strtotime(request('start_date'))) : date('Y-m-01');
        // Include the full end day by appending end-of-day time so datetime records on the last day aren't missed.
        $endDateInput = request('end_date') ? date('Y-m-d', strtotime(request('end_date'))) : date('Y-m-d');
        $endDate = $endDateInput . ' 23:59:59';

        $openingBalance = OpeningBalance::whereIn('status', ['confirmed', 'locked'])
            ->orderByDesc('opening_balance_date')
            ->orderByDesc('id')
            ->first();

        $openingInventoryValue = $openingBalance ? (float) $openingBalance->inventory()->sum('total_value') : 0.0;
        $openingCashBalance = $openingBalance ? (float) $openingBalance->financialAccounts()->where('account_type', 'cash')->sum('balance_syp') : 0.0;
        $openingBankBalance = $openingBalance ? (float) $openingBalance->financialAccounts()->where('account_type', 'bank')->sum('balance_syp') : 0.0;
        $openingPayables = $openingBalance ? (float) $openingBalance->payablesReceivables()->where('type', 'payable')->sum('amount_syp') : 0.0;
        $openingReceivables = $openingBalance ? (float) $openingBalance->payablesReceivables()->where('type', 'receivable')->sum('amount_syp') : 0.0;

        // Calculate current inventory value from raw materials plus opening balances
        $totalInventoryValue = (float) DB::table('raw_materials')
            ->selectRaw('SUM(current_stock * cost_per_unit_syp) as total')
            ->value('total') + $openingInventoryValue;

// Calculate current financial position from transactions
        $monthlyRevenue = Sale::whereBetween('sale_date', [$startDate, $endDate])->sum('total_price_syp');
        $monthlyExpenses = Expense::whereBetween('expense_date', [$startDate, $endDate])->sum('amount_syp');
        $monthlyProfit = $monthlyRevenue - $monthlyExpenses;

        // Cash flow: cash increases by sales revenue and decreases by expenses paid from cash.
        // This correctly reflects that a loss (expenses > revenue) reduces cash rather than being clamped to 0.
        $totalCashBalance = $openingCashBalance + $monthlyRevenue - $monthlyExpenses;
        $totalBankBalance = $openingBankBalance;

        // Calculate payables and receivables from opening balances
        $totalPayables = $openingPayables;
        $totalReceivables = $openingReceivables;

        // Calculate net financial position
        $netFinancialPosition = $totalInventoryValue + $totalCashBalance + $totalBankBalance + $totalReceivables - $totalPayables;

        // Sales by source
        $salesBySource = Sale::whereBetween('sale_date', [$startDate, $endDate])
            ->select('sale_source', DB::raw('COUNT(*) as count'), DB::raw('SUM(total_price_syp) as total'))
            ->groupBy('sale_source')
            ->get();

        // Expenses by category
        $expensesByCategory = Expense::whereBetween('expense_date', [$startDate, $endDate])
            ->select('category', DB::raw('SUM(amount_syp) as total'))
            ->groupBy('category')
            ->get();

        // Low stock alerts
        $lowStockRawMaterials = RawMaterial::whereColumn('current_stock', '<=', 'min_stock')->get();
        $lowStockFinishedProducts = FinishedProductInventory::whereColumn('current_stock', '<=', 'min_stock')->get();

        return response()->json([
            'totalInventoryValue' => $totalInventoryValue,
            'totalCashBalance' => $totalCashBalance,
            'totalBankBalance' => $totalBankBalance,
            'totalPayables' => $totalPayables,
            'totalReceivables' => $totalReceivables,
            'netFinancialPosition' => $netFinancialPosition,
            'monthlyRevenue' => $monthlyRevenue,
            'monthlyExpenses' => $monthlyExpenses,
            'monthlyProfit' => $monthlyProfit,
            'opening_balance' => $openingBalance ? [
                'id' => $openingBalance->id,
                'opening_balance_date' => $openingBalance->opening_balance_date
                    ? Carbon::parse((string) $openingBalance->opening_balance_date)->toDateString()
                    : null,
                'status' => $openingBalance->status,
            ] : null,
            'sales_by_source' => $salesBySource,
            'expenses_by_category' => $expensesByCategory,
            'low_stock_raw_materials' => $lowStockRawMaterials,
            'low_stock_finished_products' => $lowStockFinishedProducts,
            'date_range' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }
}