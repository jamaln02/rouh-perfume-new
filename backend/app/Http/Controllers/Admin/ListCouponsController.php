<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ListCouponsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $coupons = DB::table('coupons')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'coupons' => $coupons,
        ]);
    }
}
