<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductCrudController extends Controller
{
    private function normalizeSizePrices(array $sizes, float $basePrice, ?array $input): string
    {
        $prices = [];
        foreach ($sizes as $size) {
            $key = (string) $size;
            $candidate = $input[$key] ?? null;
            $prices[$key] = is_numeric($candidate) ? (float) $candidate : $basePrice;
        }

        return json_encode($prices);
    }

    public function index(): JsonResponse
    {
        $products = DB::table('products')->orderByDesc('created_at')->get();
        return response()->json(['products' => $products]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'name_ar' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'image_url' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['nullable', 'string', 'max:64'],
            'fragrance' => ['nullable', 'string', 'max:50'],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => ['string', 'max:20'],
            'size_prices' => ['nullable', 'array'],
            'size_prices.*' => ['numeric', 'min:0'],
            'featured' => ['nullable', 'boolean'],
            'is_new' => ['nullable', 'boolean'],
            'best_seller' => ['nullable', 'boolean'],
            'stock' => ['nullable', 'integer', 'min:0'],
        ]);

        $sizes = isset($validated['sizes']) ? array_values($validated['sizes']) : ['50ml', '100ml'];
        $basePrice = (float) $validated['price'];

        $id = (string) Str::uuid();
        DB::table('products')->insert([
            'id' => $id,
            'name' => $validated['name'],
            'name_ar' => $validated['name_ar'],
            'description' => $validated['description'] ?? null,
            'description_ar' => $validated['description_ar'] ?? null,
            'price' => $basePrice,
            'image_url' => $validated['image_url'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
            'fragrance' => $validated['fragrance'] ?? 'oriental',
            'sizes' => json_encode($sizes),
            'size_prices' => $this->normalizeSizePrices($sizes, $basePrice, $validated['size_prices'] ?? null),
            'featured' => $validated['featured'] ?? false,
            'is_new' => $validated['is_new'] ?? false,
            'best_seller' => $validated['best_seller'] ?? false,
            'stock' => $validated['stock'] ?? 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'name_ar' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'image_url' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['nullable', 'string', 'max:64'],
            'fragrance' => ['nullable', 'string', 'max:50'],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => ['string', 'max:20'],
            'size_prices' => ['nullable', 'array'],
            'size_prices.*' => ['numeric', 'min:0'],
            'featured' => ['nullable', 'boolean'],
            'is_new' => ['nullable', 'boolean'],
            'best_seller' => ['nullable', 'boolean'],
            'stock' => ['nullable', 'integer', 'min:0'],
        ]);

        $sizes = isset($validated['sizes']) ? array_values($validated['sizes']) : ['50ml', '100ml'];
        $basePrice = (float) $validated['price'];

        $updated = DB::table('products')->where('id', $id)->update([
            'name' => $validated['name'],
            'name_ar' => $validated['name_ar'],
            'description' => $validated['description'] ?? null,
            'description_ar' => $validated['description_ar'] ?? null,
            'price' => $basePrice,
            'image_url' => $validated['image_url'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
            'fragrance' => $validated['fragrance'] ?? 'oriental',
            'sizes' => json_encode($sizes),
            'size_prices' => $this->normalizeSizePrices($sizes, $basePrice, $validated['size_prices'] ?? null),
            'featured' => $validated['featured'] ?? false,
            'is_new' => $validated['is_new'] ?? false,
            'best_seller' => $validated['best_seller'] ?? false,
            'stock' => $validated['stock'] ?? 0,
            'updated_at' => now(),
        ]);

        if (!$updated) {
            return response()->json(['ok' => false, 'message' => 'Product not found'], 404);
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(string $id): JsonResponse
    {
        $deleted = DB::table('products')->where('id', $id)->delete();
        if (!$deleted) {
            return response()->json(['ok' => false, 'message' => 'Product not found'], 404);
        }
        return response()->json(['ok' => true]);
    }
}
