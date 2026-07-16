<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateOrderController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'string', 'max:64'],
            'customer_name' => ['required', 'string', 'max:200'],
            'customer_phone' => ['required', 'string', 'min:6', 'max:20'],
            'customer_address' => ['required', 'string', 'max:2000'],
            'city' => ['required', 'string', 'max:100'],
            'total' => ['required', 'numeric'],
            'shipping_cost' => ['nullable', 'numeric'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'string', 'max:30'],
            'coupon_code' => ['nullable', 'string', 'max:32'],
            'discount_amount' => ['nullable', 'numeric'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'string', 'max:64'],
            'items.*.product_name' => ['required', 'string', 'max:255'],
            'items.*.size' => ['nullable', 'string', 'max:50'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ]);

        $orderId = (string) Str::uuid();

        DB::transaction(function () use ($validated, $orderId) {
            DB::table('orders')->insert([
                'id' => $orderId,
                'user_id' => $validated['user_id'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'],
                'city' => $validated['city'],
                'total' => (float) $validated['total'],
                'shipping_cost' => isset($validated['shipping_cost']) ? (float) $validated['shipping_cost'] : 0,
                'payment_method' => $validated['payment_method'] ?? 'cash_on_delivery',
                'notes' => $validated['notes'] ?? null,
                'status' => $validated['status'] ?? 'pending',
                'coupon_code' => $validated['coupon_code'] ?? null,
                'discount_amount' => isset($validated['discount_amount']) ? (float) $validated['discount_amount'] : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $items = array_map(static function (array $item) use ($orderId): array {
                return [
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'size' => $item['size'] ?? null,
                    'quantity' => (int) $item['quantity'],
                    'price' => (float) $item['price'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }, $validated['items']);

            DB::table('order_items')->insert($items);
        });

        return response()->json([
            'ok' => true,
            'order_id' => $orderId,
        ]);
    }
}
