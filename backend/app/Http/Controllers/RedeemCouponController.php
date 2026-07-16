<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RedeemCouponController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'order_id' => ['nullable', 'string', 'max:64'],
            'user_id' => ['nullable', 'string', 'max:64'],
            'phone' => ['nullable', 'string', 'min:6', 'max:20'],
            'discount_amount' => ['nullable', 'numeric'],
        ]);

        $code = strtoupper(trim($validated['code']));
        $userId = isset($validated['user_id']) ? trim($validated['user_id']) : null;
        $phone = isset($validated['phone']) ? trim($validated['phone']) : null;

        $result = DB::transaction(function () use ($code, $userId, $phone, $validated) {
            $coupon = DB::table('coupons')
                ->where('code', $code)
                ->lockForUpdate()
                ->first();

            if ($coupon) {
                if (!$coupon->active) {
                    return ['ok' => false, 'reason' => 'not_found'];
                }
                if ($coupon->expires_at && now()->greaterThan($coupon->expires_at)) {
                    return ['ok' => false, 'reason' => 'not_found'];
                }
                if ($coupon->assigned_to_user_id && $coupon->assigned_to_user_id !== $userId) {
                    return ['ok' => false, 'reason' => 'not_assigned'];
                }
                if ($coupon->assigned_to_phone && $coupon->assigned_to_phone !== $phone) {
                    return ['ok' => false, 'reason' => 'not_assigned'];
                }
                if ($coupon->max_uses && $coupon->used_count >= $coupon->max_uses) {
                    return ['ok' => false, 'reason' => 'exhausted'];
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
                        return ['ok' => false, 'reason' => 'already_used'];
                    }
                }

                DB::table('coupon_redemptions')->insert([
                    'source' => 'coupon',
                    'coupon_id' => $coupon->id,
                    'code' => $coupon->code,
                    'user_id' => $userId,
                    'phone' => $phone,
                    'order_id' => $validated['order_id'] ?? null,
                    'discount_percent' => (int) $coupon->discount_percent,
                    'discount_amount' => isset($validated['discount_amount']) ? (float) $validated['discount_amount'] : null,
                    'redeemed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('coupons')
                    ->where('id', $coupon->id)
                    ->update([
                        'used_count' => ((int) $coupon->used_count) + 1,
                        'updated_at' => now(),
                    ]);

                return ['ok' => true];
            }

            $quiz = DB::table('quiz_discounts')
                ->select(['id', 'discount_code', 'used', 'phone'])
                ->where('discount_code', $code)
                ->lockForUpdate()
                ->first();

            if (!$quiz) {
                return ['ok' => false, 'reason' => 'not_found'];
            }

            if ($quiz->used) {
                return ['ok' => false, 'reason' => 'already_used'];
            }

            if ($phone && $quiz->phone && $quiz->phone !== $phone) {
                return ['ok' => false, 'reason' => 'not_assigned'];
            }

            DB::table('coupon_redemptions')->insert([
                'source' => 'quiz',
                'coupon_id' => null,
                'code' => $code,
                'user_id' => $userId,
                'phone' => $phone ?? $quiz->phone,
                'order_id' => $validated['order_id'] ?? null,
                'discount_percent' => 15,
                'discount_amount' => isset($validated['discount_amount']) ? (float) $validated['discount_amount'] : null,
                'redeemed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('quiz_discounts')
                ->where('id', $quiz->id)
                ->update([
                    'used' => true,
                    'updated_at' => now(),
                ]);

            return ['ok' => true];
        });

        return response()->json($result);
    }
}
