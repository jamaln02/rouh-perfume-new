<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UpdateOrderStatusController extends Controller
{
    public function __invoke(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,confirmed,shipped,delivered,cancelled'],
        ]);

        $updated = DB::table('orders')
            ->where('id', $id)
            ->update([
                'status' => $validated['status'],
                'updated_at' => now(),
            ]);

        if (!$updated) {
            return response()->json([
                'ok' => false,
                'message' => 'Order not found',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'status' => $validated['status'],
        ]);
    }
}
