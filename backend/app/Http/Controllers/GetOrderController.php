<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class GetOrderController extends Controller
{
    public function __invoke(string $id): JsonResponse
    {
        $order = DB::table('orders')->where('id', $id)->first();

        if (!$order) {
            return response()->json([
                'order' => null,
                'items' => [],
            ]);
        }

        $items = DB::table('order_items')
            ->select(['id', 'product_name', 'size', 'quantity', 'price'])
            ->where('order_id', $id)
            ->orderBy('id')
            ->get();

        return response()->json([
            'order' => $order,
            'items' => $items,
        ]);
    }
}
