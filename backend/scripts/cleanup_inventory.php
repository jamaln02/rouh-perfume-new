<?php

use App\Models\RawMaterial;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\Customer;

// Clean up test data
RawMaterial::where('name', 'Test Rose Essence')->delete();
Purchase::where('item_name', 'Test Rose Essence')->delete();
Sale::where('product_name', 'Test Rose Perfume')->delete();
Expense::where('description', 'Monthly rent')->delete();
Customer::where('phone', '0999000001')->delete();
echo "Cleaned inventory test data\n";
