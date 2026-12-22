<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;


class ProductController extends Controller
{
    /**
     * Display a listing of the products with filters.
     */
    public function featuredProducts(Request $request)
    {
        $query = Product::query()
            ->where('quantity', '>', 0)
            ->where('is_featured', true)
            ->with('images')
            ->when($request->has('sort'), function ($query) use ($request) {
                match ($request->sort) {
                    'price_asc' => $query->orderBy('price'),
                    'price_desc' => $query->orderByDesc('price'),
                    'newest' => $query->latest(),
                    default => $query->inRandomOrder(),
                };
            });

        return ProductResource::collection($query->latest()->take(8)->get());
    } 
   /**
     * All products
     */
    public function index(Request $request)
    {
        $query = Product::query()
            ->where('quantity', '>', 0)
            ->with('images')->orderBy('created_at', 'asc')
            ->when($request->has('sort'), function ($query) use ($request) {
                match ($request->sort) {
                    'price_asc' => $query->orderBy('price'),
                    'price_desc' => $query->orderByDesc('price'),
                    'newest' => $query->latest(),
                    default => $query->latest(),
                };
            });

        return ProductResource::collection(
            $query->latest()->paginate(20)
        );
    }
    /**
     * Display the specified product.
     */
    public function show(string $slug)
    {
        $product = Product::with('images')->where('slug', $slug)->firstOrFail();
        return new ProductResource($product);
    }
 
}
