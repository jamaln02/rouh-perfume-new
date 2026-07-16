<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    private function normalizeProduct(object $product): object
    {
        if (isset($product->image_url) && is_string($product->image_url) && $product->image_url !== '') {
            if (Str::startsWith($product->image_url, '/')) {
                $product->image_url = url($product->image_url);
            }
        }

        return $product;
    }

    public function index(): JsonResponse
    {
        $products = DB::table('products')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (object $product) => $this->normalizeProduct($product))
            ->values();

        return response()->json([
            'products' => $products,
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $product = DB::table('products')->where('id', $id)->first();

        if (!$product) {
            return response()->json(['product' => null], 404);
        }

        return response()->json([
            'product' => $this->normalizeProduct($product),
        ]);
    }
}
