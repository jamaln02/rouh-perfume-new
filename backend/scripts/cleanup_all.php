<?php

use App\Models\Sale;
use App\Models\Expense;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\Purchase;
use App\Models\RawMaterial;

// Clean up all test data
CustomerOrder::whereIn('customer_phone', ['0933123456', '0999000001', '0999000002'])->delete();
Sale::whereIn('customer_phone', ['0999000001', '0999000002'])->orWhere('product_name', 'like', '%Test%')->delete();
Expense::where('description', 'like', '%Test%')->orWhere('description', 'Electricity bill')->delete();
Purchase::where('item_name', 'Test Rose Essence')->delete();
RawMaterial::where('name', 'Test Rose Essence')->delete();
Customer::whereIn('phone', ['0933123456', '0999000001', '0999000002'])->delete();
echo "All test data cleaned up\n";
