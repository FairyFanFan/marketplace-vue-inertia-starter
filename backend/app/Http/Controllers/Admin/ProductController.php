<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /**
     * Display a listing of products for the current tenant
     */
    public function index(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        $query = $tenant->products();
        
        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }
        
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }
        
        $products = $query->paginate($request->get('per_page', 15));
        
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
     * Store a newly created product
     */
    public function store(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0.01|max:999999.99',
            'inventory' => 'nullable|integer|min:0|max:999999',
            'sku' => 'nullable|string|max:50|unique:products,sku,NULL,id,tenant_id,' . $tenant->id,
            'images' => 'nullable|array',
            'images.*' => 'string|url',
            'attributes' => 'nullable|array',
        ]);
        
        // Generate SKU if not provided
        if (empty($validated['sku'])) {
            $validated['sku'] = $this->generateSku($tenant);
        }
        
        $product = $tenant->products()->create($validated);
        
        return response()->json([
            'message' => 'Product created successfully',
            'data' => $product
        ], 201);
    }

    /**
     * Display the specified product
     */
    public function show(Request $request, Product $product): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        // Ensure product belongs to current tenant
        if ($product->tenant_id !== $tenant->id) {
            return response()->json(['error' => 'Product not found'], 404);
        }
        
        return response()->json(['data' => $product]);
    }

    /**
     * Update the specified product
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        // Ensure product belongs to current tenant
        if ($product->tenant_id !== $tenant->id) {
            return response()->json(['error' => 'Product not found'], 404);
        }
        
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'price' => 'sometimes|numeric|min:0.01|max:999999.99',
            'inventory' => 'nullable|integer|min:0|max:999999',
            'sku' => 'sometimes|string|max:50|unique:products,sku,' . $product->id . ',id,tenant_id,' . $tenant->id,
            'images' => 'nullable|array',
            'images.*' => 'string|url',
            'attributes' => 'nullable|array',
            'status' => 'sometimes|in:draft,active,inactive',
        ]);
        
        $product->update($validated);
        
        return response()->json([
            'message' => 'Product updated successfully',
            'data' => $product
        ]);
    }

    /**
     * Remove the specified product
     */
    public function destroy(Product $product): JsonResponse
    {
        $tenant = request()->attributes->get('tenant');
        
        // Ensure product belongs to current tenant
        if ($product->tenant_id !== $tenant->id) {
            return response()->json(['error' => 'Product not found'], 404);
        }
        
        $product->delete();
        
        return response()->json(['message' => 'Product deleted successfully']);
    }

    /**
     * Activate a product
     */
    public function activate(Product $product): JsonResponse
    {
        $tenant = request()->attributes->get('tenant');
        
        if ($product->tenant_id !== $tenant->id) {
            return response()->json(['error' => 'Product not found'], 404);
        }
        
        $product->update(['status' => 'active']);
        
        return response()->json([
            'message' => 'Product activated successfully',
            'data' => $product
        ]);
    }

    /**
     * Deactivate a product
     */
    public function deactivate(Product $product): JsonResponse
    {
        $tenant = request()->attributes->get('tenant');
        
        if ($product->tenant_id !== $tenant->id) {
            return response()->json(['error' => 'Product not found'], 404);
        }
        
        $product->update(['status' => 'inactive']);
        
        return response()->json([
            'message' => 'Product deactivated successfully',
            'data' => $product
        ]);
    }

    /**
     * Generate a unique SKU for the tenant
     */
    private function generateSku($tenant): string
    {
        $prefix = strtoupper(substr($tenant->subdomain, 0, 3));
        $timestamp = time();
        $random = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
        
        return "{$prefix}-{$timestamp}-{$random}";
    }
}

    /**
     * Upload image for product
     */
    public function uploadImage(Request $request, Product $product): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        // Ensure product belongs to current tenant
        if ($product->tenant_id !== $tenant->id) {
            return response()->json(['error' => 'Product not found'], 404);
        }
        
        $validated = $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);
        
        // Store image
        $imagePath = $request->file('image')->store('products/' . $tenant->id, 'public');
        
        // Update product images
        $currentImages = $product->images ?? [];
        $currentImages[] = $imagePath;
        
        $product->update(['images' => $currentImages]);
        
        return response()->json([
            'message' => 'Image uploaded successfully',
            'image_path' => $imagePath,
            'images' => $product->images
        ]);
    }

    /**
     * Remove image from product
     */
    public function removeImage(Request $request, Product $product): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        
        // Ensure product belongs to current tenant
        if ($product->tenant_id !== $tenant->id) {
            return response()->json(['error' => 'Product not found'], 404);
        }
        
        $validated = $request->validate([
            'image_path' => 'required|string',
        ]);
        
        $currentImages = $product->images ?? [];
        $updatedImages = array_filter($currentImages, function($path) use ($validated) {
            return $path !== $validated['image_path'];
        });
        
        $product->update(['images' => array_values($updatedImages)]);
        
        return response()->json([
            'message' => 'Image removed successfully',
            'images' => $product->images
        ]);
    }
}
