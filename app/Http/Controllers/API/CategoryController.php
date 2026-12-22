<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * Get all categories.
     */
    public function index(): AnonymousResourceCollection
    {

        $categories = Category::latest('created_at')->get();

        return CategoryResource::collection($categories);
    }

    /**
     * Show a single category by slug.
     */
    public function show(string $slug)
    {
        $category = Category::with('products')
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'category' => new CategoryResource($category),
            'products' => ProductResource::collection($category->products),
        ]);
    }

    /**
     * Get products for a specific category with filtering and sorting.
     */
    public function products(Request $request, Category $category): JsonResponse
    {
        $request->validate([
            'sort'          => 'nullable|in:price_asc,price_desc,newest',
            'productStatus' => 'nullable|in:stock,out_of_stock',
            'per_page'      => 'nullable|integer|min:1|max:100',
        ]);

        $query = Product::with(['images', 'category'])
            ->where('category_id', $category->id);

        match ($request->productStatus) {
            'stock'        => $query->where('quantity', '>', 0),
            'out_of_stock' => $query->where('quantity', 0),
            default        => $query->where('quantity', '>', 0),
        };
        match ($request->sort) {
            'price_asc'  => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default      => $query->orderBy('created_at', 'desc'),
        };

        $perPage  = $request->integer('per_page', 12);
        $products = $query->paginate($perPage);

        return response()->json([
            'category' => new CategoryResource($category),
            'products' => ProductResource::collection($products),
        ]);
    }
}
