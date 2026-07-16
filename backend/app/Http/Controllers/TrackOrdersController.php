<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrackOrdersController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:6', 'max:20'],
        ]);

        $orders = DB::table('orders')
            ->select(['id', 'customer_name', 'city', 'status', 'total', 'created_at'])
            ->where('customer_phone', trim($validated['phone']))
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'orders' => $orders,
        ]);
    }
}
