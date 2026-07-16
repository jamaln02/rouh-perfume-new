<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubmitQuizController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'recommended_product' => ['required', 'string', 'max:200'],
            'recommended_product_ar' => ['required', 'string', 'max:200'],
        ]);

        $existing = DB::table('quiz_discounts')
            ->select(['discount_code', 'recommended_product', 'recommended_product_ar'])
            ->where('phone', $validated['phone'])
            ->first();

        if ($existing) {
            return response()->json([
                'existing' => true,
                'discount_code' => $existing->discount_code,
                'recommended_product' => $existing->recommended_product,
                'recommended_product_ar' => $existing->recommended_product_ar,
            ]);
        }

        $code = $this->makeCode();

        DB::table('quiz_discounts')->insert([
            'phone' => $validated['phone'],
            'discount_code' => $code,
            'recommended_product' => $validated['recommended_product'],
            'recommended_product_ar' => $validated['recommended_product_ar'],
            'used' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'existing' => false,
            'discount_code' => $code,
            'recommended_product' => $validated['recommended_product'],
            'recommended_product_ar' => $validated['recommended_product_ar'],
        ]);
    }

    private function makeCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $suffix = '';

        for ($i = 0; $i < 4; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return 'ROUH' . $suffix;
    }
}
