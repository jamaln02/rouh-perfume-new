<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ValidateCouponController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'user_id' => ['nullable', 'string', 'max:64'],
            'phone' => ['nullable', 'string', 'min:6', 'max:20'],
        ]);

        $code = strtoupper(trim($validated['code']));
        $userId = isset($validated['user_id']) ? trim($validated['user_id']) : null;
        $phone = isset($validated['phone']) ? trim($validated['phone']) : null;

        $coupon = DB::table('coupons')->where('code', $code)->first();
        if ($coupon) {
            if (!$coupon->active) {
                return response()->json(['valid' => false]);
            }
            if ($coupon->expires_at && now()->greaterThan($coupon->expires_at)) {
                return response()->json(['valid' => false]);
            }
            if ($coupon->max_uses && $coupon->used_count >= $coupon->max_uses) {
                return response()->json(['valid' => false]);
            }
            if ($coupon->assigned_to_user_id && $coupon->assigned_to_user_id !== $userId) {
                return response()->json(['valid' => false, 'reason' => 'not_assigned']);
            }
            if ($coupon->assigned_to_phone && $coupon->assigned_to_phone !== $phone) {
                return response()->json(['valid' => false, 'reason' => 'not_assigned']);
            }

            $limit = max(1, (int) $coupon->per_user_limit);
            if ($limit > 0 && ($userId || $phone)) {
                $usageQuery = DB::table('coupon_redemptions')
                    ->where('coupon_id', $coupon->id);
                if ($userId) {
                    $usageQuery->where('user_id', $userId);
                } else {
                    $usageQuery->where('phone', $phone);
                }
                $usageCount = $usageQuery->count();
                if ($usageCount >= $limit) {
                    return response()->json(['valid' => false, 'reason' => 'already_used']);
                }
            }

            return response()->json([
                'valid' => true,
                'id' => $coupon->id,
                'code' => $coupon->code,
                'discount_percent' => (int) $coupon->discount_percent,
                'source' => 'coupon',
            ]);
        }

        $quiz = DB::table('quiz_discounts')
            ->select(['id', 'discount_code', 'used', 'phone'])
            ->where('discount_code', $code)
            ->first();

        if (!$quiz) {
            return response()->json(['valid' => false]);
        }

        if ($quiz->used) {
            return response()->json(['valid' => false, 'reason' => 'already_used']);
        }

        if ($phone && $quiz->phone && $quiz->phone !== $phone) {
            return response()->json(['valid' => false, 'reason' => 'not_assigned']);
        }

        return response()->json([
            'valid' => true,
            'id' => $quiz->id,
            'code' => $quiz->discount_code,
            'discount_percent' => 15,
            'source' => 'quiz',
        ]);
    }
}
