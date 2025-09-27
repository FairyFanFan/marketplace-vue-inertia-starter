<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    /**
     * Display a listing of active products for the store
     */
    public function index(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        $query = $tenant->products()->active();
        
        // Apply search filter
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        
        // Apply price range filter
        if ($request->has('min_price')) {
            $query->where('price', '>=', $request->get('min_price'));
        }
        
        if ($request->has('max_price')) {
            $query->where('price', '<=', $request->get('max_price'));
        }
        
        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        $allowedSortFields = ['name', 'price', 'created_at'];
        if (in_array($sortBy, $allowedSortFields)) {
            $query->orderBy($sortBy, $sortOrder);
        }
        
        $products = $query->paginate($request->get('per_page', 12));
        
        return response()->json([
            'data' => $products->items(),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ]
        ]);
    }

    /**
     * Display the specified product
     */
    public function show(Request $request, Product $product): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        // Ensure product belongs to current tenant and is active
        if ($product->tenant_id !== $tenant->id || $product->status !== 'active') {
            return response()->json(['error' => 'Product not found'], 404);
        }
        
        return response()->json(['data' => $product]);
    }

    /**
     * Get featured products
     */
    public function featured(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        $products = $tenant->products()
            ->active()
            ->orderBy('created_at', 'desc')
            ->limit($request->get('limit', 8))
            ->get();
        
        return response()->json(['data' => $products]);
    }

    /**
     * Search products
     */
    public function search(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $query = $request->get('q');
        
        if (empty($query)) {
            return response()->json(['data' => [], 'message' => 'Search query is required']);
        }
        
        $products = $tenant->products()
            ->active()
            ->where(function($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%")
                  ->orWhere('sku', 'like', "%{$query}%");
            })
            ->paginate($request->get('per_page', 12));
        
        return response()->json([
            'data' => $products->items(),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
            'search_query' => $query
        ]);
    }
}
